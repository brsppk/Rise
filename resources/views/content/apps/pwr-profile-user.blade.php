@extends('layouts/layoutMaster')

@section('title', 'PWR Data - View Details')

<!-- Vendor Styles -->
@section('vendor-style')
@vite(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss'])
@endsection

<!-- Page Styles -->
@section('page-style')
@vite(['resources/assets/vendor/scss/pages/page-profile.scss'])
@endsection

<!-- Vendor Scripts -->
@section('vendor-script')
@vite(['resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js'])
@endsection

<!-- Page Scripts -->
@section('page-script')
@vite(['resources/assets/js/pages-profile-user.js'])
@endsection

@section('content')

<!-- CSRF Meta Tag -->
<meta name="csrf-token" content="{{ csrf_token() }}">

<!-- Duplicate CNIC Warning Message -->
@if(isset($isDuplicate) && $isDuplicate && in_array($pwrData->status, ['pending', 'under_review']))
    <div class="alert alert-danger mb-4">
        <i class="ri-alert-line me-2"></i>
        <strong>Warning!</strong> This CNIC is duplicated in the system. Forward to head Office has been disabled. Please Update the Record CNIC with Unique.
    </div>
@endif

<!-- User Profile Content -->
<div class="row">
    <div class="col-xl-4 col-lg-5 col-md-5">
        <!-- About User -->
        <div class="card mb-6">
            <div class="card-body">
                <small class="card-text text-uppercase text-body-secondary small">Location</small>
                <ul class="list-unstyled my-3 py-1">
                    <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-compass-3-line icon-24px"></i><span
                            class="fw-medium mx-2">District:</span> <span>{{$pwrData->district->name ?? 'N/A'}}</span></li>
                    <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-compass-2-line icon-24px"></i><span
                            class="fw-medium mx-2">Tehsil:</span> <span>{{$pwrData->tehsil->name ?? 'N/A'}}</span></li>
                    <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-compass-fill icon-24px"></i><span
                            class="fw-medium mx-2">UC:</span> <span>{{$pwrData->uc->name ?? 'N/A'}}</span></li>
                    <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-navigation-line icon-24px"></i><span
                            class="fw-medium mx-2">Village:</span> <span>{{$pwrData->village->name ?? 'N/A'}}</span></li>
                </ul>

                <small class="card-text text-uppercase text-body-secondary small">Beneficiary Information</small>
                <ul class="list-unstyled my-3 py-1">
                    <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-user-3-line icon-24px"></i><span
                            class="fw-medium mx-2">House hold Name:</span> <span class="household-name">{{$pwrData->household_name ?? 'N/A'}}</span></li>
                    <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-id-card-line icon-24px"></i><span
                            class="fw-medium mx-2">CNIC No:</span> <span class="cnic-number {{ isset($isDuplicate) && $isDuplicate ? 'text-danger fw-bold' : '' }}">{{$pwrData->cnic ?? 'N/A'}}</span></li>
                    <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-phone-line icon-24px"></i><span
                            class="fw-medium mx-2">Contact:</span> <span class="contact-number">{{$pwrData->contact_no ?? 'N/A'}}</span></li>
                </ul>

                <small class="card-text text-uppercase text-body-secondary small">Wealth Ranking & Justification</small>
                <ul class="list-unstyled mt-3 pt-1">
                    <li class="d-flex align-items-center mb-4">
                        <i class="icon-base ri ri-information-line icon-24px text-body me-2"></i>
                        <div class="d-flex flex-wrap">
                            @php
                                $rankClass = match($pwrData->wealth_ranking) {
                                    'Ultra_Poor' => 'danger',
                                    'Vulnerale_Poor' => 'warning',
                                    'Transitory_Poor' => 'info',
                                    'Non_Poor' => 'success',
                                    default => 'secondary'
                                };
                            @endphp
                            <span class="badge bg-{{ $rankClass }} wealth-ranking-badge">{{ $pwrData->wealth_ranking ?? 'N/A' }}</span>
                        </div>
                    </li>
                    <li class="d-flex align-items-start">
                        <i class="icon-base ri ri-file-info-line icon-24px text-body me-2 mt-1"></i>
                        <div class="d-flex flex-wrap justification-text">{{ $pwrData->justification ?? 'N/A' }}</div>
                    </li>
                </ul>

                <small class="card-text text-uppercase text-body-secondary small">Enumerator Information</small>
                <ul class="list-unstyled mb-0 mt-3 pt-1">
                    <li class="d-flex align-items-center mb-4">
                        <i class="icon-base ri ri-map-pin-user-line icon-24px text-body me-2"></i>
                        <span class="fw-medium me-2">Enumerator:</span>
                        <span>{{$pwrData->enumerator_name ?? 'N/A'}}</span>
                    </li>
                    <li class="d-flex align-items-center">
                        <i class="icon-base ri ri-calendar-schedule-line icon-24px text-body me-2"></i>
                        <span class="fw-medium me-2">Submitted Date:</span>
                        <span>{{ \Carbon\Carbon::parse($pwrData->submitted_at)->format('Y-m-d H:i:s') ?? 'N/A' }}</span>
                    </li>
                </ul>
            </div>
        </div>
        <!--/ About User -->
    </div>

    <div class="col-xl-8 col-lg-7 col-md-7">
        <!-- Activity Timeline -->
        <div class="card card-action mb-6">
            <div class="card-header align-items-center">
                <h5 class="card-action-title mb-0">
                    <i class="icon-base ri ri-bar-chart-2-line icon-24px text-body me-4"></i>
                    Activity Timeline & Actions
                </h5>
            </div>
            <div class="card-body pt-5">
                <!-- Action Buttons based on Status and User Role -->
                <div class="mb-4 d-flex flex-wrap gap-2" id="action-buttons-container">
                    @php
                        $userRole = auth()->user()->getRoleNames()->first();
                        $isDistrictStaff = ($userRole == 'dpc' || $userRole == 'district_staff');
			$isDistrictStaffdpc = ($userRole == 'dpc');

			$isDistrictStaffmis = ( $userRole == 'district_staff');

                        $isHeadOffice = ($userRole == 'head_office' || $userRole == 'Admin');
                        $isDuplicate = isset($isDuplicate) ? $isDuplicate : false;
                    @endphp

                    @if($pwrData->status == 'pending')
                        @if($isDistrictStaff)
                            @if($isDuplicate)
                                <button type="button" class="btn btn-success" disabled style="opacity: 0.5; cursor: not-allowed;">
                                    <i class="ri-check-line"></i> Forward To Head Office (Disabled - Duplicate CNIC)
                                </button>
                            @else
				@if($isDistrictStaffdpc)
                                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveModal">
                                    <i class="ri-check-line"></i> Forward To Head Office
                                </button>
				@endif
                            @endif
                            <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#editModal">
                                <i class="ri-edit-line"></i> Edit
                            </button>
                        @endif
                    @elseif($pwrData->status == 'under_review')
                        @if($isDistrictStaff)
                            @if($isDuplicate)
                                <button type="button" class="btn btn-success" disabled style="opacity: 0.5; cursor: not-allowed;">
                                    <i class="ri-check-line"></i> Re-Forward To Head Office (Disabled - Duplicate CNIC)
                                </button>
                            @else
				@if($isDistrictStaffdpc)
                                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveModal">
                                    <i class="ri-check-line"></i> Re-Forward To Head Office
                                </button>
				@endif
                            @endif
                            <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#editModal">
                                <i class="ri-edit-line"></i> Edit & Resubmit
                            </button>
                        @endif
                    @elseif($pwrData->status == 'forwarded')
                        @if($isHeadOffice)
                            <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#archiveModal">
                                <i class="ri-archive-line"></i> Approve
                            </button>
                            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                <i class="ri-close-line"></i> Under Review
                            </button>
                        @endif
                    @endif

                    <a href="{{ url('/pwr?status=' . $pwrData->status) }}" class="btn btn-secondary">
                        <i class="ri-arrow-left-line"></i> Back
                    </a>
                </div>

                <!-- Status Timeline -->
                <ul class="timeline card-timeline mb-0" id="timeline-list">
                    @forelse($pwrData->statuses->sortByDesc('created_at') as $status)
                    <li class="timeline-item timeline-item-transparent">
                        <span class="timeline-point timeline-point-{{
                            $status->status == 'forwarded' ? 'success' :
                            ($status->status == 'under_review' ? 'danger' :
                            ($status->status == 'approved' ? 'secondary' : 'primary'))
                        }}"></span>
                        <div class="timeline-event">
                            <div class="timeline-header mb-3">
                                <h6 class="mb-0">
                                    {{ ucfirst($status->status) }} by {{ $status->user->name ?? 'Unknown' }}
                                </h6>
                                <small class="text-body-secondary">{{ $status->created_at->diffForHumans() }}</small>
                            </div>
                            <p class="mb-2">
                                <strong>Status:</strong>
                                <span class="badge bg-{{
                                    $status->status == 'forwarded' ? 'success' :
                                    ($status->status == 'under_review' ? 'danger' :
                                    ($status->status == 'approved' ? 'secondary' : 'warning'))
                                }}">
                                    {{ ucfirst($status->status) }}
                                </span>
                            </p>
                            @if($status->comments)
                            <p class="mb-2"><strong>Comments:</strong> {{ $status->comments }}</p>
                            @endif
                            <div class="d-flex align-items-center mt-2">
                                <div class="avatar avatar-xs me-2">
                                    <span class="avatar-initial rounded-circle bg-label-{{
                                        $status->status == 'forwarded' ? 'success' :
                                        ($status->status == 'under_review' ? 'danger' : 'secondary')
                                    }}">
                                        {{ substr($status->user->name ?? 'U', 0, 1) }}
                                    </span>
                                </div>
                                <div>
                                    <small class="text-muted">
                                        {{ $status->user->getRoleNames()->first() ?? 'No Role' }} -
                                        {{ $status->created_at->format('Y-m-d H:i:s') }}
                                    </small>
                                </div>
                            </div>
                        </div>
                    </li>
                    @empty
                    <li class="timeline-item timeline-item-transparent" id="no-activity-msg">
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

<!-- Approve Modal (Forward Modal) -->
<div class="modal fade" id="approveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="approveForm" action="{{ route('pwr.approve', $pwrData->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ $pwrData->status == 'under_review' ? 'Re-Forward to Head Office' : 'Forward to Head Office' }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Comments (Optional)</label>
                        <textarea name="comments" class="form-control" rows="3" placeholder="Add any comments..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">{{ $pwrData->status == 'under_review' ? 'Re-Forward' : 'Forward' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Modal (Under Review Modal) -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="rejectForm" action="{{ route('pwr.reject', $pwrData->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Send to Under Review</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Comments (Required)</label>
                        <textarea name="comments" class="form-control" rows="3" required placeholder="Please provide reason for under review..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Send to Under Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Archive Modal (Approve Modal) -->
<div class="modal fade" id="archiveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="archiveForm" action="{{ route('pwr.archive', $pwrData->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Approve Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Comments (Optional)</label>
                        <textarea name="comments" class="form-control" rows="3" placeholder="Add any comments..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Approve</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="editForm" action="{{ route('pwr.update', $pwrData->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Edit PWR Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">District</label>
                            <input type="text" class="form-control" value="{{ $pwrData->district->name ?? 'N/A' }}" readonly disabled>
                            <input type="hidden" name="district_id" value="{{ $pwrData->district_id }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tehsil</label>
                            <input type="text" class="form-control" value="{{ $pwrData->tehsil->name ?? 'N/A' }}" readonly disabled>
                            <input type="hidden" name="tehsil_id" value="{{ $pwrData->tehsil_id }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">UC</label>
                            <input type="text" class="form-control" value="{{ $pwrData->uc->name ?? 'N/A' }}" readonly disabled>
                            <input type="hidden" name="uc_id" value="{{ $pwrData->uc_id }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Village</label>
                            <input type="text" class="form-control" value="{{ $pwrData->village->name ?? 'N/A' }}" readonly disabled>
                            <input type="hidden" name="village_id" value="{{ $pwrData->village_id }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Wealth Ranking</label>
                            <select name="wealth_ranking" class="form-select" required>
                                <option value="">Select Ranking</option>
                                <option value="Ultra_Poor" {{ $pwrData->wealth_ranking == 'Ultra_Poor' ? 'selected' : '' }}>Ultra Poor</option>
                                <option value="Vulnerale_Poor" {{ $pwrData->wealth_ranking == 'Vulnerale_Poor' ? 'selected' : '' }}>Vulnerable Poor</option>
                                <option value="Transitory_Poor" {{ $pwrData->wealth_ranking == 'Transitory_Poor' ? 'selected' : '' }}>Transitory Poor</option>
                                <option value="Non_Poor" {{ $pwrData->wealth_ranking == 'Non_Poor' ? 'selected' : '' }}>Non Poor</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Enumerator Name</label>
                            <input type="text" class="form-control" value="{{ $pwrData->enumerator_name ?? 'N/A' }}" readonly disabled>
                            <input type="hidden" name="enumerator_name" value="{{ $pwrData->enumerator_name }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Household Name</label>
                            <input type="text" name="household_name" class="form-control" value="{{ $pwrData->household_name }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Contact No</label>
                            <input type="text" name="contact_no" class="form-control" value="{{ $pwrData->contact_no }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">CNIC</label>
                            <input type="text" name="cnic" class="form-control" value="{{ $pwrData->cnic }}">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Justification</label>
                            <textarea name="justification" class="form-control" rows="3">{{ $pwrData->justification }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection


<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded');

    // Helper function to handle form submission
    function handleFormSubmit(formId, modalId, successMessage, redirectUrl = null) {
        const form = document.getElementById(formId);
        if (!form) {
            console.log('Form not found:', formId);
            return;
        }

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            console.log(`${formId} submitted`);

            const formData = new FormData(this);
            const actionUrl = this.getAttribute('action');
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;

            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing...';
            submitBtn.disabled = true;

            // First close the modal if open
            if (modalId) {
                const modalElement = document.getElementById(modalId);
                if (modalElement) {
                    const modal = bootstrap.Modal.getInstance(modalElement);
                    if (modal) {
                        modal.hide();
                    }
                }
                // Remove modal backdrop manually
                setTimeout(() => {
                    const backdrops = document.querySelectorAll('.modal-backdrop');
                    backdrops.forEach(backdrop => backdrop.remove());
                    document.body.classList.remove('modal-open');
                    document.body.style.overflow = '';
                    document.body.style.paddingRight = '';
                }, 150);
            }

            fetch(actionUrl, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                console.log('Response:', data);

                if (data.success) {
                    // Show success message with custom configuration
                    Swal.fire({
                        title: 'Success!',
                        text: data.message || successMessage,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false,
                        backdrop: true,
                        allowOutsideClick: false,
                        didOpen: () => {
                            // Ensure modal backdrops are removed
                            const backdrops = document.querySelectorAll('.modal-backdrop');
                            backdrops.forEach(backdrop => backdrop.remove());
                            document.body.classList.remove('modal-open');
                            document.body.style.overflow = '';
                            document.body.style.paddingRight = '';
                        }
                    }).then(() => {
                        if (redirectUrl) {
                            window.location.href = redirectUrl;
                        } else {
                            window.location.reload();
                        }
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: data.message || 'Something went wrong',
                        icon: 'error',
                        confirmButtonText: 'OK',
                        backdrop: true,
                        allowOutsideClick: false
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error!',
                    text: 'Network error. Please try again.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    backdrop: true,
                    allowOutsideClick: false
                });
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
    }

    // Helper function to handle status change modals (Approve, Reject, Archive)
    function handleStatusForm(formId, modalId, successMessage) {
        const form = document.getElementById(formId);
        if (!form) {
            console.log('Form not found:', formId);
            return;
        }

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            console.log(`${formId} submitted`);

            const formData = new FormData(this);
            const actionUrl = this.getAttribute('action');
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;

            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing...';
            submitBtn.disabled = true;

            // First close the modal
            if (modalId) {
                const modalElement = document.getElementById(modalId);
                if (modalElement) {
                    const modal = bootstrap.Modal.getInstance(modalElement);
                    if (modal) {
                        modal.hide();
                    }
                }
                // Remove modal backdrop
                setTimeout(() => {
                    const backdrops = document.querySelectorAll('.modal-backdrop');
                    backdrops.forEach(backdrop => backdrop.remove());
                    document.body.classList.remove('modal-open');
                    document.body.style.overflow = '';
                    document.body.style.paddingRight = '';
                }, 100);
            }

            fetch(actionUrl, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Success!',
                        text: data.message || successMessage,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false,
                        backdrop: true,
                        allowOutsideClick: false,
                        willOpen: () => {
                            // Ensure clean state before showing SweetAlert
                            const backdrops = document.querySelectorAll('.modal-backdrop');
                            backdrops.forEach(backdrop => backdrop.remove());
                            document.body.classList.remove('modal-open');
                            document.body.style.overflow = '';
                            document.body.style.paddingRight = '';
                        }
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: data.message || 'Something went wrong',
                        icon: 'error',
                        confirmButtonText: 'OK',
                        backdrop: true,
                        allowOutsideClick: false
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error!',
                    text: 'Network error. Please try again.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    backdrop: true,
                    allowOutsideClick: false
                });
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
    }

    // Initialize all forms with proper handlers
    handleFormSubmit('editForm', 'editModal', 'Data updated successfully');
    handleStatusForm('approveForm', 'approveModal', 'Record forwarded successfully');
    handleStatusForm('rejectForm', 'rejectModal', 'Record sent to under review successfully');
    handleStatusForm('archiveForm', 'archiveModal', 'Record approved successfully');

    // Fix for any lingering modal backdrops when page loads
    const cleanModals = () => {
        const backdrops = document.querySelectorAll('.modal-backdrop');
        backdrops.forEach(backdrop => backdrop.remove());
        document.body.classList.remove('modal-open');
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';
    };

    // Clean on page load
    cleanModals();

    // Also clean when any modal is hidden
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('hidden.bs.modal', function() {
            cleanModals();
        });
    });
});
</script>
