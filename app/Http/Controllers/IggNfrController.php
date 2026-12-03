<?php

namespace App\Http\Controllers;

use App\Models\IGG;
use App\Models\IggNfr;
use App\Models\IggNfrCharge;
use App\Models\PaymentProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;


class IggNfrController extends Controller
{
   
    private function assertHeadOffice()
    {
        $user = Auth::user();
        if (!$user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office'])) {
            abort(403, 'Only Head Office / Admin can manage NFRs.');
        }
    }

  
    /**
     * NFR type from ?type= (GET) or type (POST). Defaults to procurement.
     */
    private function resolveType(Request $request): string
    {
        $type = $request->input('type');
        return in_array($type, IggNfr::types(), true) ? $type : IggNfr::TYPE_PROCUREMENT;
    }

    /**
 * IGG statuses that may be included in an NFR of the given type.
 * procurement => any status except approved
 * approved    => approved only
 */
private function eligibleStatuses(string $type): array
{
    return $type === IggNfr::TYPE_APPROVED
        ? ['approved']
        : ['forwarded', 'under_review', 'igg_under_review'];
}

    /**
     * History list of all generated/void NFRs (optionally filtered by ?type=).
     */
    public function index(Request $request)
    {
        $this->assertHeadOffice();

        $type = in_array($request->input('type'), IggNfr::types(), true) ? $request->input('type') : null;

        $nfrs = IggNfr::with('generatedBy')
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('content.apps.igg.nfr.igg-nfr-index', compact('nfrs', 'type'));
    }

    /**
     * Preview pending beneficiaries for the chosen NFR type before generating.
     * procurement => status under_review (Procurement & Distribution), not yet in a procurement NFR
     * approved    => status approved, not yet in an approved NFR
     */
   

/**
 * Display labels for IGG statuses.
 */
private function statusLabels(): array
{
    return [
        'forwarded'        => 'Account & Trade',
        'under_review'     => 'Procurement & Distribution',
        'igg_under_review' => 'IGG Forwarded',
        'approved'         => 'Approved',
    ];
}



public function generateForm(Request $request)
{
    $this->assertHeadOffice();

    $type = $this->resolveType($request);
    $typeLabel = IggNfr::labelFor($type);
    $eligibleStatuses = $this->eligibleStatuses($type);
    $statusLabels = $this->statusLabels();
    $linkColumn = IggNfr::linkColumn($type);

    $search = (string) $request->input('search', '');

    // Parse CNICs: split on comma / whitespace / semicolon, keep digits only
    $terms = collect(preg_split('/[\s,;]+/', $search, -1, PREG_SPLIT_NO_EMPTY))
        ->map(fn ($t) => ['raw' => $t, 'digits' => preg_replace('/\D+/', '', $t)])
        ->filter(fn ($t) => $t['digits'] !== '')
        ->unique('digits')
        ->values();

    $pending = collect();
    $notFound = [];
    $ineligible = [];

    if ($terms->isNotEmpty()) {
        $digitsList = $terms->pluck('digits')->all();
        $placeholders = implode(',', array_fill(0, count($digitsList), '?'));

        $found = IGG::with('district:id,name')
            ->whereRaw("regexp_replace(igg.cnic, '[^0-9]', '', 'g') IN ($placeholders)", $digitsList)
            ->get();

        // Eligible = right stage AND not already in an NFR of this type
$pending = $found->filter(fn ($i) => in_array($i->status, $eligibleStatuses, true) && is_null($i->{$linkColumn}))->values();
        $pendingIds = $pending->pluck('id');

        $foundDigits = $found->map(fn ($i) => preg_replace('/\D+/', '', (string) $i->cnic))->all();
        foreach ($terms as $t) {
            if (!in_array($t['digits'], $foundDigits, true)) {
                $notFound[] = $t['raw'];
            }
        }

        $ineligible = $found->reject(fn ($i) => $pendingIds->contains($i->id))
            ->map(fn ($i) => [
                'cnic' => $i->cnic,
                'name' => $i->beneficiary_name,
                
                'reason' => !in_array($i->status, $eligibleStatuses, true)
    ? 'Status is "' . ($statusLabels[$i->status] ?? $i->status) . '" (allowed: '
        . collect($eligibleStatuses)->map(fn ($s) => $statusLabels[$s] ?? $s)->implode(', ') . ')'
    : 'Already included in an NFR',

            ])->values()->all();
    }

    $totalPending = $pending->count();
    $totalAmount = $pending->sum('amount');

    $districtBreakdown = $pending->groupBy('district_id')->map(fn ($g) => [
        'name' => $g->first()->district->name ?? 'N/A',
        'count' => $g->count(),
        'total' => $g->sum('amount'),
    ])->sortBy('name')->values();

    $providers = PaymentProvider::whereIn('id', $pending->pluck('payment_provider_id')->filter()->unique())
        ->get()->keyBy('id');

    $providerBreakdown = $pending->whereNotNull('payment_provider_id')
        ->groupBy('payment_provider_id')
        ->map(fn ($g, $pid) => [
            'provider_id' => $pid,
            'name' => $providers->get($pid)?->name ?? 'Unknown',
            'count' => $g->count(),
            'total' => $g->sum('amount'),
            'default_charge' => $providers->get($pid)?->default_service_charge ?? 0,
        ])->sortBy('name')->values();

    $missingProvider = $pending->whereNull('payment_provider_id')->count();

        return view('content.apps.igg.nfr.igg-nfr-generate', compact(
        'type', 'typeLabel', 'search', 'pending', 'notFound', 'ineligible',
        'totalPending', 'totalAmount', 'districtBreakdown', 'providerBreakdown', 'missingProvider',
        'statusLabels'
    ));
}


    /**
     * Generate a new NFR of the chosen type from all currently pending beneficiaries.
     */
  

public function generate(Request $request)
{
    $this->assertHeadOffice();

    $request->validate([
        'type' => 'required|in:' . implode(',', IggNfr::types()),
        'igg_ids' => 'required|array|min:1',
        'igg_ids.*' => 'required|string|max:64',
        'charges' => 'required|array',
        'charges.*' => 'required|numeric|min:0',
    ]);

    $type = $request->input('type');
    $linkColumn = IggNfr::linkColumn($type);
    $includedColumn = IggNfr::includedColumn($type);
    $charges = $request->input('charges', []);
    $selectedIds = collect($request->input('igg_ids'))->map(fn ($i) => (string) $i)->unique()->values();
    DB::beginTransaction();

    try {
        $pending = IGG::whereIn('status', $this->eligibleStatuses($type))
            ->whereNull($linkColumn)
            ->whereIn('id', $selectedIds)
            ->lockForUpdate()
            ->get(['id', 'payment_provider_id']);

        if ($pending->isEmpty()) {
            DB::rollBack();
            return redirect()->route('igg.nfr.generate-form', ['type' => $type])
                ->with('error', 'None of the selected beneficiaries are pending anymore.');
        }

        // Someone else may have moved/included a record since the search
        if ($pending->count() !== $selectedIds->count()) {
            DB::rollBack();
            return redirect()->route('igg.nfr.generate-form', ['type' => $type])
                ->with('error', 'Some selected beneficiaries are no longer pending. Please search again.');
        }

        if ($pending->contains(fn ($i) => empty($i->payment_provider_id))) {
            DB::rollBack();
            return redirect()->route('igg.nfr.generate-form', ['type' => $type])
                ->with('error', 'Some selected beneficiaries have no payment system. Set it on their IGG record first.');
        }

        $providerIds = $pending->pluck('payment_provider_id')->unique()->values();

        foreach ($providerIds as $pid) {
            if (!array_key_exists($pid, $charges)) {
                DB::rollBack();
                return redirect()->route('igg.nfr.generate-form', ['type' => $type])
                    ->with('error', 'A charge is missing for one of the payment systems. Please search and try again.');
            }
        }

        $referenceNo = $this->generateReferenceNo($type);

        $nfr = IggNfr::create([
            'reference_no' => $referenceNo,
            'type' => $type,
            'service_charge_per_beneficiary' => 0, // legacy column; real charges live in igg_nfr_charges
            'status' => 'generated',
            'generated_by' => Auth::id(),
            'generated_at' => now(),
        ]);

        foreach ($providerIds as $pid) {
            IggNfrCharge::create([
                'igg_nfr_id' => $nfr->id,
                'payment_provider_id' => $pid,
                'service_charge_per_beneficiary' => (float) $charges[$pid],
            ]);
        }

        IGG::whereIn('id', $pending->pluck('id'))->update([
            $linkColumn => $nfr->id,
            $includedColumn => now(),
        ]);

        $nfr->refresh();
        $pdfPath = $this->savePdf($nfr);
        $nfr->update(['file_path' => $pdfPath]);

        DB::commit();

        return redirect()->route('igg.nfr.show', $nfr->id)
            ->with('success', "NFR {$referenceNo} generated with {$pending->count()} beneficiary/beneficiaries.");
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('NFR generation failed', ['type' => $type, 'error' => $e->getMessage()]);
        return redirect()->route('igg.nfr.generate-form', ['type' => $type])
            ->with('error', 'NFR generation failed: ' . $e->getMessage());
    }
}




    /**
     * Reference number format, sequence resets each month and is counted per type:
     *   approved    => NFR-{YYYY}-{MM}-{seq}      (unchanged from before)
     *   procurement => NFR-PD-{YYYY}-{MM}-{seq}
     */
    private function generateReferenceNo(string $type): string
    {
        $prefix = IggNfr::referencePrefix($type) . now()->format('Y-m') . '-';

        $lastSeq = IggNfr::where('reference_no', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('reference_no')
            ->value('reference_no');

        $nextSeq = 1;
        if ($lastSeq) {
            $lastNumber = (int) substr($lastSeq, strlen($prefix));
            $nextSeq = $lastNumber + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
    }

    public function show($id)
    {
        $this->assertHeadOffice();

        $nfr = IggNfr::with(['generatedBy', 'voidedBy'])->findOrFail($id);
        $beneficiaries = $nfr->beneficiaries()->with(['district', 'tehsil', 'uc', 'paymentProvider'])->orderBy('created_at')->get();
        $districtBreakdown = $nfr->districtBreakdown();
        $providerBreakdown = $nfr->providerBreakdown();

        return view('content.apps.igg.nfr.igg-nfr-show', compact('nfr', 'beneficiaries', 'districtBreakdown', 'providerBreakdown'));
    }

    public function downloadPdf($id)
    {
        $this->assertHeadOffice();

        $nfr = IggNfr::findOrFail($id);

        // Always regenerate to guarantee the PDF reflects the current beneficiary list
        // (e.g. after a removal), and re-save so the stored copy stays in sync.
        $content = $this->renderPdf($nfr);
        $path = $this->storePdfContent($nfr, $content);
        $nfr->update(['file_path' => $path]);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nfr->reference_no . '.pdf"',
        ]);
    }

    /**
     * Remove a single beneficiary from a generated NFR — sends them back to that type's pending pool.
     */
    public function removeBeneficiary(Request $request, $nfrId, $iggId)
    {
        $this->assertHeadOffice();

        $nfr = IggNfr::findOrFail($nfrId);

        if ($nfr->isVoid()) {
            return back()->with('error', 'This NFR is void — nothing to edit.');
        }

        $linkColumn = IggNfr::linkColumn($nfr->nfrType());
        $includedColumn = IggNfr::includedColumn($nfr->nfrType());

        $igg = IGG::where('id', $iggId)->where($linkColumn, $nfr->id)->firstOrFail();

        $igg->{$linkColumn} = null;
        $igg->{$includedColumn} = null;
        $igg->save();

        $igg->statuses()->create([
            'status' => $igg->status,
            'comments' => "Removed from NFR {$nfr->reference_no} ({$nfr->typeLabel()}) — returned to pending pool",
            'user_id' => Auth::id(),
        ]);

        // Keep the stored PDF in sync with the corrected beneficiary list
        $content = $this->renderPdf($nfr->fresh());
        $path = $this->storePdfContent($nfr, $content);
        $nfr->update(['file_path' => $path]);

        return back()->with('success', "{$igg->beneficiary_name} removed from {$nfr->reference_no} and returned to the pending pool.");
    }

    /**
     * Void an entire NFR — releases all its beneficiaries back to that type's pending pool.
     * The NFR record itself is kept (never deleted) for audit history.
     */
    public function void(Request $request, $id)
    {
        $this->assertHeadOffice();

        $request->validate([
            'void_reason' => 'required|string|max:500',
        ]);

        $nfr = IggNfr::findOrFail($id);

        if ($nfr->isVoid()) {
            return back()->with('error', 'This NFR is already void.');
        }

        DB::beginTransaction();

        try {
            IGG::where(IggNfr::linkColumn($nfr->nfrType()), $nfr->id)->update([
                IggNfr::linkColumn($nfr->nfrType()) => null,
                IggNfr::includedColumn($nfr->nfrType()) => null,
            ]);

            $nfr->update([
                'status' => 'void',
                'voided_by' => Auth::id(),
                'voided_at' => now(),
                'void_reason' => $request->void_reason,
            ]);

            DB::commit();

            return redirect()->route('igg.nfr.index', ['type' => $nfr->nfrType()])
                ->with('success', "{$nfr->reference_no} has been voided. Its beneficiaries are back in the pending pool.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Could not void NFR: ' . $e->getMessage());
        }
    }

    // ============ PDF generation ============

    private function renderPdf(IggNfr $nfr): string
    {

$nfr->loadMissing('generatedBy');
$generatedByName = $nfr->generatedBy->name ?? 'N/A';

$beneficiaries = $nfr->beneficiaries()
    ->with(['district', 'tehsil', 'uc', 'village', 'household.members', 'rosterMember', 'paymentProvider'])
    ->orderBy('created_at')
    ->get();
    $districtBreakdown = $nfr->districtBreakdown();

        $totalCount = $beneficiaries->count();
        $totalGross = $nfr->totalGrossAmount();
        $totalCharge = $nfr->totalServiceCharge();
        $totalNet = $nfr->totalNetAmount();
        $netPerBeneficiary = $totalCount > 0 ? ($totalGross / $totalCount) - $nfr->service_charge_per_beneficiary : 0;
        $amountInWords = $this->numberToWords((int) round($totalGross));
        $districtNames = $districtBreakdown->pluck('name')->implode(' & ');
           $providerBreakdown = $nfr->providerBreakdown();
        $providerNames = $providerBreakdown->pluck('name')->implode(' & ');

        $logoBase64 = null;
        if (Storage::disk('public')->exists('nfr/nfr-header.png')) {
            $logoBase64 = base64_encode(Storage::disk('public')->get('nfr/nfr-header.png'));
        }

        // Procurement & Distribution NFR = existing template (unchanged).
        // Approved NFR = Word-format template with the beneficiary list on a new last page.
        $view = $nfr->nfrType() === IggNfr::TYPE_APPROVED
            ? 'content.apps.igg.nfr.igg-nfr-approved-pdf'
            : 'content.apps.igg.nfr.igg-nfr-pdf';

       $pdfWrapper = Pdf::loadView($view, compact(
    'nfr', 'beneficiaries', 'districtBreakdown', 'totalCount', 'totalGross',
    'totalCharge', 'totalNet', 'netPerBeneficiary', 'amountInWords', 'districtNames', 'logoBase64','providerBreakdown', 'providerNames'
))->setPaper('a4', 'portrait');

$dompdf = $pdfWrapper->getDomPDF();
$dompdf->render();

$canvas = $dompdf->getCanvas();
$metrics = $dompdf->getFontMetrics();
$font = $metrics->getFont('DejaVu Sans', 'normal');
$size = 8;
$color = [0.35, 0.35, 0.35];
$pageWidth = $canvas->get_width();
$y = 812;

// 1st: NFR reference no (left)
$canvas->page_text(35, $y, 'Ref No: ' . $nfr->reference_no, $font, $size, $color);

// 2nd: generated by (center)
$genText = 'Generated by: ' . $generatedByName;
$genWidth = $metrics->getTextWidth($genText, $font, $size);
$canvas->page_text(($pageWidth - $genWidth) / 2, $y, $genText, $font, $size, $color);

// 3rd: page number (right)
$pageWidthText = $metrics->getTextWidth('Page 99 of 99', $font, $size);
$canvas->page_text($pageWidth - 35 - $pageWidthText, $y, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, $size, $color);

return $dompdf->output();
    }

    private function storePdfContent(IggNfr $nfr, string $content): string
    {
        $path = 'igg_nfr/' . $nfr->reference_no . '.pdf';
        Storage::disk('public')->put($path, $content);
        return $path;
    }

    private function savePdf(IggNfr $nfr): string
    {
        $content = $this->renderPdf($nfr);
        return $this->storePdfContent($nfr, $content);
    }

    /**
     * Western-scale (Million/Thousand) integer-to-words, e.g. 65100000 -> "Sixty-Five Million One Hundred Thousand"
     */
    private function numberToWords(int $number): string
    {
        if ($number === 0) {
            return 'Zero';
        }

        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
            'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        $scales = ['', 'Thousand', 'Million', 'Billion', 'Trillion'];

        $convertHundreds = function (int $n) use ($ones, $tens): string {
            $words = '';
            if ($n >= 100) {
                $words .= $ones[intdiv($n, 100)] . ' Hundred ';
                $n %= 100;
            }
            if ($n >= 20) {
                $words .= $tens[intdiv($n, 10)];
                if ($n % 10 > 0) {
                    $words .= '-' . $ones[$n % 10];
                }
                $words .= ' ';
            } elseif ($n > 0) {
                $words .= $ones[$n] . ' ';
            }
            return trim($words);
        };

        $negative = $number < 0;
        $number = abs($number);

        $chunks = [];
        $i = 0;
        while ($number > 0) {
            $chunks[$i] = $number % 1000;
            $number = intdiv($number, 1000);
            $i++;
        }

        $parts = [];
        foreach ($chunks as $idx => $chunk) {
            if ($chunk === 0) continue;
            $parts[$idx] = trim($convertHundreds($chunk) . ' ' . ($scales[$idx] ?? ''));
        }
        krsort($parts);

        return ($negative ? 'Negative ' : '') . implode(' ', $parts);
    }
}