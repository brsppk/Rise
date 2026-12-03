<?php

namespace App\Services;

use App\Models\IGG;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use setasign\Fpdi\Fpdi;

class IggReportService
{
    public function collectAttachedPdfs(IGG $igg): array
    {
        $imageLabels = $this->imageLabels();

        $attached = [];
        for ($i = 1; $i <= 6; $i++) {
            $filePath = $igg->{"image_{$i}"};
            if (!$filePath) continue;
            if (strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'pdf') {
                $attached[] = [
                    'label'    => $imageLabels[$i],
                    'path'     => Storage::disk('public')->path($filePath),
                    'filename' => basename($filePath),
                ];
            }
        }
        return $attached;
    }

    private function imageLabels(): array
    {
        return [
            1 => 'Asset Receiving Form',
            2 => 'Asset Receiving Picture',
            3 => 'Vendor Payment Approval',
            4 => 'Alternate Nominee for Account Opening',
            5 => 'LIP Form Picture',
            6 => 'Village Procurement Committee',
        ];
    }

    /**
     * Build every variable igg-pdf.blade.php needs, mirroring
     * IGGController::downloadPdf() exactly so both paths render identically.
     */
    public function buildViewData(IGG $igg): array
    {
        $linkedLip = $igg->getLinkedOrMatchedLipRecord();
        $iggHousehold = $igg->household ?: $igg->getLinkedOrMatchedHouseholdRecord();

        $normalizeEducationCode = function ($value) {
            if ($value === null || $value === '') {
                return null;
            }
            $raw = trim((string) $value);
            if ($raw === '' || !ctype_digit($raw)) {
                return null;
            }
            if (strlen($raw) > 1 && $raw[0] === '2') {
                return (int) substr($raw, 1);
            }
            return (int) $raw;
        };

        $adultFamilyMembers = collect();
        if ($iggHousehold && $iggHousehold->members) {
            $adultFamilyMembers = $iggHousehold->members
                ->filter(fn ($m) => is_numeric($m->age) && (int) $m->age >= 18)
                ->sortByDesc(fn ($m) => in_array($m->head_flag, ['yes', '1'], true) ? 1 : 0)
                ->map(function ($m) use ($iggHousehold, $normalizeEducationCode) {
                    $eduCode = $m->edu_level ?: $normalizeEducationCode($m->schooling);
                    $m->education_label = $eduCode !== null
                        ? $iggHousehold->getEducationLevelName($eduCode)
                        : 'Never attended school';
                    return $m;
                })
                ->values();
        }

        $imageLabels = $this->imageLabels();
        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $thumbsToCleanup = [];

        $assetReceivingPicturePath = null;
        if ($igg->image_2) {
            $assetExt = strtolower(pathinfo($igg->image_2, PATHINFO_EXTENSION));
            $assetLocalPath = Storage::disk('public')->path($igg->image_2);
            if ($assetExt === 'pdf') {
                $assetThumb = $this->generatePdfThumbnail($assetLocalPath, $igg->id . '-asset-top');
                if ($assetThumb) {
                    $thumbsToCleanup[] = $assetThumb;
                }
                $assetReceivingPicturePath = $assetThumb;
            } else {
                $assetReceivingPicturePath = $assetLocalPath;
            }
        }

        $cnicFrontPath = ($iggHousehold && $iggHousehold->cnic_front)
            ? public_path('psc_images/' . $iggHousehold->cnic_front)
            : null;
        if ($cnicFrontPath && !file_exists($cnicFrontPath)) {
            $cnicFrontPath = null;
        }

        $cnicBackPath = ($iggHousehold && $iggHousehold->cnic_back)
            ? public_path('psc_images/' . $iggHousehold->cnic_back)
            : null;
        if ($cnicBackPath && !file_exists($cnicBackPath)) {
            $cnicBackPath = null;
        }

        $galleryItems = [];
        $largeGalleryItems = [];
        $largeImageIndexes = [1, 5];

        for ($i = 1; $i <= 6; $i++) {
            if ($i === 2) continue;
            $filePath = $igg->{"image_{$i}"};
            if (!$filePath) continue;

            $localPath = Storage::disk('public')->path($filePath);
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

            if ($ext === 'pdf') {
                $thumbPath = $this->generatePdfThumbnail($localPath, $igg->id . '-' . $i);
                if ($thumbPath) {
                    $thumbsToCleanup[] = $thumbPath;
                }
                $item = [
                    'label' => $imageLabels[$i],
                    'displayPath' => $thumbPath,
                    'filename' => basename($filePath),
                ];
            } else {
                $item = [
                    'label' => $imageLabels[$i],
                    'displayPath' => $localPath,
                    'filename' => basename($filePath),
                ];
            }

            if (in_array($i, $largeImageIndexes, true)) {
                $largeGalleryItems[] = $item;
            } else {
                $galleryItems[] = $item;
            }
        }

        // Invoice/Bill — runs once, independent of the numbered image_1..6 fields
        if ($igg->invoice_bill) {
            $invoiceLocalPath = Storage::disk('public')->path($igg->invoice_bill);
            $invoiceExt = strtolower(pathinfo($igg->invoice_bill, PATHINFO_EXTENSION));

            if ($invoiceExt === 'pdf') {
                $invoiceThumb = $this->generatePdfThumbnail($invoiceLocalPath, $igg->id . '-invoice');
                if ($invoiceThumb) {
                    $thumbsToCleanup[] = $invoiceThumb;
                }
                $galleryItems[] = [
                    'label' => 'Invoice/Bill',
                    'displayPath' => $invoiceThumb,
                    'filename' => basename($igg->invoice_bill),
                ];
            } else {
                $galleryItems[] = [
                    'label' => 'Invoice/Bill',
                    'displayPath' => $invoiceLocalPath,
                    'filename' => basename($igg->invoice_bill),
                ];
            }
        }

        return [
            'igg' => $igg,
            'linkedLip' => $linkedLip,
            'iggHousehold' => $iggHousehold,
            'adultFamilyMembers' => $adultFamilyMembers,
            'galleryItems' => $galleryItems,
            'largeGalleryItems' => $largeGalleryItems,
            'assetReceivingPicturePath' => $assetReceivingPicturePath,
            'cnicFrontPath' => $cnicFrontPath,
            'cnicBackPath' => $cnicBackPath,
            '_thumbsToCleanup' => $thumbsToCleanup,
        ];
    }

    public function renderReportPdfBytes(IGG $igg, $linkedLip = null): string
    {
        $viewData = $this->buildViewData($igg);
        $thumbsToCleanup = $viewData['_thumbsToCleanup'];
        unset($viewData['_thumbsToCleanup']);

        $bytes = Pdf::loadView('content.apps.igg.igg-pdf', $viewData)
            ->setPaper('a4', 'portrait')
            ->output();

        foreach ($thumbsToCleanup as $thumb) {
            @unlink($thumb);
        }

        return $bytes;
    }

    /**
     * Render the first page of a PDF as a PNG thumbnail using pdftoppm (poppler-utils).
     */
    private function generatePdfThumbnail(string $pdfPath, string $keySuffix): ?string
    {
        $tempDir = storage_path('app/temp');
        $outputPrefix = $tempDir . '/pdf-thumb-' . $keySuffix . '-' . uniqid();

        try {
            $process = new Process([
                'pdftoppm', '-png', '-f', '1', '-singlefile', '-r', '120', $pdfPath, $outputPrefix
            ]);
            $process->setTimeout(30);
            $process->run();

            if (!$process->isSuccessful()) {
                Log::error('PDF thumbnail generation failed (bulk)', [
                    'pdf' => $pdfPath,
                    'error' => $process->getErrorOutput(),
                ]);
                return null;
            }

            $outputFile = $outputPrefix . '.png';
            return file_exists($outputFile) ? $outputFile : null;
        } catch (\Exception $e) {
            Log::error('PDF thumbnail generation exception (bulk)', [
                'pdf' => $pdfPath,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }


    public function appendIggToMerger(Fpdi $merger, IGG $igg): void
    {
        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        $reportPath = $tempDir . '/bulk-report-' . $igg->id . '-' . uniqid() . '.pdf';
        file_put_contents($reportPath, $this->renderReportPdfBytes($igg));

        $this->importAllPages($merger, $reportPath);
        @unlink($reportPath);
    }


    private function importAllPages(Fpdi $merger, string $sourcePath): void
    {
        $pageCount = $merger->setSourceFile($sourcePath);
        for ($p = 1; $p <= $pageCount; $p++) {
            $tplId = $merger->importPage($p);
            $size = $merger->getTemplateSize($tplId);
            $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
            $merger->AddPage($orientation, [$size['width'], $size['height']]);
            $merger->useTemplate($tplId);
        }
    }

    public function makeMerger(): Fpdi
    {
        $merger = new class extends Fpdi {
            public function Footer()
            {
                $this->SetY(-15);
                $this->SetFont('Helvetica', '', 8);
                $this->SetTextColor(120, 120, 120);
                $this->Cell(0, 10, 'Page ' . $this->PageNo() . ' / {nb}', 0, 0, 'R');
            }
        };
        $merger->AliasNbPages();
        return $merger;
    }
}