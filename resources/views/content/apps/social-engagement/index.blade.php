@extends('layouts/layoutMaster')

@section('title', 'Social Engagement')

@section('vendor-style')
@vite([
  'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
  'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
  'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
  'resources/assets/vendor/libs/animate-css/animate.scss',
  'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'
])
@endsection

@section('vendor-script')
@vite([
  'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
  'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'
])
@endsection

@section('page-script')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        $('.datatables-social-engagement').DataTable({
            pageLength: 10,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
            responsive: false,
            scrollX: true,
            order: [],
            dom: '<"row me-2"<"col-md-2"l><"col-md-10"<"dt-action-buttons text-xl-end text-lg-start text-md-start text-muted d-flex align-items-center justify-content-end flex-md-row flex-column"B>>>t<"row mx-2"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
            buttons: [
                {
                    extend: 'collection',
                    className: 'btn btn-outline-secondary dropdown-toggle',
                    text: '<i class="bx bx-export me-1"></i> Export',
                    buttons: [
                        {
                            extend: 'print',
                            text: '<i class="bx bx-printer me-2"></i>Print',
                            className: 'dropdown-item'
                        },
                        {
                            extend: 'csv',
                            text: '<i class="bx bx-file me-2"></i>Csv',
                            className: 'dropdown-item'
                        },
                        {
                            extend: 'excel',
                            text: '<i class="bx bx-file me-2"></i>Excel',
                            className: 'dropdown-item'
                        }
                    ]
                }
            ]
        });

        const filterForm = document.getElementById('filterForm');
        const districtSelect = document.getElementById('filter_district');
        const tehsilSelect = document.getElementById('filter_tehsil');

        if (districtSelect) {
            districtSelect.addEventListener('change', function () {
                if (filterForm) {
                    filterForm.submit();
                }
            });
        }

        if (tehsilSelect) {
            tehsilSelect.addEventListener('change', function () {
                if (filterForm) {
                    filterForm.submit();
                }
            });
        }

        document.getElementById('resetFilters').addEventListener('click', function () {
            if (districtSelect) districtSelect.value = '';
            if (tehsilSelect) tehsilSelect.value = '';
            if (filterForm) filterForm.submit();
        });
    });
</script>
@endsection

@section('content')
<div class="container-fluid">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="ri-check-circle-line me-2"></i>
            <strong>Success!</strong> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif



<!-- Statistics -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="avatar avatar-sm me-3">
                    <span class="avatar-initial rounded bg-label-primary">
                        <i class="icon-base ri ri-calendar-event-line"></i>
                    </span>
                </div>
                <div>
                    <h5 class="mb-0">{{ $totalEvents }}</h5>
                    <small class="text-muted">Total Events</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="avatar avatar-sm me-3">
                    <span class="avatar-initial rounded bg-label-info">
                        <i class="icon-base ri ri-group-line"></i>
                    </span>
                </div>
                <div>
                    <h5 class="mb-0">{{ number_format($totalParticipants) }}</h5>
                    <small class="text-muted">{{ number_format($totalMale) }} Males / {{ number_format($totalFemale) }} Females</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="avatar avatar-sm me-3">
                    <span class="avatar-initial rounded bg-label-warning">
                        <i class="icon-base ri ri-time-line"></i>
                    </span>
                </div>
                <div>
                    <h5 class="mb-0">{{ $forwardedCount }} / {{ $underReviewCount }}</h5>
                    <small class="text-muted">Forwarded / Under Review</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="avatar avatar-sm me-3">
                    <span class="avatar-initial rounded bg-label-success">
                        <i class="icon-base ri ri-check-line"></i>
                    </span>
                </div>
                <div>
                    <h5 class="mb-0">{{ $approvedCount }}</h5>
                    <small class="text-muted">Approved</small>
                </div>
            </div>
        </div>
    </div>
</div>

@if($activityTypeBreakdown->count())
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0"><i class="icon-base ri ri-bar-chart-line me-2"></i>Events by Activity Type</h6>
    </div>
    <div class="card-body">
        <div class="d-flex flex-wrap gap-2">
            @foreach($activityTypeBreakdown as $row)
                <span class="badge bg-label-secondary p-2">
                    {{ $row->event_type }}: <strong>{{ $row->total }}</strong>
                </span>
            @endforeach
        </div>
    </div>
</div>
@endif





    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0"><i class="icon-base ri ri-briefcase-line icon-24px me-2 text-body"></i>Social Engagement Events</h4>
                <p class="text-muted mb-0">View and manage social engagement events and activities.</p>
            </div>
            <a href="{{ route('social-engagement.create') }}" class="btn btn-primary">
                <i class="icon-base ri ri-add-line me-2"></i>Create New Event
            </a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form id="filterForm" method="GET" action="{{ route('social-engagement.index') }}">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label" for="filter_district">District</label>
                        <select id="filter_district" name="district_id" class="form-select">
                            <option value="">All Districts</option>
                            @foreach($districts as $district)
                                <option value="{{ $district->id }}" {{ isset($districtId) && $districtId == $district->id ? 'selected' : '' }}>{{ $district->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="filter_tehsil">Tehsil</label>
                        <select id="filter_tehsil" name="tehsil_id" class="form-select">
                            <option value="">All Tehsils</option>
                            @foreach($tehsils as $tehsil)
                                <option value="{{ $tehsil->id }}" {{ isset($tehsilId) && $tehsilId == $tehsil->id ? 'selected' : '' }}>{{ $tehsil->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 d-flex justify-content-end align-items-end">
                        <button type="button" id="resetFilters" class="btn btn-outline-secondary">
                            <i class="icon-base ri ri-refresh-line me-1"></i>Reset Filters
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-datatable">
            <table class="datatables-social-engagement table">
                <thead>
                    <tr>
                            <th>Level</th>
                    <th>District</th>
                    <th>Nature of activity</th>
                    <th style="min-width:220px;">Event Description</th>
                    <th>Date</th>
                    <th>Venue</th>
                    <th>Male</th>
                    <th>Female</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($engagements as $engagement)
                        <tr>
                            <td>{{ $engagement->event_level }}</td>
                            <td>{{ optional($engagement->district)->name }}</td>
                            <td>{{ $engagement->event_type }}</td>
                            <td class="fw-bold" title="{{ $engagement->activity_title }}">{{ \Illuminate\Support\Str::words($engagement->activity_title, 5, '...') }}</td>
                            <td>{{ $engagement->activity_date ? \Carbon\Carbon::parse($engagement->activity_date)->format('d M Y') : '' }}</td>
                            <td>{{ $engagement->venue }}</td>
                            <td>{{ $engagement->attendance_male }}</td>
                            <td>{{ $engagement->attendance_female }}</td>
                            <td>{{ $engagement->total_participants }}</td>
                            <td><span class="badge bg-secondary">{{ ucfirst(str_replace('_',' ', $engagement->status)) }}</span></td>
                            <td>
                                @php $user = auth()->user(); @endphp
                                <a href="{{ route('social-engagement.show', $engagement->id) }}" class="btn btn-sm btn-icon btn-text-secondary rounded-pill" title="View">
                                    <i class="icon-base ri ri-eye-line icon-18px"></i>
                                </a>
                                @if(in_array($engagement->status, ['forwarded','under_review']) && (
                                    $user->hasRole('Admin') || $user->hasRole('Head Office') || (
                                        $user->hasAnyRole(['district_staff','dpc']) && ($user->district_id ?? null) == $engagement->district_id
                                    )
                                ))
                                    <a href="{{ route('social-engagement.edit', $engagement->id) }}" class="btn btn-sm btn-icon btn-text-primary rounded-pill" title="Edit">
                                        <i class="icon-base ri ri-edit-line icon-18px"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
