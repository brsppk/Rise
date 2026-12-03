<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>EDT Report - {{ $edt->village_label }}</title>
    <style>
        @page { margin: 25px 30px; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #2b2b2b; }

        .header-table { width: 100%; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 14px; }
        .header-table td { vertical-align: middle; }
        .header-logo-cell { width: 15%; text-align: center; }
        .header-logo-cell img { max-height: 55px; max-width: 100%; }
        .header-title-cell { width: 70%; text-align: center; }
        .org-name { font-size: 13px; font-weight: bold; margin: 0; text-transform: uppercase; line-height: 1.3; }
        .doc-title { font-size: 10px; color: #333; margin: 3px 0 0 0; }
        .doc-subtitle { font-size: 9px; color: #555; margin: 2px 0 0 0; font-weight: bold; }

        .section-title { font-size: 10.5px; font-weight: bold; padding: 4px 0; margin-top: 14px; margin-bottom: 6px;
            border-bottom: 1.5px solid #000; text-transform: uppercase; letter-spacing: 0.3px; }

        table.compact-table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        table.compact-table td { border-bottom: 1px solid #eee; vertical-align: top; font-size: 9.5px; padding: 3px 6px; }
        table.compact-table td.label { color: #666; font-weight: bold; white-space: nowrap; width: 12%; }
        table.compact-table td.value { width: 21%; }

        .badge { display: inline-block; padding: 2px 8px; border: 1px solid #000; border-radius: 3px;
            font-size: 9.5px; font-weight: bold; background: #fff; }

        table.gallery-table { width: 100%; border-collapse: separate; border-spacing: 6px; }
        table.gallery-table td { width: 33.33%; border: 1px solid #ddd; border-radius: 4px; padding: 6px; vertical-align: top; text-align: center; }
        .gallery-label { font-size: 9px; font-weight: bold; color: #444; margin-bottom: 4px; text-align: left; }
        .gallery-img { max-width: 100%; max-height: 170px; }
        .pdf-placeholder { text-align: center; padding: 24px 8px; background: #f8f9fa; font-size: 9px; color: #666; }

        .large-gallery-section { page-break-before: always; margin-top: 10px; }
        table.large-gallery-table { width: 100%; border-collapse: separate; border-spacing: 8px; }
        table.large-gallery-table td { width: 50%; text-align: center; padding: 8px; border: 1px solid #ddd; border-radius: 4px; vertical-align: top; }
        .large-gallery-img { max-width: 100%; max-height: 350px; display: block; margin: 6px auto 0 auto; }

        table.roster-table { width: 100%; border-collapse: collapse; font-size: 8.5px; }
        table.roster-table th { background: #f5f5f5; border-bottom: 1.5px solid #000; padding: 4px 4px; text-align: left; font-size: 8px; text-transform: uppercase; }
        table.roster-table td { padding: 4px; border-bottom: 1px solid #ddd; vertical-align: top; }
        tr.row-dup td { background-color: #fde8e8; }
        tr.row-psc td { background-color: #fff3d6; }
        tr.row-both td { background-color: #ffe0cc; }
        .warn-red { color: #b02a37; font-size: 8px; margin-top: 2px; }
        .warn-orange { color: #b25e00; font-size: 8px; margin-top: 2px; }
        .muted { color: #777; }
        .cnic-img { width: 62px; height: 42px; border: 1px solid #ccc; }
        .legend td { font-size: 8.5px; padding: 2px 6px; }
        .swatch { display: inline-block; width: 11px; height: 11px; border: 1px solid #bbb; }

        table.timeline-table { width: 100%; border-collapse: collapse; }
        table.timeline-table td { padding: 5px 8px; border-bottom: 1px solid #eee; font-size: 9.5px; vertical-align: top; }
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

    $statusLabels = ['forwarded' => 'Forwarded', 'under_review' => 'Under Review', 'approved' => 'Approved'];
    $fmtDate = fn($d) => $d ? $d->format('d-m-Y') : 'N/A';

    $geoParts = preg_split('/[\s,]+/', trim($edt->geo_location ?? ''));
    $lat = isset($geoParts[0]) && is_numeric($geoParts[0]) ? (float) $geoParts[0] : null;
    $lng = isset($geoParts[1]) && is_numeric($geoParts[1]) ? (float) $geoParts[1] : null;

    // Attendance sheets and reports are big documents: they get their own pages
    $isLarge = fn($d) => str_starts_with($d['field'], 'attendance') || str_starts_with($d['field'], 'session_report');
    $smallDocs = array_values(array_filter($documents, fn($d) => !$isLarge($d)));
    $largeDocs = array_values(array_filter($documents, fn($d) => $isLarge($d) && $d['name']));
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
            <p class="doc-title">Enterprise Development Training (EDT) — Event Report</p>
            <p class="doc-subtitle">EDT #{{ $edt->id }}</p>
        </td>
        <td class="header-logo-cell">
            @if($brspLogoSrc)
                <img src="{{ $brspLogoSrc }}">
            @endif
        </td>
    </tr>
</table>

<div class="section-title">Training Information</div>
<table class="compact-table">
    <tr>
        <td class="label">District</td><td class="value">{{ $edt->district_label }}</td>
        <td class="label">Tehsil</td><td class="value">{{ $edt->tehsil_label }}</td>
        <td class="label">UC</td><td class="value">{{ $edt->uc_label }}</td>
    </tr>
    <tr>
        <td class="label">Village</td><td class="value">{{ $edt->village_label }}</td>
        <td class="label">Venue</td><td class="value">{{ $edt->training_venue ?? 'N/A' }}</td>
        <td class="label">Coordinates</td><td class="value">{{ $lat !== null && $lng !== null ? $lat.', '.$lng : 'N/A' }}</td>
    </tr>
    <tr>
        <td class="label">Start Date</td><td class="value">{{ $fmtDate($edt->training_start_date) }}</td>
        <td class="label">End Date</td><td class="value">{{ $fmtDate($edt->training_end_date) }}</td>
        <td class="label">Submitted</td><td class="value">{{ $edt->submitted_at ? $edt->submitted_at->format('d-m-Y H:i') : 'N/A' }}</td>
    </tr>
    <tr>
        <td class="label">Participants</td>
        <td class="value">
            {{ $participants->count() }}
            @if ($edt->participant_count !== null && $edt->participant_count !== $totalEntries)
                <span class="muted">(form says {{ $edt->participant_count }})</span>
            @endif
        </td>
        <td class="label">Repeated CNIC</td><td class="value">{{ $hiddenDuplicates }}</td>
        <td class="label">Status</td>
        <td class="value"><span class="badge">{{ $statusLabels[$edt->status] ?? ucfirst($edt->status) }}</span></td>
    </tr>
</table>

<div class="section-title">ECRP</div>
<table class="compact-table">
    <tr>
        <td class="label">Name</td><td class="value">{{ $edt->ecrp_name ?? 'N/A' }}</td>
        <td class="label">Contact</td><td class="value">{{ $edt->ecrp_contact_no ?? 'N/A' }}</td>
        <td class="label"></td><td class="value"></td>
    </tr>
</table>

@if (count($smallDocs))
    <div class="section-title">Photos &amp; Documents</div>
    <table class="gallery-table">
        @foreach (array_chunk($smallDocs, 3) as $row)
            <tr>
                @foreach ($row as $d)
                    <td>
                        <div class="gallery-label">{{ $d['label'] }}</div>
                        @if ($d['display'] ?? null)
                            <img src="{{ $d['display'] }}" class="gallery-img">
                        @elseif ($d['name'])
                            <div class="pdf-placeholder">File not available<br>{{ $d['name'] }}</div>
                        @else
                            <div class="pdf-placeholder">N/A</div>
                        @endif
                    </td>
                @endforeach
                @for ($k = count($row); $k < 3; $k++)
                    <td style="border:none"></td>
                @endfor
            </tr>
        @endforeach
    </table>
@endif

<div class="section-title" style="page-break-before: always;">Participant Roster ({{ $participants->count() }})</div>

<table class="legend" style="margin-bottom:6px;">
    <tr>
        <td><span class="swatch" style="background:#fde8e8"></span> Repeated CNIC</td>
        <td><span class="swatch" style="background:#fff3d6"></span> PSC check failed</td>
        <td><span class="swatch" style="background:#ffe0cc"></span> Both problems</td>
        <td><span class="swatch" style="background:#fff"></span> No issues</td>
    </tr>
</table>

<table class="roster-table">
    <thead>
        <tr>
            <th style="width:4%">#</th>
            <th style="width:22%">Name</th>
            <th style="width:12%">CNIC</th>
            <th style="width:7%">Attends As</th>
            <th style="width:16%">Nominee</th>
            <th style="width:10%">Contact</th>
            <th style="width:8%">Trade</th>
            <th style="width:21%">CNIC Images</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($participants as $p)
            @php
                $dup = $duplicateInfo[$p->id] ?? null;
                $warns = $pscWarnings[$p->id] ?? [];
                $img = $cnicImages[$p->id] ?? [];
                $rowClass = ($dup && $warns) ? 'row-both' : ($dup ? 'row-dup' : ($warns ? 'row-psc' : ''));
            @endphp
            <tr class="{{ $rowClass }}">
                <td>{{ $loop->iteration }}</td>
                <td>
                    {{ $p->participant_name ?? 'N/A' }}
                    @if ($p->source === 'manual')
                        <span class="muted">(added manually)</span>
                    @endif
                    @if ($dup && $dup['type'] === 'earlier')
                        <div class="warn-red">
                            CNIC already used in EDT #{{ $dup['edt_id'] }}
                            ({{ collect([$dup['district'], $dup['village'], $dup['date']])->filter()->implode(' · ') }})
                        </div>
                    @elseif ($dup && $dup['type'] === 'same')
                        <div class="warn-red">Repeated in this roster (same as row #{{ $dup['row'] }})</div>
                    @endif
                    @foreach ($warns as $w)
                        <div class="warn-orange">{{ $w['text'] }}</div>
                    @endforeach
                </td>
                <td>{{ $p->cnic_no ?? 'N/A' }}</td>
                <td>{{ $p->participant_status ?? 'N/A' }}</td>
                <td>
                    @if ($p->nominee_name || $p->nominee_cnic || $p->nominee_contact_no)
                        {{ $p->nominee_name ?? 'N/A' }}
                        <div class="muted">{{ $p->nominee_cnic ?? 'N/A' }}</div>
                        <div class="muted">{{ $p->nominee_contact_no ?? 'N/A' }}</div>
                    @else
                        N/A
                    @endif
                </td>
                <td>{{ $p->contact_no ?? 'N/A' }}</td>
                <td>{{ $p->trade ?? 'N/A' }}</td>
                <td>
                    <table style="border-collapse:collapse;">
                        <tr>
                            <td style="border:none;padding:0 3px 0 0;">
                                @if (!empty($img['front_path']))
                                    <img src="{{ $img['front_path'] }}" class="cnic-img">
                                @else
                                    <span class="muted">N/A</span>
                                @endif
                            </td>
                            <td style="border:none;padding:0;">
                                @if (!empty($img['back_path']))
                                    <img src="{{ $img['back_path'] }}" class="cnic-img">
                                @else
                                    <span class="muted">N/A</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" style="text-align:center;color:#888;padding:14px;">No roster members</td>
            </tr>
        @endforelse
    </tbody>
</table>

@if (count($largeDocs))
    <div class="section-title large-gallery-section">Attendance Sheets &amp; Session Reports</div>
    <table class="large-gallery-table">
        @foreach (array_chunk($largeDocs, 2) as $row)
            <tr>
                @foreach ($row as $d)
                    <td>
                        <div class="gallery-label">{{ $d['label'] }}</div>
                        @if ($d['display'] ?? null)
                            <img src="{{ $d['display'] }}" class="large-gallery-img">
                        @else
                            <div class="pdf-placeholder">File not available<br>{{ $d['name'] }}</div>
                        @endif
                    </td>
                @endforeach
                @if (count($row) < 2)
                    <td style="border:none"></td>
                @endif
            </tr>
        @endforeach
    </table>
@endif

<div class="section-title">Activity Timeline</div>
<table class="timeline-table">
    @forelse ($edt->statuses->sortByDesc('created_at') as $log)
        <tr>
            <td style="width:22%;">
                <strong>{{ $statusLabels[$log->status] ?? ucfirst($log->status) }}</strong><br>
                <span class="muted">{{ $log->created_at ? $log->created_at->format('d M Y, H:i') : 'N/A' }}</span>
            </td>
            <td style="width:22%;">{{ $log->user->name ?? 'Unknown' }}</td>
            <td>{{ $log->comments ?? '' }}</td>
        </tr>
    @empty
        <tr>
            <td style="color:#999;">No activity yet</td>
        </tr>
    @endforelse
</table>

</body>
</html>