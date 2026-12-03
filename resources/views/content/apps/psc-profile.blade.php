@extends('layouts/layoutMaster')

@section('title', 'PSC Data - View Details')

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss'])
@endsection

@section('page-style')
  @vite(['resources/assets/vendor/scss/pages/page-profile.scss'])
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js'])
@endsection

@section('content')

  <meta name="csrf-token" content="{{ csrf_token() }}">

  @php
    $user = auth()->user();
    $isAdmin = $user->hasAnyRole(['admin', 'Admin']);
    $isDistrictStaff = $user->hasAnyRole(['dpc', 'district_staff', 'field_team']);
    $isHeadOffice = $user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office']);
    $canEditPsc = $user->can('psc-edit');
    $canAddMember = $user->hasAnyRole(['psc_family_editor', 'admin', 'Admin', 'head_office', 'Head Office']);
    $currentRanking = $pscData->wealth_ranking ?? optional($pscData->pwrData)->wealth_ranking;
  @endphp

  <!-- Duplicate CNIC Warning -->
  @if ($isDuplicate && in_array($pscData->status, ['forwarded', 'under_review']))
    <div class="alert alert-danger mb-4">
      <i class="ri-alert-line me-2"></i>
      <strong>Warning!</strong> This CNIC is duplicated in the system. Please update the record with a unique CNIC.
    </div>
  @endif

  <div class="row">
    <div class="col-xl-4 col-lg-5 col-md-5">
      <!-- PSC Information Card -->
      <div class="card mb-6">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="icon-base ri ri-bill-line icon-24px text-body me-2"></i>
            PSC Information
          </h5>
        </div>
        <div class="card-body">
          <small class="card-text text-uppercase text-body-secondary small">Location</small>
          <ul class="list-unstyled my-3 py-1">
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-compass-3-line icon-24px"></i>
              <span class="fw-medium mx-2">District:</span>
              <span>{{ $pscData->district->name ?? ($pscData->district_name ?? 'N/A') }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-compass-2-line icon-24px"></i>
              <span class="fw-medium mx-2">Tehsil:</span>
              <span>{{ $pscData->tehsil->name ?? ($pscData->tehsil_name ?? 'N/A') }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-compass-fill icon-24px"></i>
              <span class="fw-medium mx-2">UC:</span>
              <span>{{ $pscData->uc->name ?? ($pscData->uc_name ?? 'N/A') }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-navigation-line icon-24px"></i>
              <span class="fw-medium mx-2">Village:</span>
              <span>{{ $pscData->village->name ?? ($pscData->village_name ?? 'N/A') }}</span>
            </li>
          </ul>

          <small class="card-text text-uppercase text-body-secondary small">Beneficiary Information</small>
          <ul class="list-unstyled my-3 py-1">
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-user-3-line icon-24px"></i>
              <span class="fw-medium mx-2">Beneficiary Name:</span>
              <span class="beneficiary-name">{{ $pscData->beneficiary_name ?? ($pscData->pwrData->household_name ?? 'N/A') }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-id-card-line icon-24px"></i>
              <span class="fw-medium mx-2">CNIC No:</span>
              <span class="cnic-number {{ $isDuplicate ? 'text-danger fw-bold' : '' }}">{{ $pscData->cnic_no ?? 'N/A' }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-calendar-2-line icon-24px"></i>
              <span class="fw-medium mx-2">DOB:</span>
              <span>{{ optional($pscData->cnicMember)->dob ? \Carbon\Carbon::parse(optional($pscData->cnicMember)->dob)->format('d-m-Y') : 'N/A' }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-calendar-check-line icon-24px"></i>
              <span class="fw-medium mx-2">CNIC Expiry:</span>
              <span>{{ optional($pscData->cnicMember)->cnic_expiry ? \Carbon\Carbon::parse(optional($pscData->cnicMember)->cnic_expiry)->format('d-m-Y') : 'N/A' }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-phone-line icon-24px"></i>
              <span class="fw-medium mx-2">Contact:</span>
              <span class="contact-number">{{ $pscData->contact_no ?? ($pscData->pwrData->contact_no ?? 'N/A') }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-calendar-schedule-line icon-24px"></i>
              <span class="fw-medium mx-2">Submitted Date:</span>
              <span>{{ $pscData->submitted_at ? \Carbon\Carbon::parse($pscData->submitted_at)->format('Y-m-d H:i:s') : 'N/A' }}</span>
            </li>
          </ul>

          <small class="card-text text-uppercase text-body-secondary small">PSC Score & Poverty Category</small>
          <ul class="list-unstyled my-3 py-1">
            @php
              $categoryData = $pscData->getPovertyCategory();
            @endphp
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-bar-chart-2-line icon-24px"></i>
              <span class="fw-medium mx-2">Poverty Category:</span>
              <span class="badge bg-label-{{ $categoryData['color'] }}" style="font-size: 14px;">
                <i class="{{ $categoryData['icon'] }} me-1"></i>
                {{ $categoryData['category'] }}
              </span>
            </li>
          </ul>

          <!-- Documents (admin can rotate / crop) -->
          @if ($pscData->cnic_front || $pscData->cnic_back || $pscData->consent_form)
            <small class="card-text text-uppercase text-body-secondary small">Documents</small>
            <ul class="list-unstyled mb-0 mt-3 pt-1">
              @foreach (['cnic_front' => 'CNIC Front', 'cnic_back' => 'CNIC Back', 'consent_form' => 'Consent Form'] as $field => $label)
                @if ($pscData->{$field})
                  <li class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <span class="fw-medium">{{ $label }}:</span>
                      @if ($isAdmin)
                        <button type="button" class="btn btn-sm btn-outline-primary btn-edit-image"
                          data-field="{{ $field }}" data-label="{{ $label }}"
                          data-src="{{ asset('psc_images/' . $pscData->{$field}) }}">
                          <i class="ri-crop-line me-1"></i> Rotate / Crop
                        </button>
                      @endif
                    </div>
                    <a href="{{ asset('psc_images/' . $pscData->{$field}) }}" target="_blank">
                      <img src="{{ asset('psc_images/' . $pscData->{$field}) }}" alt="{{ $label }}"
                        class="doc-thumb" id="img-{{ $field }}">
                    </a>
                  </li>
                @endif
              @endforeach
            </ul>
          @endif

          <style>
            .doc-thumb {
              width: 100%;
              max-width: 100%;
              height: auto;
              object-fit: cover;
              border-radius: 8px;
              border: 1px solid #dee2e6;
              display: block;
            }
          </style>
        </div>
      </div>

      <!-- PWR Information Card -->
      <div class="card mb-6">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="icon-base ri ri-survey-line icon-24px text-body me-2"></i>
            PWR Information
          </h5>
        </div>
        <div class="card-body">
          <small class="card-text text-uppercase text-body-secondary small">Wealth Ranking & Justification</small>
          <ul class="list-unstyled mt-3 pt-1">
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-information-line icon-24px text-body me-2"></i>
              <div class="d-flex flex-wrap">
                @php
                  $rankClass = match ($currentRanking) {
                      'Ultra_Poor' => 'danger',
                      'Vulnerale_Poor' => 'warning',
                      'Transitory_Poor' => 'info',
                      'Non_Poor' => 'success',
                      default => 'secondary',
                  };
                @endphp
                <span class="badge bg-{{ $rankClass }} wealth-ranking-badge">{{ $currentRanking ?? 'N/A' }}</span>
              </div>
            </li>
            <li class="d-flex align-items-start">
              <i class="icon-base ri ri-file-info-line icon-24px text-body me-2 mt-1"></i>
              <div class="d-flex flex-wrap justification-text">{{ $pscData->justification ?? ($pscData->pwrData->justification ?? 'N/A') }}</div>
            </li>
          </ul>

          <small class="card-text text-uppercase text-body-secondary small">Family Summary</small>
          <ul class="list-unstyled mb-0 mt-3 pt-1">
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-group-line icon-24px text-body me-2"></i>
              <span class="fw-medium me-2">Total Members:</span>
              <span>{{ $pscData->members->count() }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-user-star-line icon-24px text-body me-2"></i>
              <span class="fw-medium me-2">Head of Household:</span>
              <span>
                @php
                  $head = $pscData->getHeadOfHousehold();
                @endphp
                {{ $head->member_name ?? 'N/A' }}
              </span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-graduation-cap-line icon-24px text-body me-2"></i>
              <span class="fw-medium me-2">Head Education:</span>
              <span>{{ $pscData->getHeadEducationLevel() }}</span>
            </li>
          </ul>
        </div>
      </div>
    </div>

    <div class="col-xl-8 col-lg-7 col-md-7">
      <!-- Family Members Table -->
      <div class="card card-action mb-6">
        <div class="card-header align-items-center">
          <h5 class="card-action-title mb-0">
            <i class="icon-base ri ri-group-line icon-24px text-body me-4"></i>
            Family Members
          </h5>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-bordered table-hover">
              <thead class="table-light">
                <tr>
                  <th style="width: 5%">#</th>
                  <th style="width: 15%">Name</th>
                  <th style="width: 20%">CNIC Number</th>
                  <th style="width: 15%">CNIC Expiry</th>
                  <th style="width: 12%">Relationship</th>
                  <th style="width: 8%">Gender</th>
                  <th style="width: 8%">Age</th>
                  <th style="width: 12%">Education</th>
                  <th style="width: 10%">Head of Family</th>
                  @if ($isHeadOffice)
                    <th style="width: 10%">Actions</th>
                  @endif
                </tr>
              </thead>
              <tbody>
                @forelse($pscData->members->sortBy(function ($member) {
                  return is_numeric($member->member_no) ? (int) $member->member_no : PHP_INT_MAX;
                }) as $member)
                  <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>{{ $member->member_name ?? 'N/A' }}</td>
                    <td>{{ $member->cnic ?? ($member->member_cnic ?? 'N/A') }}</td>
                    <td>{{ $member->cnic_expiry ? \Carbon\Carbon::parse($member->cnic_expiry)->format('d-m-Y') : 'N/A' }}</td>
                    <td>{{ $member->relationship_text }}</td>
                    <td>{{ $member->gender_text }}</td>
                    <td class="text-center">{{ $member->age ?? 'N/A' }}</td>
                    <td>{{ $pscData->getEducationLevelName($member->schooling) }}</td>
                    <td class="text-center">
                      @if ($member->head_flag == 'yes' || $member->head_flag == '1')
                        <span class="badge bg-label-success">Yes</span>
                      @else
                        <span class="badge bg-label-secondary">No</span>
                      @endif
                    </td>
                    @if ($isHeadOffice)
                      <td class="text-center">
                        @if (!($member->head_flag == 'yes' || $member->head_flag == '1'))
                          <button type="button" class="btn btn-sm btn-outline-danger btn-delete-family-member"
                            data-url="{{ url('/psc/' . $pscData->id . '/family-member/' . $member->id) }}"
                            title="Delete family member">
                            <i class="ri-delete-bin-7-line me-1"></i> Delete
                          </button>
                        @endif
                      </td>
                    @endif
                  </tr>
                @empty
                  <tr>
                    <td colspan="{{ $isHeadOffice ? 10 : 9 }}" class="text-center text-muted py-4">
                      <i class="ri-user-unfollow-line me-2"></i>
                      No family members found
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Activity Timeline & Actions -->
      <div class="card card-action mb-6">
        <div class="card-header align-items-center">
          <h5 class="card-action-title mb-0">
            <i class="icon-base ri ri-bar-chart-2-line icon-24px text-body me-4"></i>
            Activity Timeline & Actions
          </h5>
        </div>
        <div class="card-body pt-5">
          <!-- Action Buttons -->
          <div class="mb-4 d-flex flex-wrap gap-2" id="action-buttons-container">

            {{-- NOTE: kept exactly as in your original (this condition is always true). --}}
            @if ($pscData->status == 'forwarded' || 'approved')
              @if ($isHeadOffice)
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveModal">
                  <i class="ri-check-line"></i> Approve
                </button>
                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#underReviewModal">
                  <i class="ri-close-line"></i> Send to Under Review
                </button>
              @endif
              @if (($isDistrictStaff || $isHeadOffice) && $canEditPsc)
                <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#editModal">
                  <i class="ri-edit-line"></i> Edit
                </button>
              @endif
              @if ($canAddMember)
                <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#addMemberModal">
                  <i class="ri-add-line"></i> Add Family Member
                </button>
              @endif
            @elseif($pscData->status == 'under_review')
              @if ($isDistrictStaff)
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#forwardModal">
                  <i class="ri-check-line"></i> Forward to Head Office
                </button>
              @endif
              @if (($isDistrictStaff || $isHeadOffice) && $canEditPsc)
                <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#editModal">
                  <i class="ri-edit-line"></i> Edit
                </button>
              @endif
            @endif

            <a href="{{ url('/psc?status=' . $pscData->status) }}" class="btn btn-secondary">
              <i class="ri-arrow-left-line"></i> Back
            </a>
          </div>

          <!-- Status Timeline -->
          <ul class="timeline card-timeline mb-0">
            @forelse($pscData->statuses->sortByDesc('created_at') as $status)
              <li class="timeline-item timeline-item-transparent">
                <span
                  class="timeline-point timeline-point-{{ $status->status == 'forwarded' ? 'success' : ($status->status == 'under_review' ? 'danger' : 'secondary') }}"></span>
                <div class="timeline-event">
                  <div class="timeline-header mb-3">
                    <h6 class="mb-0">
                      {{ ucfirst($status->status) }} by {{ $status->user->name ?? 'Unknown' }}
                    </h6>
                    <small class="text-body-secondary">{{ $status->created_at->diffForHumans() }}</small>
                  </div>
                  <p class="mb-2">
                    <strong>Status:</strong>
                    <span
                      class="badge bg-{{ $status->status == 'forwarded' ? 'success' : ($status->status == 'under_review' ? 'danger' : 'secondary') }}">
                      {{ ucfirst($status->status) }}
                    </span>
                  </p>
                  @if ($status->comments)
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
    </div>
  </div>

  <!-- Image Rotate / Crop Modal (admin only) -->
  @if ($isAdmin)
    <div class="modal fade" id="imageEditModal" tabindex="-1">
      <div class="modal-dialog modal-xl">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Edit <span id="imageEditLabel"></span></h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="d-flex flex-wrap gap-2 mb-3">
              <button type="button" class="btn btn-outline-secondary" id="rotateLeft"><i class="ri-anticlockwise-2-line"></i> Rotate Left</button>
              <button type="button" class="btn btn-outline-secondary" id="rotateRight"><i class="ri-clockwise-2-line"></i> Rotate Right</button>
              <button type="button" class="btn btn-outline-secondary" id="rotate180">180°</button>
              <button type="button" class="btn btn-outline-secondary" id="cropReset"><i class="ri-refresh-line"></i> Reset</button>
            </div>
            <div style="max-height:70vh;">
              <img id="cropperImage" style="max-width:100%; display:block;">
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-primary" id="saveImage">Save Image</button>
          </div>
        </div>
      </div>
    </div>
  @endif

  <!-- Forward Modal -->
  <div class="modal fade" id="forwardModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <form id="forwardForm" action="{{ route('psc.forward', $pscData->id) }}" method="POST">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title">Forward to Head Office</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Comments (Optional)</label>
              <textarea name="comments" class="form-control" rows="3"></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-success">Forward</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Under Review Modal -->
  <div class="modal fade" id="underReviewModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <form id="underReviewForm" action="{{ route('psc.under-review', $pscData->id) }}" method="POST">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title">Send to Under Review</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Comments (Required)</label>
              <textarea name="comments" class="form-control" rows="3" required placeholder="Please provide reason..."></textarea>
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

  <!-- Approve Modal -->
  <div class="modal fade" id="approveModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <form id="approveForm" action="{{ route('psc.approve', $pscData->id) }}" method="POST">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title">Approve Record</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Comments (Optional)</label>
              <textarea name="comments" class="form-control" rows="3"></textarea>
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
        <form id="editForm" action="{{ route('psc.update', $pscData->id) }}" method="POST">
          @csrf
          @method('PUT')
          <div class="modal-header">
            <h5 class="modal-title">Edit PSC Data</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">District</label>
                <input type="text" class="form-control"
                  value="{{ $pscData->district->name ?? ($pscData->district_name ?? 'N/A') }}" readonly disabled>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Tehsil</label>
                <input type="text" class="form-control"
                  value="{{ $pscData->tehsil->name ?? ($pscData->tehsil_name ?? 'N/A') }}" readonly disabled>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">UC</label>
                <input type="text" class="form-control"
                  value="{{ $pscData->uc->name ?? ($pscData->uc_name ?? 'N/A') }}" readonly disabled>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Village</label>
                <input type="text" class="form-control"
                  value="{{ $pscData->village->name ?? ($pscData->village_name ?? 'N/A') }}" readonly disabled>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Wealth Ranking</label>
                <select name="wealth_ranking" class="form-select">
                  <option value="">Select Ranking</option>
                  <option value="Ultra_Poor" {{ $currentRanking == 'Ultra_Poor' ? 'selected' : '' }}>Ultra Poor</option>
                  <option value="Vulnerale_Poor" {{ $currentRanking == 'Vulnerale_Poor' ? 'selected' : '' }}>Vulnerable Poor</option>
                  <option value="Transitory_Poor" {{ $currentRanking == 'Transitory_Poor' ? 'selected' : '' }}>Transitory Poor</option>
                  <option value="Non_Poor" {{ $currentRanking == 'Non_Poor' ? 'selected' : '' }}>Non Poor</option>
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Beneficiary Name</label>
                <input type="text" name="beneficiary_name" class="form-control"
                  value="{{ $pscData->beneficiary_name ?? ($pscData->pwrData->household_name ?? '') }}" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Contact No</label>
                <input type="text" name="contact_no" class="form-control"
                  value="{{ $pscData->contact_no ?? ($pscData->pwrData->contact_no ?? '') }}">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">CNIC</label>
                <input type="text" name="cnic_no" class="form-control"
                  value="{{ $pscData->cnic_no ?? ($pscData->pwrData->cnic ?? '') }}"
                  pattern="[0-9]{5}-[0-9]{7}-[0-9]" placeholder="12345-1234567-1">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">DOB</label>
                <input type="date" name="dob" class="form-control"
                  value="{{ optional($pscData->cnicMember)->dob ? \Carbon\Carbon::parse(optional($pscData->cnicMember)->dob)->format('Y-m-d') : '' }}">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">CNIC Expiry</label>
                <input type="date" name="cnic_expiry" class="form-control"
                  value="{{ optional($pscData->cnicMember)->cnic_expiry ? \Carbon\Carbon::parse(optional($pscData->cnicMember)->cnic_expiry)->format('Y-m-d') : '' }}">
              </div>
              <div class="col-md-12 mb-3">
                <label class="form-label">Justification</label>
                <textarea name="justification" class="form-control" rows="3">{{ $pscData->justification ?? ($pscData->pwrData->justification ?? '') }}</textarea>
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

  <!-- Add Family Member Modal -->
  <div class="modal fade" id="addMemberModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <form id="addMemberForm" action="{{ route('psc.add-family-member', $pscData->id) }}" method="POST">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title">Add Family Member</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Member Name</label>
                <input type="text" name="member_name" class="form-control" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">CNIC No</label>
                <input type="text" name="cnic_no" class="form-control" pattern="[0-9]{5}-[0-9]{7}-[0-9]"
                  placeholder="12345-1234567-1" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Relationship</label>
                <select name="relationship" class="form-select" required>
                  <option value="">Select Relationship</option>
                  <option value="1">Head of Family</option>
                  <option value="2">Husband / Wife</option>
                  <option value="3">Son / Daughter</option>
                  <option value="4">Grandson / Granddaughter</option>
                  <option value="5">Mother / Father</option>
                  <option value="6">Sister / Brother</option>
                  <option value="7">Nephew / Niece</option>
                  <option value="8">Daughter-in-law / Son-in-law</option>
                  <option value="9">Sister-in-law / Brother-in-law</option>
                  <option value="10">Mother-in-law / Father-in-law</option>
                  <option value="11">Grandmother / Grandfather</option>
                  <option value="12">Uncle / Aunt</option>
                  <option value="13">Servant</option>
                  <option value="14">Cousin</option>
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Gender</label>
                <select name="gender" class="form-select" required>
                  <option value="">Select gender</option>
                  <option value="Male">Male</option>
                  <option value="Female">Female</option>
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Education</label>
                <select name="education_level" class="form-select" required>
                  <option value="">Select Education</option>
                  @foreach ($educationLevels as $levelCode => $levelName)
                    <option value="{{ $levelCode }}">{{ $levelName }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Age</label>
                <input type="number" name="age" id="addMemberAge" class="form-control" min="0" max="120" readonly>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Date of Birth</label>
                <input type="date" name="dob" id="addMemberDob" class="form-control" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">CNIC Expiry</label>
                <input type="date" name="cnic_expiry" class="form-control" required>
              </div>
              <input type="hidden" name="head_flag" value="no">
              <div class="col-md-12 mb-3">
                <label class="form-label">Comment</label>
                <textarea name="comment" class="form-control" rows="3" required></textarea>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Add Member</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  @if ($isAdmin)
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        const modalEl = document.getElementById('imageEditModal');
        if (!modalEl) return;

        const modal = new bootstrap.Modal(modalEl);
        const imgEl = document.getElementById('cropperImage');
        const saveUrlBase = "{{ url('/psc/' . $pscData->id . '/image') }}";
        let cropper = null,
          currentField = null;

        document.querySelectorAll('.btn-edit-image').forEach(btn => {
          btn.addEventListener('click', function() {
            currentField = this.dataset.field;
            document.getElementById('imageEditLabel').textContent = this.dataset.label;
            imgEl.src = this.dataset.src + '?t=' + Date.now(); // bypass cache
            modal.show();
          });
        });

        modalEl.addEventListener('shown.bs.modal', function() {
          cropper = new Cropper(imgEl, {
            viewMode: 1,
            autoCropArea: 1,
            dragMode: 'move',
            checkOrientation: true,
            background: false
          });
        });

        modalEl.addEventListener('hidden.bs.modal', function() {
          if (cropper) {
            cropper.destroy();
            cropper = null;
          }
          imgEl.removeAttribute('src');
        });

        document.getElementById('rotateLeft').onclick = () => cropper && cropper.rotate(-90);
        document.getElementById('rotateRight').onclick = () => cropper && cropper.rotate(90);
        document.getElementById('rotate180').onclick = () => cropper && cropper.rotate(180);
        document.getElementById('cropReset').onclick = () => cropper && cropper.reset();

        document.getElementById('saveImage').addEventListener('click', function() {
          if (!cropper) return;
          const btn = this;
          const canvas = cropper.getCroppedCanvas({
            maxWidth: 2400,
            maxHeight: 2400,
            fillColor: '#fff',
            imageSmoothingQuality: 'high'
          });

          canvas.toBlob(blob => {
            const fd = new FormData();
            fd.append('image', blob, 'edited.jpg');
            btn.disabled = true;

            fetch(saveUrlBase + '/' + currentField, {
                method: 'POST',
                headers: {
                  'Accept': 'application/json',
                  'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: fd
              })
              .then(r => r.json())
              .then(data => {
                btn.disabled = false;
                if (data.success) {
                  modal.hide();
                  Swal.fire({
                    title: 'Saved!',
                    text: data.message,
                    icon: 'success',
                    timer: 1500,
                    showConfirmButton: false
                  }).then(() => window.location.reload());
                } else {
                  Swal.fire('Error!', data.message || 'Could not save image.', 'error');
                }
              })
              .catch(() => {
                btn.disabled = false;
                Swal.fire('Error!', 'Network error. Please try again.', 'error');
              });
          }, 'image/jpeg', 0.9);
        });
      });
    </script>
  @endif

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      function handleFormSubmit(formId, modalId, successMessage) {
        const form = document.getElementById(formId);
        if (!form) return;

        form.addEventListener('submit', function(e) {
          e.preventDefault();
          const formData = new FormData(this);
          const actionUrl = this.getAttribute('action');

          if (modalId) {
            const modalElement = document.getElementById(modalId);
            const modal = bootstrap.Modal.getInstance(modalElement);
            if (modal) modal.hide();
            setTimeout(() => {
              document.querySelectorAll('.modal-backdrop').forEach(backdrop => backdrop.remove());
              document.body.classList.remove('modal-open');
            }, 100);
          }

          fetch(actionUrl, {
              method: 'POST',
              headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
              },
              body: formData
            })
            .then(response => response.json())
            .then(data => {
              if (data.success) {
                Swal.fire({
                    title: 'Success!',
                    text: data.message,
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                  })
                  .then(() => window.location.reload());
              } else {
                Swal.fire({
                  title: 'Error!',
                  text: data.message,
                  icon: 'error'
                });
              }
            })
            .catch(error => {
              Swal.fire({
                title: 'Error!',
                text: 'Network error. Please try again.',
                icon: 'error'
              });
            });
        });
      }

      handleFormSubmit('forwardForm', 'forwardModal', 'Record forwarded successfully');
      handleFormSubmit('underReviewForm', 'underReviewModal', 'Record sent to under review');
      handleFormSubmit('approveForm', 'approveModal', 'Record approved successfully');
      handleFormSubmit('editForm', 'editModal', 'Data updated successfully');
      handleFormSubmit('addMemberForm', 'addMemberModal', 'Family member added successfully');

      document.querySelectorAll('.btn-delete-family-member').forEach(button => {
        button.addEventListener('click', function() {
          const url = this.getAttribute('data-url');

          Swal.fire({
            title: 'Delete Family Member',
            text: 'Are you sure you want to delete this family member?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel',
          }).then(result => {
            if (!result.isConfirmed) {
              return;
            }

            fetch(url, {
                method: 'DELETE',
                headers: {
                  'Accept': 'application/json',
                  'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
              })
              .then(response => response.json())
              .then(data => {
                if (data.success) {
                  Swal.fire({
                    title: 'Deleted!',
                    text: data.message,
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false,
                  }).then(() => window.location.reload());
                } else {
                  Swal.fire({
                    title: 'Error!',
                    text: data.message || 'Unable to delete member.',
                    icon: 'error',
                  });
                }
              })
              .catch(() => {
                Swal.fire({
                  title: 'Error!',
                  text: 'Network error. Please try again.',
                  icon: 'error',
                });
              });
          });
        });
      });

      const addMemberDob = document.getElementById('addMemberDob');
      const addMemberAge = document.getElementById('addMemberAge');

      function calculateAgeFromDob(dobValue) {
        if (!dobValue) return '';

        const today = new Date();
        const dob = new Date(dobValue);

        if (Number.isNaN(dob.getTime()) || dob > today) {
          return '';
        }

        let age = today.getFullYear() - dob.getFullYear();
        const monthDiff = today.getMonth() - dob.getMonth();

        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
          age--;
        }

        return age >= 0 ? age : '';
      }

      if (addMemberDob && addMemberAge) {
        addMemberDob.addEventListener('change', function() {
          addMemberAge.value = calculateAgeFromDob(this.value);
        });
      }
    });
  </script>

@endsection