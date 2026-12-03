@extends('layouts/layoutMaster')

@section('title', 'TVET Details')

@section('page-script')
@vite(['resources/assets/js/tvet.js'])
@endsection

<script>
window.updateTvetCompletionStatus = function (selectEl, tvetId) {
  const newStatus = selectEl.value;
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

  selectEl.disabled = true;

  fetch(`/tvet/${tvetId}/completion-status`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrfToken,
      'Accept': 'application/json'
    },
    body: JSON.stringify({ completion_status: newStatus })
  })
    .then(response => {
      if (!response.ok) throw new Error('Update failed');
      return response.json();
    })
    .then(() => {
      if (window.Swal) {
        Swal.fire({ icon: 'success', title: 'Updated', text: 'Completion status updated.', timer: 1500, showConfirmButton: false });
      } else {
        alert('Completion status updated.');
      }
    })
    .catch(() => {
      if (window.Swal) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Failed to update completion status.' });
      } else {
        alert('Failed to update completion status.');
      }
      location.reload();
    })
    .finally(() => {
      selectEl.disabled = false;
    });
};
</script>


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

    <div class="row">
        <div class="col-xl-4 col-lg-5 col-md-5">
            <!-- TVET Information Card -->
            <div class="card mb-6">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="icon-base ri ri-bill-line icon-24px text-body me-2"></i>
                        TVET Information
                    </h5>
                </div>
                <div class="card-body">
                    <small class="card-text text-uppercase text-body-secondary small">TVET Details</small>
                    <ul class="list-unstyled my-3 py-1">
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-bill-line icon-24px"></i>
                            <span class="fw-medium mx-2">TVET No:</span>
                            <span>{{ $tvet->tvet_number }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-user-3-line icon-24px"></i>
                            <span class="fw-medium mx-2">Full Name:</span>
                            <span>{{ $tvet->full_name }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-id-card-line icon-24px"></i>
                            <span class="fw-medium mx-2">CNIC:</span>
                            <span>{{ $tvet->cnic }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-phone-line icon-24px"></i>
                            <span class="fw-medium mx-2">Contact:</span>
                            <span>{{ $tvet->contact_no }}</span>
                        </li>
                    </ul>

                    <small class="card-text text-uppercase text-body-secondary small">Status & Details</small>
                    <ul class="list-unstyled my-3 py-1">
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-checkbox-circle-line icon-24px"></i>
                            <span class="fw-medium mx-2">Status:</span>
                            <span class="badge bg-{{ 
                                $tvet->status === 'approved' ? 'success' : 
                                ($tvet->status === 'rejected' ? 'danger' : 
                                ($tvet->status === 'forwarded' ? 'success' : 
                                ($tvet->status === 'under_review' ? 'warning' : 'secondary')))
                            }}">{{ ucfirst(str_replace('_', ' ', $tvet->status)) }}</span>
                        </li>

                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-list-check-2 icon-24px"></i>
                            <span class="fw-medium mx-2">Completion:</span>
                            <span>
                                @if($tvet->status === \App\Models\TvetData::STATUS_APPROVED)
                                    @if($canUpdateCompletion)
                                        <select class="form-select form-select-sm d-inline-block" style="width:auto"
                                                onchange="window.updateTvetCompletionStatus(this, {{ $tvet->id }})">
                                            @foreach($completionOptions as $val => $label)
                                                <option value="{{ $val }}" {{ ($tvet->completion_status ?? 'not_started') === $val ? 'selected' : '' }}>
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @else
                                        {{ $completionOptions[$tvet->completion_status ?? 'not_started'] }}
                                    @endif
                                @else
                                    <span class="text-muted">N/A</span>
                                @endif
                            </span>
                        </li>

                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-user-line icon-24px"></i>
                            <span class="fw-medium mx-2">Created By:</span>
                            <span>{{ $tvet->creator->name ?? 'System' }}</span>
                        </li>
                    </ul>

                    <small class="card-text text-uppercase text-body-secondary small">Location</small>
                    <ul class="list-unstyled mb-0 mt-3 pt-1">
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-compass-3-line icon-24px"></i>
                            <span class="fw-medium mx-2">District:</span>
                            <span>{{ $tvet->district->name ?? 'N/A' }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-compass-2-line icon-24px"></i>
                            <span class="fw-medium mx-2">Tehsil:</span>
                            <span>{{ $tvet->tehsil->name ?? 'N/A' }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-4">
                            <i class="icon-base ri ri-compass-fill icon-24px"></i>
                            <span class="fw-medium mx-2">UC:</span>
                            <span>{{ $tvet->uc->name ?? 'N/A' }}</span>
                        </li>
                        <li class="d-flex align-items-center">
                            <i class="icon-base ri ri-navigation-line icon-24px"></i>
                            <span class="fw-medium mx-2">Village:</span>
                            <span>{{ $tvet->village->name ?? 'N/A' }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-xl-8 col-lg-7 col-md-7">
            <!-- Personal & Training Details -->
            <div class="card card-action mb-6">
                <div class="card-header align-items-center">
                    <h5 class="card-action-title mb-0">
                        <i class="icon-base ri ri-user-3-line icon-24px text-body me-4"></i>
                        Personal &amp; Training Details
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <strong>Entry Date:</strong>
                            <p>{{ $tvet->entry_date ? \Carbon\Carbon::parse($tvet->entry_date)->format('d-m-Y') : 'N/A' }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong>Gender:</strong>
                            <p>{{ ucfirst($tvet->sex) }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong>Age:</strong>
                            <p>{{ $tvet->age }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong>Education Level:</strong>
                            <p>{{ $tvet->education_level }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong>Training Trade:</strong>
                            <p>{{ $tvet->training_trade }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong>Prior TVET:</strong>
                            <p><span class="badge bg-{{ $tvet->completed_tvet_course ? 'success' : 'secondary' }}">{{ $tvet->completed_tvet_course ? 'Yes' : 'No' }}</span></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Employment & Income -->
            <div class="card card-action mb-6">
                <div class="card-header align-items-center">
                    <h5 class="card-action-title mb-0">
                        <i class="icon-base ri ri-briefcase-line icon-24px text-body me-4"></i>
                        Employment &amp; Income
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <strong>Current Status:</strong>
                            <p>{{ ucfirst(str_replace('_', ' ', $tvet->current_working_status)) }}</p>
                        </div>
                        <div class="col-md-6">
                            <strong>Current Income:</strong>
                            <p>{{ $tvet->current_monthly_income ? number_format($tvet->current_monthly_income, 2) . ' PKR' : 'N/A' }}</p>
                        </div>
                        <div class="col-md-6">
                            <strong>Post-Training Plan:</strong>
                            <p>{{ ucfirst(str_replace('_', ' ', $tvet->post_training_plan)) }}</p>
                        </div>
                        <div class="col-md-6">
                            <strong>Expected Income:</strong>
                            <p>{{ $tvet->expected_monthly_income ? number_format($tvet->expected_monthly_income, 2) . ' PKR' : 'N/A' }}</p>
                        </div>
                        @if($tvet->post_training_plan === 'self_employment')
                            <div class="col-md-6">
                                <strong>SE Supporter:</strong>
                                <p>{{ $tvet->self_employment_supporter ?? 'N/A' }}</p>
                            </div>
                            <div class="col-md-6">
                                <strong>SE Location:</strong>
                                <p>{{ $tvet->self_employment_location ?? 'N/A' }}</p>
                            </div>
                        @elseif($tvet->post_training_plan === 'employment')
                            <div class="col-md-12">
                                <strong>Employers:</strong>
                                <p>{{ $tvet->potential_employers ?? 'N/A' }}</p>
                            </div>
                        @elseif($tvet->post_training_plan === 'business')
                            <div class="col-md-12">
                                <strong>Business Name:</strong>
                                <p>{{ $tvet->business_name ?? 'N/A' }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Assessment & Documents -->
            <div class="card card-action mb-6">
                <div class="card-header align-items-center">
                    <h5 class="card-action-title mb-0">
                        <i class="icon-base ri ri-survey-line icon-24px text-body me-4"></i>
                        Assessment &amp; Documents
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <strong>Age 18-35:</strong>
                            <p><span class="badge bg-{{ $tvet->age_between_18_35 ? 'success' : 'secondary' }}">{{ $tvet->age_between_18_35 ? 'Yes' : 'No' }}</span></p>
                        </div>
                        <div class="col-md-4">
                            <strong>Fit:</strong>
                            <p><span class="badge bg-{{ $tvet->fitness ? 'success' : 'secondary' }}">{{ $tvet->fitness ? 'Yes' : 'No' }}</span></p>
                        </div>
                        <div class="col-md-4">
                            <strong>Market OK:</strong>
                            <p><span class="badge bg-{{ $tvet->market_suitable ? 'success' : 'secondary' }}">{{ $tvet->market_suitable ? 'Yes' : 'No' }}</span></p>
                        </div>
                        <div class="col-md-4">
                            <strong>Full Duration:</strong>
                            <p><span class="badge bg-{{ $tvet->attend_full_duration ? 'success' : 'secondary' }}">{{ $tvet->attend_full_duration ? 'Yes' : 'No' }}</span></p>
                        </div>
                        <div class="col-md-4">
                            <strong>Can Travel:</strong>
                            <p><span class="badge bg-{{ $tvet->travel_training ? 'success' : 'secondary' }}">{{ $tvet->travel_training ? 'Yes' : 'No' }}</span></p>
                        </div>
                        <div class="col-md-12">
                            <strong>Remarks:</strong>
                            <p>{{ $tvet->livelihood_remarks ?? 'N/A' }}</p>
                        </div>
                    </div>
                    <hr>
                    <div class="row g-2">
                        @forelse($tvet->documents as $document)
                            <div class="col-md-6">
                                <a href="{{ $document->url }}" target="_blank" class="btn btn-sm btn-outline-primary w-100">
                                    <i class="ri-download-line me-1"></i> {{ ucwords(str_replace('_', ' ', $document->type)) }}
                                </a>
                            </div>
                        @empty
                            <div class="col-md-12">
                                <p class="text-muted mb-0">No documents uploaded</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

            <!-- Activity Timeline & Actions -->
            <div class="col-xl-12 col-lg-12 col-md-14">
            <div class="card card-action mb-6">
                <div class="card-header align-items-center">
                    <h5 class="card-action-title mb-0">
                        <i class="icon-base ri ri-bar-chart-2-line icon-24px text-body me-4"></i>
                        Activity Timeline &amp; Actions
                    </h5>
                </div>
                <div class="card-body pt-5">
                    <!-- Action Buttons -->
                    <div class="mb-4 d-flex flex-wrap gap-2" id="action-buttons-container">
                        @php
                            $user = auth()->user();
                            $isDistrictStaff = $user->hasAnyRole(['dpc', 'district_staff']);
                            $isHeadOffice = $user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office']);
                            $canApprove = $tvet->canBeApprovedBy($user);
                            $canEdit = $tvet->canBeEditedBy($user);
                        @endphp

                        @if($tvet->status === 'forwarded' && $canApprove)
                            <form action="{{ route('tvet.approve', $tvet->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-success">
                                    <i class="ri-check-line me-1"></i> Approve
                                </button>
                            </form>
                            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#underReviewModal">
                                <i class="ri-question-line me-1"></i> Send To Under Review
                            </button>
                        @elseif($tvet->status === 'draft' && $canEdit)
                            <form action="{{ route('tvet.submit', $tvet->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-primary">
                                    <i class="ri-send-plane-line me-1"></i> Submit for Approval
                                </button>
                            </form>
                        @elseif($tvet->status === 'under_review' && $canEdit && $isDistrictStaff)
                            <form action="{{ route('tvet.submit', $tvet->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-primary">
                                    <i class="ri-send-plane-line me-1"></i> Forward to Head Office
                                </button>
                            </form>
                        @endif

                        @if($canEdit)
                            <button type="button" class="btn btn-warning" onclick="location.href='{{ route('tvet.edit', $tvet->id) }}'">
                                <i class="ri-edit-line me-1"></i> Edit
                            </button>
                        @endif
                    </div>

                    <!-- Status Timeline -->
                    <ul class="timeline card-timeline mb-0">
                        @forelse($tvet->statuses->sortByDesc('created_at') as $status)
                            <li class="timeline-item timeline-item-transparent">
                                <span class="timeline-point timeline-point-{{ 
                                    $status->status === 'approved' ? 'success' : 
                                    ($status->status === 'rejected' ? 'danger' : 
                                    ($status->status === 'forwarded' ? 'success' : 'warning'))
                                }}"></span>
                                <div class="timeline-event">
                                    <div class="timeline-header mb-3">
                                        <h6 class="mb-0">
                                            {{ ucfirst(str_replace('_', ' ', $status->status)) }} by {{ $status->user->name ?? 'System' }}
                                        </h6>
                                        <small class="text-body-secondary">{{ $status->created_at->diffForHumans() }}</small>
                                    </div>
                                    <p class="mb-2">
                                        <strong>Status:</strong>
                                        <span class="badge bg-{{ 
                                            $status->status === 'approved' ? 'success' : 
                                            ($status->status === 'rejected' ? 'danger' : 
                                            ($status->status === 'forwarded' ? 'success' : 'warning'))
                                        }}">
                                            {{ ucfirst(str_replace('_', ' ', $status->status)) }}
                                        </span>
                                    </p>
                                    @if($status->comments)
                                        <p class="mb-2"><strong>Comments:</strong> {{ $status->comments }}</p>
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

            <a href="{{ route('tvet-index') }}" class="btn btn-outline-secondary w-100">
                <i class="ri-arrow-left-line me-1"></i> Back
            </a>
        </div>
    </div>

    <div class="modal fade" id="underReviewModal" tabindex="-1" aria-labelledby="underReviewModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('tvet.under-review', $tvet->id) }}">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="underReviewModalLabel">Send TVET to Under Review</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label" for="under_review_comments">Comments</label>
                            <textarea id="under_review_comments" name="comments" class="form-control" rows="4" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Send to Under Review</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    </div>
</div>
@endsection