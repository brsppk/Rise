@extends('layouts/layoutMaster')

@section('title', 'IGG Details')

@section('page-style')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
@endsection

@section('page-script')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        @if($iggHouseholdCoords)
        var lat = {{ $iggHouseholdCoords['lat'] }};
        var lng = {{ $iggHouseholdCoords['lng'] }};

        var iggMap = L.map('iggLocationMap', {
            scrollWheelZoom: false
        }).setView([lat, lng], 13);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(iggMap);

        L.marker([lat, lng]).addTo(iggMap)
            .bindPopup(@json($igg->beneficiary_name) + '<br>CNIC: ' + @json($igg->cnic))
            .openPopup();
        @endif
    });
</script>
@endsection

@section('content')
<div class="container-fluid">
    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="ri-check-circle-line me-2"></i>
            <strong>Success!</strong> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="ri-alert-circle-line me-2"></i>
            <strong>Error!</strong> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(!empty($igg->rejection_reason) && $igg->status !== 'approved')
        <div class="row mb-3">
            <div class="col-12">
                <div class="alert alert-warning">
                    <strong>Returned for corrections:</strong> {{ $igg->rejection_reason }}
                </div>
            </div>
        </div>
    @endif

    <div class="row">
        <div class="col-xl-4 col-lg-5 col-md-5">

            <!-- IGG Information Card -->
            <div class="card mb-6">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="icon-base ri ri-briefcase-line icon-24px text-body me-2"></i>
                        IGG Information
                    </h5>
                </div>
                <div class="card-body">
                    <small class="card-text text-uppercase text-body-secondary small">Beneficiary Details</small>
                    <ul class="list-unstyled my-3 py-1">
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-user-3-line icon-24px"></i>
                            <span class="fw-medium mx-2">Name:</span>
                            <span>{{ $igg->beneficiary_name }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-id-card-line icon-24px"></i>
                            <span class="fw-medium mx-2">CNIC:</span>
                            <span>{{ $igg->cnic }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-phone-line icon-24px"></i>
                            <span class="fw-medium mx-2">Contact:</span>
                            <span>{{ $igg->contact_no ?? 'N/A' }}</span>
                        </li>
<li class="d-flex align-items-center mb-4">
    <i class="icon-base ri ri-parent-line icon-24px"></i>
    <span class="fw-medium mx-2">Parentage:</span>
    <span>{{ $igg->parentage ?? 'N/A' }}</span>
</li>

                        <li class="d-flex align-items-center mb-4">
    <i class="icon-base ri ri-user-3-line icon-24px"></i>
    <span class="fw-medium mx-2">Gender:</span>
    <span>{{ $igg->gender ?? 'N/A' }}</span>
</li>
<li class="d-flex align-items-center mb-4">
    <i class="icon-base ri ri-wheelchair-line icon-24px"></i>
    <span class="fw-medium mx-2">PWD Status:</span>
    <span class="badge bg-{{ $igg->pwd_status === 'Yes' ? 'info' : 'secondary' }}">{{ $igg->pwd_status ?? 'N/A' }}</span>
</li>
                    </ul>


      

                    <small class="card-text text-uppercase text-body-secondary small">Account Details</small>
                    <ul class="list-unstyled my-3 py-1">
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-account-box-line icon-24px"></i>
                            <span class="fw-medium mx-2">Account No:</span>
                            <span>{{ $igg->account_no }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-money-dollar-circle-line icon-24px"></i>
                            <span class="fw-medium mx-2">Amount:</span>
                            <span class="badge bg-success">PKR {{ number_format($igg->amount, 2) }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-checkbox-circle-line icon-24px"></i>
                            <span class="fw-medium mx-2">Status:</span>
                            <span class="badge bg-{{ $igg->account_opening_status === 'opened' ? 'success' : 'warning' }}">
                                {{ ucfirst($igg->account_opening_status) }}
                            </span>
                        </li>
                        @if($igg->account_opening_date)
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-calendar-line icon-24px"></i>
                            <span class="fw-medium mx-2">Date Opened:</span>
                            <span>{{ \Carbon\Carbon::parse($igg->account_opening_date)->format('d-m-Y') }}</span>
                        </li>
                        @endif
                    </ul>

                    <small class="card-text text-uppercase text-body-secondary small">Location</small>
                    <ul class="list-unstyled mb-0 mt-3 pt-1">
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-compass-3-line icon-24px"></i>
                            <span class="fw-medium mx-2">District:</span>
                            <span>{{ $igg->district?->name ?? 'N/A' }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-compass-2-line icon-24px"></i>
                            <span class="fw-medium mx-2">Tehsil:</span>
                            <span>{{ $igg->tehsil?->name ?? 'N/A' }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-compass-fill icon-24px"></i>
                            <span class="fw-medium mx-2">UC:</span>
                            <span>{{ $igg->uc?->name ?? 'N/A' }}</span>
                        </li>
                        <li class="d-flex align-items-center">
                            <i class="icon-base ri ri-navigation-line icon-24px"></i>
                            <span class="fw-medium mx-2">Village:</span>
                            <span>{{ $igg->village?->name ?? 'N/A' }}</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Workflow Status & Actions -->
            <div class="card mb-6">
                <div class="card-body">
                    @php
                        $statusColor = match($igg->status) {
                            'approved' => 'success',
                            'under_review' => 'warning',
                            'igg_under_review' => 'info',
                            default => 'secondary',
                        };
                        $statusLabel = match($igg->status) {
                            'forwarded' => 'Account & Trade',
                            'under_review' => 'Procurement & Distribution',
                            'igg_under_review' => 'Forwarded',
                            'approved' => 'Approved',
                            default => ucfirst(str_replace('_', ' ', $igg->status)),
                        };
                    @endphp

                    <div class="mb-3">
                        <span class="badge bg-{{ $statusColor }}">
                            {{ $statusLabel }}
                        </span>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        <a href="{{ route('igg-index') }}" class="btn btn-outline-secondary w-100">
                            <i class="icon-base ri ri-arrow-left-line me-2"></i>Back to List
                        </a>

                        <a href="{{ route('igg.pdf', $igg->id) }}" target="_blank" class="btn btn-outline-danger w-100">
                            <i class="icon-base ri ri-file-pdf-2-line me-2"></i>Download PDF
                        </a>
                    </div>
                </div>
            </div>

        </div>

        <div class="col-xl-8 col-lg-7 col-md-7">

            <!-- IGG Details -->
            <div class="card card-action mb-6">
                <div class="card-header align-items-center">
                    <h5 class="card-action-title mb-0">
                        <i class="icon-base ri ri-briefcase-4-line icon-24px text-body me-4"></i>
                        IGG &amp; Business Details
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <strong>Poverty Category:</strong>
                            <p class="badge bg-info">{{ $igg->poverty_category }}</p>
                        </div>
                        <div class="col-md-6">
                            <strong>Preferred Trade/Enterprise:</strong>
                            <p>{{ $igg->preferred_trade_enterprise }}</p>
                        </div>
                        <div class="col-md-6">
                            <strong>Distribution Date:</strong>
                            <p>{{ $igg->entry_date ? \Carbon\Carbon::parse($igg->entry_date)->format('d-m-Y') : 'N/A' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Related Records + Location Map -->
            <div style="display: flex; flex-wrap: wrap; gap: 1.5rem; margin-bottom: 1.5rem;">
                <!-- Related Records - Left Half -->
                <div style="flex: 1 1 320px;">
                    <div class="card card-action h-100">
                        <div class="card-header align-items-center">
                            <h5 class="card-action-title mb-0">
                                <i class="icon-base ri ri-links-line icon-24px text-body me-4"></i>
                                Related Records
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                @if($igg->household)
                                <div class="col-md-12">
                                    <strong>PSC/Household:</strong>
                                    <p class="mb-2">
                                        <span class="badge bg-primary-subtle text-primary-emphasis">{{ $igg->household->household_name ?? $igg->household->name ?? 'PSC Record' }}</span>
                                    </p>
                                    <a href="{{ route('psc.show', $igg->household->id) }}" class="btn btn-sm btn-outline-primary">
                                        View PSC Record
                                    </a>
                                </div>
                                @elseif($igg->hh_id || $igg->cnic)
                                <div class="col-md-12">
                                    <strong>PSC/Household:</strong>
                                    <p class="text-muted mb-2">{{ $igg->getRelatedRecordMatchDescription('psc') ?: 'No PSC/household record found' }}</p>
                                </div>
                                @endif
                                @if($igg->rosterMember)
                                <div class="col-md-12">
                                    <strong>Roster Member:</strong>
                                    <p class="mb-2">{{ $igg->rosterMember->member_name ?? $igg->rosterMember->name ?? 'N/A' }}</p>
                                </div>
                                @elseif($igg->roster_id || $igg->cnic)
                                <div class="col-md-12">
                                    <strong>Roster Member:</strong>
                                    <p class="text-muted mb-2">{{ $igg->getRelatedRecordMatchDescription('member') ?: 'No PSC family member record found' }}</p>
                                </div>
                                @endif
                                @php
                                    $linkedLip = $igg->getLinkedOrMatchedLipRecord();
                                @endphp
                                @if($linkedLip)
                                <div class="col-md-12">
                                    <strong>LIP Record:</strong>
                                    <p class="mb-2">
                                        @if($linkedLip->full_name && $linkedLip->cnic)
                                         <B> Name: </b> {{ $linkedLip->full_name }} <B>CNIC: </b>{{ $linkedLip->cnic }}
                                        @elseif($linkedLip->full_name)
                                            {{ $linkedLip->full_name }}
                                        @elseif($linkedLip->cnic)
                                            {{ $linkedLip->cnic }}
                                        @else
                                            LIP Record
                                        @endif
                                    </p>
                                    <a href="{{ route('lip.show', $linkedLip->id) }}" class="btn btn-sm btn-outline-success">
                                        View LIP Record
                                    </a>
                                </div>
                                @elseif($igg->lip_id || $igg->cnic)
                                <div class="col-md-12">
                                    <strong>LIP Status:</strong>
                                    <p class="text-muted mb-0">{{ $igg->getRelatedRecordMatchDescription('lip') ?: 'No associated LIP record found' }}</p>
                                </div>
                                @else
                                <div class="col-md-12">
                                    <strong>LIP Status:</strong>
                                    <p class="text-muted mb-0">No associated LIP record found</p>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Household Location Map - Right Half -->
                <div style="flex: 1 1 320px;">
                    <div class="card h-100">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="icon-base ri ri-map-pin-line icon-24px text-body me-2"></i>
                                Household Location
                            </h5>
                        </div>
                        <div class="card-body">
                            @if($iggHouseholdCoords)
                            <div id="iggLocationMap" style="height: 280px; border-radius: 8px;"></div>
                            <div class="mt-3 text-center">
                                <a href="https://www.google.com/maps?q={{ $iggHouseholdCoords['lat'] }},{{ $iggHouseholdCoords['lng'] }}"
                                    target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                                    <i class="icon-base ri ri-external-link-line me-1"></i>Open in Google Maps
                                </a>
                            </div>
                            @else
                            <p class="text-muted mb-0 text-center">
                                <i class="icon-base ri ri-map-pin-off-line me-1"></i>
                                No geo-location available for this household.
                            </p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

<!-- Vendor Information -->
<div class="card card-action mb-6">
    <div class="card-header align-items-center">
        <h5 class="card-action-title mb-0">
            <i class="icon-base ri ri-store-2-line icon-24px text-body me-4"></i>
            Vendor Information
        </h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <strong>Vendor Name:</strong>
                <p>{{ $igg->vendor_name ?? 'N/A' }}</p>
            </div>
            <div class="col-md-4">
                <strong>Vendor Company:</strong>
                <p>{{ $igg->vendor_company ?? 'N/A' }}</p>
            </div>
            <div class="col-md-4">
                <strong>Contact Number:</strong>
                <p>{{ $igg->vendor_contact_no ?? 'N/A' }}</p>
            </div>
        </div>
    </div>
</div>


            <!-- Images Gallery -->
             @if($igg->image_1 || $igg->image_2 || $igg->image_3 || $igg->image_4 || $igg->image_5 || $igg->image_6 || $igg->invoice_bill)
            <div class="card card-action mb-6">
                <div class="card-header align-items-center">
                    <h5 class="card-action-title mb-0">
                        <i class="icon-base ri ri-image-gallery-line icon-24px text-body me-4"></i>
                        Images/Files Gallery
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @php
                            $imageLabels = [
                                1 => 'Asset Receiving Form',
                                2 => 'Asset Receiving Picture',
                                3 => 'Vendor Payment Approval',
                                4 => 'Alternate Nominee for Account Opening',
                                5 => 'LIP Form Picture',
                                6 => 'Village Procurement Committee',
                            ];
                        @endphp
                        @for($i = 1; $i <= 6; $i++)
                            @if($igg->{"image_{$i}"})
                            @php
                                $filePath = $igg->{"image_{$i}"};
                                $fileUrl = Illuminate\Support\Facades\Storage::url($filePath);
                                $fileExtension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                                $isPdf = $fileExtension === 'pdf';
                                $label = $imageLabels[$i];
                            @endphp
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100">
                                    <h6 class="fw-semibold mb-2">{{ $label }}</h6>
                                    @if($isPdf)
                                        <div class="d-flex align-items-center justify-content-center bg-light rounded" style="min-height: 180px;">
                                            <div class="text-center">
                                                <i class="ri-file-pdf-line ri-3x text-danger"></i>
                                                <p class="mb-2 mt-2 fw-semibold">PDF Document</p>
                                                <a href="{{ $fileUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                                                    Open PDF in new tab
                                                </a>
                                            </div>
                                        </div>
                                    @else
                                        <a href="{{ $fileUrl }}" target="_blank" rel="noopener noreferrer" class="d-block">
                                            <img src="{{ $fileUrl }}" alt="{{ $label }}" class="img-fluid rounded" style="max-height: 200px; width: 100%; object-fit: cover;">
                                        </a>
                                        <div class="mt-2 text-center">
                                            <small class="text-muted">Click to open full view in a new tab</small>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            @endif
                        @endfor

                        @if($igg->invoice_bill)
@php
    $invoiceFileUrl = Illuminate\Support\Facades\Storage::url($igg->invoice_bill);
    $invoiceExt = strtolower(pathinfo($igg->invoice_bill, PATHINFO_EXTENSION));
    $invoiceIsPdf = $invoiceExt === 'pdf';
@endphp
<div class="col-md-6">
    <div class="border rounded p-3 h-100">
        <h6 class="fw-semibold mb-2">Invoice/Bill</h6>
        @if($invoiceIsPdf)
            <div class="d-flex align-items-center justify-content-center bg-light rounded" style="min-height: 180px;">
                <div class="text-center">
                    <i class="ri-file-pdf-line ri-3x text-danger"></i>
                    <p class="mb-2 mt-2 fw-semibold">PDF Document</p>
                    <a href="{{ $invoiceFileUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                        Open PDF in new tab
                    </a>
                </div>
            </div>
        @else
            <a href="{{ $invoiceFileUrl }}" target="_blank" rel="noopener noreferrer" class="d-block">
                <img src="{{ $invoiceFileUrl }}" alt="Invoice/Bill" class="img-fluid rounded" style="max-height: 200px; width: 100%; object-fit: cover;">
            </a>
            <div class="mt-2 text-center">
                <small class="text-muted">Click to open full view in a new tab</small>
            </div>
        @endif
    </div>
</div>
@endif
                    </div>
                </div>
            </div>
            @endif

            <!-- Activity Timeline & Actions -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="icon-base ri ri-time-line icon-24px text-body me-2"></i>
                        Activity Timeline
                    </h5>
                </div>
                <div class="card-body pt-4">

                    @php
                        $timelineUser = auth()->user();
                        $isDistrictStaff = ($timelineUser->hasRole('district_staff') || $timelineUser->hasRole('dpc'))
                            && ($timelineUser->district_id ?? null) == $igg->district_id;
                        $isHeadOffice = $timelineUser->hasRole('Admin') || $timelineUser->hasAnyRole(['admin', 'head_office', 'Head Office']);
                    @endphp

                    <div class="mb-4 d-flex flex-wrap gap-2">
                        @if($igg->canBeEdited())
                            @can('igg-edit')
                                <a href="{{ route('igg.edit', $igg->id) }}" class="btn btn-primary">
                                    <i class="icon-base ri ri-edit-line me-1"></i>Edit IGG
                                </a>
                            @endcan
                        @else
                            <button class="btn btn-secondary" disabled title="Editing is locked once approved, or until a PSC, LIP, or member record is linked to this IGG">
                                <i class="icon-base ri ri-edit-line me-1"></i>Edit IGG (Locked)
                            </button>
                        @endif

                        @if($igg->status === 'forwarded' && ($isHeadOffice || $isDistrictStaff))
    <form method="POST" action="{{ route('igg.send-to-procurement', $igg->id) }}" class="d-inline">
        @csrf
        <button type="submit" class="btn btn-warning">
            <i class="icon-base ri ri-send-plane-line me-1"></i>Send to Procurement &amp; Distribution
        </button>
    </form>
@endif

                        @if($igg->status === 'under_review')
                            @if($isDistrictStaff)
                                <form method="POST" action="{{ route('igg.mark-distribution-done', $igg->id) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-success">
                                        <i class="icon-base ri ri-check-double-line me-1"></i>Mark Distribution Done
                                    </button>
                                </form>
                            @endif
                            @if($isHeadOffice)
                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#returnToAccountTradeModal">
                                    <i class="icon-base ri ri-arrow-go-back-line me-1"></i>Return to Account &amp; Trade
                                </button>
                            @endif
                        @endif

                        @if($igg->status === 'igg_under_review' && $isHeadOffice)
                            <form method="POST" action="{{ route('igg.approve', $igg->id) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-success">
                                    <i class="icon-base ri ri-check-line me-1"></i>Approve
                                </button>
                            </form>
                            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#returnToProcurementModal">
                                <i class="icon-base ri ri-close-line me-1"></i>Return to Procurement &amp; Distribution
                            </button>
                        @endif
                    </div>

                    <!-- Status Timeline -->
                    <ul class="timeline card-timeline mb-0">
                        @forelse($igg->statuses->sortByDesc('created_at') as $status)
                            @php
                                $point = 'secondary';
                                if(in_array($status->status, ['approved','created','forwarded'])) $point = 'success';
                                if(in_array($status->status, ['rejected','deleted'])) $point = 'danger';
                                if(in_array($status->status, ['under_review','updated'])) $point = 'warning';
                                if($status->status === 'igg_under_review') $point = 'info';
                            @endphp
                            <li class="timeline-item timeline-item-transparent">
                                <span class="timeline-point timeline-point-{{ $point }}">
                                </span>
                                <div class="timeline-event">
                                    <div class="timeline-header mb-3">
  					<h6 class="mb-0">{{ $status->status === 'igg_under_review' ? 'Forwarded' : ucfirst(str_replace('_', ' ', $status->status)) }}</h6>
                                        <small class="text-muted">{{ $status->created_at ? $status->created_at->format('d M Y, H:i') : 'N/A' }}</small>
                                    </div>
                                    <p class="mb-2">
                                        <strong>By:</strong> {{ $status->user?->name ?? 'System' }}
                                    </p>
                                    @if($status->comments)
                                    <p class="mb-0 text-muted">{{ $status->comments }}</p>
                                    @endif
                                </div>
                            </li>
                        @empty
                            <li class="timeline-item timeline-item-transparent">
                                <div class="timeline-event">
                                    <p class="mb-0 text-muted">No activity yet</p>
                                </div>
                            </li>
                        @endforelse
                    </ul>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Head Office -> send Procurement & Distribution back to Account & Trade -->
<div class="modal fade" id="returnToAccountTradeModal" tabindex="-1" aria-labelledby="returnToAccountTradeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('igg.return-to-account-trade', $igg->id) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="returnToAccountTradeModalLabel">Return to Account &amp; Trade</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Comments / Reason</label>
                        <textarea name="comment" class="form-control" rows="4" required placeholder="Describe what needs to be corrected"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Send Back</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Head Office -> send IGG Forwarded back to Procurement & Distribution -->
<div class="modal fade" id="returnToProcurementModal" tabindex="-1" aria-labelledby="returnToProcurementModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('igg.return-to-procurement', $igg->id) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="returnToProcurementModalLabel">Return to Procurement & Distribution</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Comments / Reason</label>
                        <textarea name="comment" class="form-control" rows="4" required placeholder="Describe what's missing or incorrect"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Send Back</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection