<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>IGG Report - {{ $igg->beneficiary_name }}</title>
    <style>
        @page {
            margin: 25px 30px;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10.5px;
            color: #2b2b2b;
        }

        /* Header banner - 3 column: logo / title / logo */
        .header-table {
            width: 100%;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .header-logo-cell {
            width: 15%;
            text-align: center;
        }
        .header-logo-cell img {
            max-height: 55px;
            max-width: 100%;
        }
        .header-title-cell {
            width: 70%;
            text-align: center;
        }
        .header-title-cell .org-name {
            font-size: 13px;
            font-weight: bold;
            color: #000;
            margin: 0;
            text-transform: uppercase;
            line-height: 1.3;
        }
        .doc-title {
            font-size: 10px;
            color: #333;
            margin: 3px 0 0 0;
        }
        .doc-subtitle {
            font-size: 9px;
            color: #555;
            margin: 2px 0 0 0;
            font-weight: bold;
        }

        /* Section titles - black & white, bold + border */
        .section-title {
            background-color: #fff;
            color: #000;
            font-size: 10.5px;
            font-weight: bold;
            padding: 4px 0;
            margin-top: 14px;
            margin-bottom: 6px;
            border-bottom: 1.5px solid #000;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        table.info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }
        table.info-table td {
            padding: 4px 8px;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }
        table.info-table td.label {
            width: 28%;
            color: #666;
            font-weight: bold;
        }
        table.info-table td.value {
            width: 22%;
        }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border: 1px solid #000;
            border-radius: 3px;
            font-size: 9.5px;
            font-weight: bold;
            color: #000;
            background-color: #fff;
        }

        table.compact-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 4px;
}
table.compact-table td {
     padding: 3px 3px;
    border-bottom: 1px solid #eee;
    vertical-align: top;
    font-size: 9.5px;
}
table.compact-table td.label {
    width: 10%;
    color: #666;
    font-weight: bold;
    white-space: nowrap;
}
table.compact-table td.value {
    width: 15%;
    white-space: nowrap;
}

        /* Top photos row - CNIC front + Asset Receiving Picture */
        table.top-photo-table {
            width: 100%;
            margin-bottom: 10px;
            border-spacing: 6px;
            border-collapse: separate;
        }
        table.top-photo-table td {
            text-align: center;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            width: 33.33%;
        }
        .top-photo-img {
            max-width: 100%;
            max-height: 300px;
        }

        /* Image gallery - 2 per row using table layout (dompdf-safe, no flex/grid) */
        table.gallery-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px;
        }
       table.gallery-table td {
    width: 25%;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 6px;
    vertical-align: top;
}
        .gallery-label {
            font-size: 9px;
            font-weight: bold;
            color: #444;
            margin-bottom: 4px;
        }
        .gallery-img {
             max-width: 100%;
    max-height: 110px;
        }
        .pdf-placeholder {
            text-align: center;
            padding: 30px 10px;
            background-color: #f8f9fa;
            font-size: 9px;
            color: #666;
        }

        /* Family members table */
        table.family-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
        }
        table.family-table th {
            background-color: #f5f5f5;
            border-bottom: 1.5px solid #000;
            padding: 4px 6px;
            text-align: left;
            font-size: 8.5px;
            text-transform: uppercase;
        }
        table.family-table td {
            padding: 4px 6px;
            border-bottom: 1px solid #eee;
        }

        /* Timeline (currently disabled) */
        table.timeline-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.timeline-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #eee;
            font-size: 9.5px;
            vertical-align: top;
        }
        .timeline-status {
            font-weight: bold;
        }
        .timeline-status-created { color: #28a745; }
        .timeline-status-updated { color: #6f42c1; }
        .timeline-status-deleted { color: #dc3545; }
        .timeline-meta {
            color: #888;
            font-size: 8.5px;
        }

        .page-break {
            page-break-before: always;
        }
table.compact-table td {
    border-bottom: 1px solid #eee;
    vertical-align: top;
    font-size: 9.5px;
}
table.compact-table td.label {
    color: #666;
    font-weight: bold;
    white-space: nowrap;
    padding: 3px 6px 3px 12px;
}
table.compact-table td.value {
    white-space: nowrap;
    padding: 3px 6px 3px 3px;
}
table.compact-table td.label:first-child {
    padding-left: 6px;
}
.large-gallery-section {
    page-break-before: always;
    margin-top: 10px;
}
table.large-gallery-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 8px;
}
table.large-gallery-table td {
    width: 50%;
    text-align: center;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    vertical-align: top;
}
.large-gallery-img {
    max-width: 100%;
    max-height: 800px;
    display: block;
    margin: 6px auto 0 auto;
}


    </style>
</head>
<body>

    @php
        $resolveLogoAsset = function (array $candidates) {
            foreach ($candidates as $rel) {
                $path = public_path($rel);
                if (file_exists($path)) {
                    return $path;
                }
            }
            return null;
        };

        $gobLogoSrc = $resolveLogoAsset([
            'assets/img/branding/analytics/gob-logo.png',
            'public/assets/img/branding/analytics/gob-logo.png',
            'assets/img/branding/gob-logo.png',
            'public/assets/img/branding/gob-logo.png',
        ]);
        $brspLogoSrc = $resolveLogoAsset([
            'assets/img/branding/analytics/rise-logo.png',
            'public/assets/img/branding/analytics/rise-logo.png',
            'assets/img/branding/rise-logo.png',
            'public/assets/img/branding/rise-logo.png',
        ]);
    @endphp

    <table class="header-table">
        <tr>
            <td class="header-logo-cell">
                @if($gobLogoSrc)
                    <img src="{{ $gobLogoSrc }}">
                @endif
            </td>
            <td class="header-title-cell">
                <p class="org-name">Resilience, Integration and Socio-Economic Empowerment<br>in Balochistan (RISE Balochistan)</p>
                <p class="doc-title">Income Generating Grant (IGG) — Beneficiary Report</p>
                @if($iggHousehold && $iggHousehold->hhid)
                <p class="doc-subtitle">PSC Family ID: {{ $iggHousehold->hhid }}</p>
                @endif
            </td>
            <td class="header-logo-cell">
                @if($brspLogoSrc)
                    <img src="{{ $brspLogoSrc }}">
                @endif
            </td>
        </tr>
    </table>

 
<table class="top-photo-table">
    <tr>
        <td>
            <div class="gallery-label">CNIC Front</div>
            @if($cnicFrontPath)
                <img src="{{ $cnicFrontPath }}" class="top-photo-img">
            @else
                <div class="pdf-placeholder">CNIC picture not available</div>
            @endif
        </td>
        <td>
            <div class="gallery-label">CNIC Back</div>
            @if($cnicBackPath)
                <img src="{{ $cnicBackPath }}" class="top-photo-img">
            @else
                <div class="pdf-placeholder">CNIC back picture not available</div>
            @endif
        </td>
        @if($assetReceivingPicturePath)
        <td>
            <div class="gallery-label">Asset Receiving Picture</div>
            <img src="{{ $assetReceivingPicturePath }}" class="top-photo-img">
        </td>
        @endif
    </tr>
</table>


<div class="section-title">Beneficiary Details</div>
<table class="compact-table">
    <tr>
        <td class="label">Name</td>
        <td class="value">{{ $igg->beneficiary_name }}</td>
        <td class="label">CNIC</td>
        <td class="value">{{ $igg->cnic }}</td>
        <td class="label">Contact No</td>
        <td class="value">{{ $igg->contact_no ?? 'N/A' }}</td>
        <td class="label">Poverty Category</td>
        <td class="value"><span class="badge">{{ $igg->poverty_category }}</span></td>
    </tr>
    <tr>
        <td class="label">Gender</td>
        <td class="value">{{ $igg->gender ?? 'N/A' }}</td>
        <td class="label">PWD Status</td>
        <td class="value">{{ $igg->pwd_status ?? 'N/A' }}</td>
        <td class="label"></td>
        <td class="value"></td>
        <td class="label"></td>
        <td class="value"></td>
    </tr>
</table>
   

<table class="compact-table">
    <tr>
        <td class="label">District</td>
        <td class="value">{{ $igg->district->name ?? 'N/A' }}</td>
        <td class="label">Tehsil</td>
        <td class="value">{{ $igg->tehsil->name ?? 'N/A' }}</td>
        <td class="label">UC</td>
        <td class="value">{{ $igg->uc->name ?? 'N/A' }}</td>
        <td class="label">Village</td>
        <td class="value">{{ $igg->village->name ?? 'N/A' }}</td>
    </tr>
</table>

    <div class="section-title">Business / Enterprise Details</div>
<table class="info-table">
    <tr>
        <td class="label">Preferred Trade/Enterprise</td>
        <td class="value">{{ $igg->preferred_trade_enterprise }}</td>
        <td class="label">Entry Date</td>
        <td class="value">{{ $igg->entry_date ? \Carbon\Carbon::parse($igg->entry_date)->format('d-m-Y') : 'N/A' }}</td>
    </tr>
</table>

    <div class="section-title">Account Details</div>
<table class="compact-table">
    <tr>
        <td class="label">Account No</td>
        <td class="value">{{ $igg->account_no }}</td>
        <td class="label">Amount</td>
        <td class="value"><span class="badge">PKR {{ number_format($igg->amount, 2) }}</span></td>
        <td class="label">Status</td>
        <td class="value"><span class="badge">{{ ucfirst($igg->account_opening_status) }}</span></td>
        <td class="label">Date Opened</td>
        <td class="value">{{ $igg->account_opening_date ? \Carbon\Carbon::parse($igg->account_opening_date)->format('d-m-Y') : 'N/A' }}</td>
    </tr>
</table>
{{--
    <div class="section-title">Related Records</div>
    <table class="info-table">
        <tr>
            <td class="label">PSC / Household</td>
            <td class="value" colspan="3">
                @if($igg->household)
                    {{ $igg->household->household_name ?? $igg->household->name ?? 'Linked PSC Record' }}
                @else
                    <span class="badge">Not Linked</span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="label">Roster Member</td>
            <td class="value" colspan="3">
                @if($igg->rosterMember)
                    {{ $igg->rosterMember->member_name ?? $igg->rosterMember->name ?? 'Linked Member Record' }}
                @else
                    <span class="badge">Not Linked</span>
                @endif
            </td>
        </tr>
        @if($linkedLip ?? null)
        <tr>
            <td class="label">LIP Record</td>
            <td class="value" colspan="3">
                {{ $linkedLip->full_name ?? '' }} @if($linkedLip->cnic) ({{ $linkedLip->cnic }}) @endif
            </td>
        </tr>
        @endif
    </table>
--}}
    @if($adultFamilyMembers->count())
    <div class="section-title">Family Members (Age 18+)</div>
    <table class="family-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>CNIC</th>
                <th>CNIC Expiry</th>
                <th>Relationship</th>
                <th>Gender</th>
                <th>Age</th>
                <th>Education</th>
                <th>Head</th>
            </tr>
        </thead>
        <tbody>
            @foreach($adultFamilyMembers as $index => $member)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $member->member_name ?? 'N/A' }}</td>
                <td>{{ $member->member_cnic ?? 'N/A' }}</td>
                <td>{{ $member->cnic_expiry ? \Carbon\Carbon::parse($member->cnic_expiry)->format('d-m-Y') : 'N/A' }}</td>
                <td>{{ $member->relationship_text ?? 'N/A' }}</td>
                <td>{{ $member->gender_text ?? 'N/A' }}</td>
                <td>{{ $member->age ?? 'N/A' }}</td>
                <td>{{ $member->education_label }}</td>
                <td>
                    @if(in_array($member->head_flag, ['yes', '1'], true))
                        <span class="badge">Head</span>
                    @else
                        -
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if(count($galleryItems))
    <div class="section-title">Images / Files Gallery</div>
    <table class="gallery-table">
        @foreach(array_chunk($galleryItems, 4) as $row)
        <tr>
            @foreach($row as $item)
            <td>
                <div class="gallery-label">{{ $item['label'] }}</div>
                @if($item['displayPath'])
                    <img src="{{ $item['displayPath'] }}" class="gallery-img">
                @else
                    <div class="pdf-placeholder">
                        PDF Document<br>{{ $item['filename'] }}<br>
                        <em>(preview unavailable)</em>
                    </div>
                @endif
            </td>
            @endforeach
            
        </tr>
        @endforeach
    </table>


   @if(count($largeGalleryItems))
    <div class="section-title large-gallery-section">Additional Documents</div>
    <table class="large-gallery-table">
        <tr>
            @foreach($largeGalleryItems as $item)
            <td>
                <div class="gallery-label">{{ $item['label'] }}</div>
                @if($item['displayPath'])
                    <img src="{{ $item['displayPath'] }}" class="large-gallery-img">
                @else
                    <div class="pdf-placeholder">
                        PDF Document<br>{{ $item['filename'] }}<br>
                        <em>(preview unavailable)</em>
                    </div>
                @endif
            </td>
            @endforeach
        </tr>
    </table>
@endif
@endif
    {{--
    <div class="section-title">Activity Timeline</div>
    <table class="timeline-table">
        @forelse($igg->statuses->sortByDesc('created_at') as $status)
        <tr>
            <td style="width: 20%;">
                <span class="timeline-status timeline-status-{{ $status->status }}">
                    {{ ucfirst(str_replace('_', ' ', $status->status)) }}
                </span><br>
                <span class="timeline-meta">{{ $status->created_at ? $status->created_at->format('d M Y, H:i') : 'N/A' }}</span>
            </td>
            <td style="width: 20%;">{{ $status->user?->name ?? 'System' }}</td>
            <td>{{ $status->comments ?? '' }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="3" style="color:#999;">No activity yet</td>
        </tr>
        @endforelse
    </table>
    --}}

</body>
</html>