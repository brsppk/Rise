@php
    $districtLabel = $districtBreakdown->map(fn ($r) => $r['name'] . ' ' . $r['count'])->implode(' & ');
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 30px 35px 55px 35px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #000; }
    .header-img { width: 100%; max-height: 60px; margin-bottom: 15px; }
    h1 { text-align: center; font-size: 14px; text-decoration: underline; margin-bottom: 3px; }
    h2 { text-align: center; font-size: 13px; text-decoration: underline; margin-top: 0; margin-bottom: 10px; }
    p { text-align: justify; line-height: 1.3; }
    .mark { background: none; color: #000; padding: 0; }
    ul { margin: 10px 0; padding-left: 20px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
    th, td { border: 1px solid #333; padding: 5px; font-size: 8px; text-align: left; }
    th { background-color: #c6e0b4; }
    .grand-total { background-color: #c6e0b4; font-weight: bold; }
    .sig-block { width: 48%; display: inline-block; vertical-align: top; margin-top: 25px; }
    .sig-line { border-top: 1px solid #000; width: 250px; margin-top: 30px; margin-bottom: 3px; }
    .page-break { page-break-before: always; }
    table.ben-table { table-layout: fixed; width: 100%; }
    table.ben-table th, table.ben-table td {
        font-size: 7px;
        padding: 3px 2px;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
</style>
</head>
<body>

@if($logoBase64)
    <img class="header-img" src="data:image/png;base64,{{ $logoBase64 }}">
@endif

<h1>NOTE FOR RECORD</h1>
<h2>Request for Fund Transfer of Income Generation Grants (IGGs) via {{ $providerNames }} for <span class="mark">{{ $totalCount }}</span> Approved Beneficiaries in District <span class="mark">{{ $districtLabel }}</span></h2>

<p>
    This note seeks approval for the electronic disbursement of Income Generation Grants (IGGs) to the verified
    {{ $providerNames }} accounts of <span class="mark">{{ $totalCount }}</span> approved beneficiaries in
    Districts <span class="mark">{{ $districtNames }}</span>. Following field verification, Poverty Scorecard
    validation, and successful account activation, <span class="mark">{{ $totalCount }}</span> beneficiaries
    have been approved to receive a one-time asset creation grant as detailed below.
</p>

<p>
    As per operational arrangements, the transaction/service charge of each payment system, as shown below,
    will be deducted per beneficiary at the time of withdrawal.
</p>

<table>
    <thead>
        <tr>
            <th>Payment System</th><th>Beneficiaries</th><th>Gross Grant (PKR)</th>
            <th>Charge per Beneficiary (PKR)</th><th>Total Charges (PKR)</th><th>Net Amount (PKR)</th>
        </tr>
    </thead>
    <tbody>
        @foreach($providerBreakdown as $p)
        <tr>
            <td>{{ $p['name'] }}</td>
            <td>{{ $p['count'] }}</td>
            <td>{{ number_format($p['gross'], 0) }}</td>
            <td>{{ number_format($p['charge_per'], 0) }}</td>
            <td>{{ number_format($p['total_charge'], 0) }}</td>
            <td>{{ number_format($p['net'], 0) }}</td>
        </tr>
        @endforeach
        <tr class="grand-total">
            <td>Total</td>
            <td>{{ $totalCount }}</td>
            <td>{{ number_format($totalGross, 0) }}</td>
            <td></td>
            <td>{{ number_format($totalCharge, 0) }}</td>
            <td>{{ number_format($totalNet, 0) }}</td>
        </tr>
    </tbody>
</table>

<p>The overall financial layout for this transaction is structured as follows:</p>

<ul>
    <li>Total Number of Approved Beneficiaries: <span class="mark">{{ $totalCount }}</span></li>
    <li>Total Gross Approved Grant: PKR {{ number_format($totalGross, 0) }}/-</li>
    <li>Total Service Charge Deduction: PKR {{ number_format($totalCharge, 0) }}/-</li>
    <li>Total Net Received Amount: PKR {{ number_format($totalNet, 0) }}/-</li>
    <li>Total Financial Requisition: <span class="mark">PKR {{ number_format($totalGross, 0) }}/-</span></li>
</ul>

<p>(Pakistani Rupees <span class="mark">{{ $amountInWords }} Only. = (PKR {{ number_format($totalGross, 0) }}/-)</span></p>

<p>
    It is requested to kindly initiate the disbursement of <span class="mark">PKR {{ number_format($totalGross, 0) }}/-</span>
    to the verified {{ $providerNames }} accounts of <span class="mark">{{ $totalCount }}</span> approved beneficiaries as per the
    beneficiary details including names, CNICs, and mapped account numbers listed in the beneficiary list attached
    at the end of this note for transactional reference.
</p>

<table>
    <thead>
        <tr><th>#</th><th>District</th><th>Beneficiary Count</th><th>Total Approved Capital (PKR)</th></tr>
    </thead>
    <tbody>
        @foreach($districtBreakdown as $i => $row)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $row['name'] }}</td>
            <td>{{ $row['count'] }}</td>
            <td>{{ number_format($row['total'], 0) }}</td>
        </tr>
        @endforeach
        <tr class="grand-total">
            <td colspan="2">Grand-Total</td>
            <td>{{ $totalCount }}</td>
            <td>={{ number_format($totalGross, 0) }}/-</td>
        </tr>
    </tbody>
</table>

<div class="sig-block">
    <strong>Prepared By:</strong>
    <div class="sig-line"></div>
    Coordinator Livelihoods<br>RISE-Programme - BRSP
</div>
<div class="sig-block">
    <strong>Reviewed By:</strong>
    <div class="sig-line"></div>
    Team Lead<br>RISE-Programme - BRSP
</div>

<div class="sig-block">
    <strong>Recommended By:</strong>
    <div class="sig-line"></div>
    Technical Advisor<br>RISE-Programme - BRSP
</div>
<div class="sig-block">
    <strong>Authorized By:</strong>
    <div class="sig-line"></div>
    Chief Financial Officer<br>RISE-Programme - BRSP
</div>

<div class="sig-block">
    <strong>Approved By:</strong>
    <div class="sig-line"></div>
    Chief Executive Officer<br>Balochistan Rural Support Programme-BRSP
</div>

{{-- ===== Beneficiary list: new page after the signatures ===== --}}
<div class="page-break"></div>

<table class="ben-table">
    <thead>
        <tr>
            <th style="width:2.5%">#</th>
            <th style="width:6%">District</th>
            <th style="width:6%">Tehsil</th>
            <th style="width:6%">UC</th>
            <th style="width:7%">Village</th>
            <th style="width:5%">Family ID</th>
            <th style="width:8.5%">Family Head (PSC)</th>
            <th style="width:10%">Head CNIC</th>
            <th style="width:12%">Beneficiary</th>
            <th style="width:10%">Beneficiary CNIC</th>
            <th style="width:6%">Trade</th>
            <th style="width:6%">Amount</th>
            <th style="width:8%">Account</th>
            <th style="width:7%">Payment Method</th>
        </tr>
    </thead>

    <tbody>
        
        @foreach($beneficiaries as $i => $b)
        @php
            $digits = fn ($v) => preg_replace('/\D+/', '', (string) $v);
            $psc = $b->household;
            $headMember = $psc ? $psc->members->first(fn ($m) => in_array($m->head_flag, ['yes', '1'], true)) : null;
            $headName = $psc ? ($psc->beneficiary_name ?: ($headMember->member_name ?? null)) : null;
            $headCnic = $psc->cnic_no ?? null;
            $isHead = $psc && $digits($b->cnic) !== '' && $digits($b->cnic) === $digits($headCnic);
            $member = ($psc && !$isHead)
                ? ($b->rosterMember ?? $psc->members->first(fn ($m) => $digits($m->member_cnic) === $digits($b->cnic)))
                : null;
        @endphp
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $b->district->name ?? 'N/A' }}</td>
            <td>{{ $b->tehsil->name ?? 'N/A' }}</td>
            <td>{{ $b->uc->name ?? 'N/A' }}</td>
            <td>{{ $b->village->name ?? 'N/A' }}</td>
            <td>{{ $b->household->hhid ?? 'N/A' }}</td>
            <td>{{ $psc ? ($headName ?? 'N/A') : 'N/A' }}</td>
            <td>{{ $psc ? ($headCnic ?? 'N/A') : 'N/A' }}</td>
            <td>
                {{ $b->beneficiary_name }}<br>
                <span style="font-size:8px;"><em>
                    @if($isHead)
                        Family Head
                    @elseif($member)
                        Family member{{ $member->relationship_text ? ' — '.$member->relationship_text : '' }}
                    @else
                        Not linked to PSC
                    @endif
                </em></span>
            </td>
            <td>{{ $b->cnic }}</td>
            <td>{{ $b->preferred_trade_enterprise }}</td>
            <td>{{ number_format($b->amount, 0) }}</td>
            <td>{{ $b->account_no }}</td>
            <td>{{ $b->paymentProvider->name ?? 'N/A' }}</td>
        </tr>
        @endforeach


        <tr class="grand-total">

            <td colspan="11">Grand-Total</td>
            <td>{{ number_format($totalGross, 0) }}</td>
            <td colspan="2"></td>
                   </tr>
    </tbody>
</table>

</body>
</html>