@extends('layouts/layoutMaster')

@section('title', 'LIP Details')

@section('vendor-style')
@vite([
'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss'
])
@endsection

@section('vendor-script')
@vite([
'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js'
])
@endsection

@section('page-script')
@vite(['resources/assets/js/lip.js'])
@endsection

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
            <div>
                <h4 class="mb-0">LIP Details</h4>
                <p class="text-muted mb-0">Review the submitted LIP record.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('lip-index') }}" class="btn btn-outline-secondary">Back to List</a>

            </div>
        </div>
    </div>
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif


    <div class="row">
        <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Personal & PWR Link</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">LIP Number</dt><dd class="col-sm-8">{{ $lip->lip_number }}</dd>
                        <dt class="col-sm-4">Status</dt><dd class="col-sm-8">{{ ucfirst($lip->status) }}</dd>
                        <dt class="col-sm-4">CNIC</dt><dd class="col-sm-8">{{ $lip->cnic }}</dd>
                        <dt class="col-sm-4">Full Name</dt><dd class="col-sm-8">{{ $lip->full_name }}</dd>
                        <dt class="col-sm-4">Contact</dt><dd class="col-sm-8">{{ $lip->contact_no }}</dd>
                        <dt class="col-sm-4">District</dt><dd class="col-sm-8">{{ $lip->district->name ?? 'N/A' }}</dd>
                        <dt class="col-sm-4">Tehsil</dt><dd class="col-sm-8">{{ $lip->tehsil->name ?? 'N/A' }}</dd>
                        <dt class="col-sm-4">UC</dt><dd class="col-sm-8">{{ $lip->uc->name ?? 'N/A' }}</dd>
                        <dt class="col-sm-4">Village</dt><dd class="col-sm-8">{{ $lip->village->name ?? 'N/A' }}</dd>
                    </dl>
                </div>
            </div>
        </div>


 <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Basic Information</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Age</dt>
                        <dd class="col-sm-8">{{ $lip->age ?? 'N/A' }}</dd>

                        <dt class="col-sm-4">Gender</dt>
                        <dd class="col-sm-8">{{ $lip->gender ? ucfirst($lip->gender) : 'N/A' }}</dd>

                        <dt class="col-sm-4">Business Exists</dt>
                        <dd class="col-sm-8">{{ $lip->business_exists ? 'Yes' : 'No' }}</dd>

                        <dt class="col-sm-4">Business Name</dt>
                        <dd class="col-sm-8">{{ $lip->business_name ?? 'N/A' }}</dd>

                        @if($lip->business_exists)
                            <dt class="col-sm-4">Business Start Date</dt>
                            <dd class="col-sm-8">{{ $lip->business_start_date ? $lip->business_start_date->format('Y-m-d') : 'N/A' }}</dd>

                            <dt class="col-sm-4">Current Investment</dt>
                            <dd class="col-sm-8">{{ $lip->current_investment ?? 'N/A' }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>




        <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Monthly Financial Summary</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Current Investment</dt><dd class="col-sm-7">{{ $lip->current_investment }}</dd>
                        <dt class="col-sm-5">Own Capital</dt><dd class="col-sm-7">{{ $lip->own_capital }}</dd>
                        <dt class="col-sm-5">Expected Income</dt><dd class="col-sm-7">{{ $lip->expected_income }}</dd>
                        <dt class="col-sm-5">Total Income</dt><dd class="col-sm-7">{{ $lip->total_income }}</dd>
                        <dt class="col-sm-5">Total Expenses</dt><dd class="col-sm-7">{{ $lip->total_expenses }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Earnings</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Person</th>
                                <th>Source</th>
                                <th>Monthly</th>
                                <th>Yearly</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lip->earnings as $earning)
                            <tr>
                                <td>{{ $earning->person_name }}</td>
                                <td>{{ $earning->source }}</td>
                                <td>{{ $earning->monthly_amount }}</td>
                                <td>{{ $earning->yearly_amount }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Household Expenses</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Description</th>
                                <th>Monthly</th>
                                <th>Yearly</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lip->expenses as $expense)
                            <tr>
                                <td>{{ $expense->description }}</td>
                                <td>{{ $expense->monthly_avg }}</td>
                                <td>{{ $expense->yearly_avg }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Materials</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Item No</th>
                                <th>Name / Detail</th>
                                <th>Qty</th>
                                <th>Total Cost</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lip->materials as $material)
                            <tr>
                                <td>{{ $material->item_no }}</td>
                                <td>{{ $material->name_detail }}</td>
                                <td>{{ $material->quantity }}</td>
                                <td>{{ $material->total_cost }}</td>
                            </tr>
                            @endforeach
                        </tbody>
<tfoot>
    <tr>
        <td colspan="3" class="text-end fw-semibold">Materials Total:</td>
        <td class="fw-semibold">
            {{ number_format($lip->materials->sum('total_cost'), 2) }}
        </td>
    </tr>
</tfoot>

                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Skills</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Relation</th>
                                <th>Skill</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lip->skills as $skill)
                            <tr>
                                <td>{{ $skill->name }}</td>
                                <td>{{ $skill->relation }}</td>
                                <td>{{ $skill->skill_name }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
 

    <!-- Activity Timeline & Actions -->
    <div class="row">
        <div class="col-12">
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
                        @php
                            $user = auth()->user();
                            $isDistrictStaff = $user->hasAnyRole(['district_staff', 'dpc', 'field_team']);
                            $isHeadOffice = $user->hasAnyRole(['head_office', 'admin', 'Admin', 'head-office', 'Head Office']);
                        @endphp

                        @if ($lip->status == 'draft' && ($lip->created_by == auth()->id() || $isHeadOffice))
                            <form action="{{ route('lip.submit', $lip->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-warning" onclick="return confirm('Submit this LIP for approval?')">Submit for Approval</button>
                            </form>
                        @endif

                        @if (in_array($lip->status, ['forwarded', 'pending']))
                            @if ($isHeadOffice)
                                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveModal">
                                    <i class="ri-check-line"></i> Approve
                                </button>
                                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#underReviewModal">
                                    <i class="ri-close-line"></i> Send to Under Review
                                </button>
                            @endif
                        @elseif($lip->status == 'under_review')
                            @if ($isDistrictStaff && $lip->created_by == auth()->id())
                                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#correctModal">
                                    <i class="ri-check-line"></i> Submit Corrections
                                </button>
                            @endif
                        @endif

                        @if ($isDistrictStaff || $isHeadOffice)
                            <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#editLipModal">
                                <i class="ri-edit-line"></i> Edit
                            </button>
                        @endif

                        <a href="{{ url('/lip?status=' . $lip->status) }}" class="btn btn-secondary">
                            <i class="ri-arrow-left-line"></i> Back
                        </a>
                    </div>

                    <!-- Status Timeline -->
                    <ul class="timeline card-timeline mb-0">
                        @forelse($lip->statuses as $status)
                            <li class="timeline-item timeline-item-transparent">
                                <span
                                    class="timeline-point timeline-point-{{ $status->status == 'approved' ? 'success' : ($status->status == 'forwarded' ? 'success' : ($status->status == 'under_review' ? 'danger' : 'secondary')) }}"></span>
                                <div class="timeline-event">
                                    <div class="timeline-header mb-3">
                                        <h6 class="mb-0">
                                            {{ ucfirst(str_replace('_', ' ', $status->status)) }} by {{ $status->user->name ?? 'Unknown' }}
                                        </h6>
                                        <small class="text-body-secondary">{{ $status->created_at->diffForHumans() }}</small>
                                    </div>
                                    <p class="mb-2">
                                        <strong>Status:</strong>
                                        <span
                                            class="badge bg-{{ $status->status == 'approved' ? 'success' : ($status->status == 'forwarded' ? 'success' : ($status->status == 'under_review' ? 'danger' : 'secondary')) }}">
                                            {{ ucfirst(str_replace('_', ' ', $status->status)) }}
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
</div>
@endsection

<!-- Approve Modal -->
<div class="modal fade" id="approveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="approveForm" action="{{ route('lip.approve', $lip->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Approve LIP</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0">Are you sure you want to approve this LIP?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Approve</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Under Review Modal -->
<div class="modal fade" id="underReviewModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="underReviewForm" action="{{ route('lip.under-review', $lip->id) }}" method="POST">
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

    @if($isDistrictStaff || $isHeadOffice)
        <div class="modal fade" id="editLipModal" tabindex="-1" aria-labelledby="editLipModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content">
                    <form action="{{ route('lip.update', $lip->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title" id="editLipModalLabel">Edit LIP Record</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>PWR / LIP Summary</h6>
                                  {{--  <div class="alert alert-info mb-3">
                                        <strong>Note:</strong> PWR and PSC source data are read-only here. Only Earnings, Expenses, Materials, and Skills can be updated.
                                    </div>--}}
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label" for="full_name">Full Name</label>
                                            <input id="full_name" type="text" class="form-control" value="{{ $lip->full_name }}" readonly>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" for="cnic">CNIC</label>
                                            <input id="cnic" type="text" class="form-control" value="{{ $lip->cnic }}" readonly>
                                        </div>
                                        <div class="col-md-6 mt-2">
                                            <label class="form-label" for="contact_no">Contact No</label>
                                            <input id="contact_no" type="text" class="form-control" value="{{ $lip->contact_no }}" readonly>
                                        </div>
                                        <div class="col-md-6 mt-2">
                                            <label class="form-label" for="lip_number">LIP Number</label>
                                            <input id="lip_number" type="text" class="form-control" value="{{ $lip->lip_number }}" readonly>
                                        </div>
                                        <div class="col-md-6 mt-2">
                                            <label class="form-label" for="district_name">District</label>
                                            <input type="text" id="district_name" class="form-control" value="{{ $lip->district->name ?? '' }}" readonly>
                                        </div>
                                        <div class="col-md-6 mt-2">
                                            <label class="form-label" for="tehsil_name">Tehsil</label>
                                            <input type="text" id="tehsil_name" class="form-control" value="{{ $lip->tehsil->name ?? '' }}" readonly>
                                        </div>
                                        <div class="col-md-6 mt-2">
                                            <label class="form-label" for="uc_name">UC</label>
                                            <input type="text" id="uc_name" class="form-control" value="{{ $lip->uc->name ?? '' }}" readonly>
                                        </div>
                                        <div class="col-md-6 mt-2">
                                            <label class="form-label" for="village_name">Village</label>
                                            <input type="text" id="village_name" class="form-control" value="{{ $lip->village->name ?? '' }}" readonly>
                                        </div>
                                        <input type="hidden" id="pwr_data_id" name="pwr_data_id" value="{{ $lip->pwr_data_id }}" />
                                        <input type="hidden" id="psc_id" name="psc_id" value="{{ $lip->psc_id }}" />
                                        <input type="hidden" id="district_id" name="district_id" value="{{ $lip->district_id }}" />
                                        <input type="hidden" id="tehsil_id" name="tehsil_id" value="{{ $lip->tehsil_id }}" />
                                        <input type="hidden" id="uc_id" name="uc_id" value="{{ $lip->uc_id }}" />
                                        <input type="hidden" id="village_id" name="village_id" value="{{ $lip->village_id }}" />
                                    </div>




<div class="card mt-3">
                                        <div class="card-header">
                                            <h6 class="mb-0">Basic Information</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="row g-3">
                                                <div class="col-md-4">
                                                    <label class="form-label" for="age">Age</label>
                                                    <input id="age" name="age" class="form-control" type="number" min="1" max="120" value="{{ old('age', $lip->age) }}" required />
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label" for="gender">Gender</label>
                                                    <select id="gender" name="gender" class="form-select" required>
                                                        <option value="">Select Gender</option>
                                                        <option value="male" {{ old('gender', $lip->gender) == 'male' ? 'selected' : '' }}>Male</option>
                                                        <option value="female" {{ old('gender', $lip->gender) == 'female' ? 'selected' : '' }}>Female</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Business Exists</label>
                                                    <div class="d-flex gap-3 align-items-center">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="radio" name="business_exists" id="edit_business_exists_yes" value="1" {{ old('business_exists', (int) $lip->business_exists) == 1 ? 'checked' : '' }} required />
                                                            <label class="form-check-label" for="edit_business_exists_yes">Yes</label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="radio" name="business_exists" id="edit_business_exists_no" value="0" {{ old('business_exists', (int) $lip->business_exists) == 0 ? 'checked' : '' }} />
                                                            <label class="form-check-label" for="edit_business_exists_no">No</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="mt-3">
                                                <label class="form-label" for="business_name">Business Name</label>
                                                <select id="business_name" name="business_name" class="form-select" required>
                                                    <option value="">Select Business Name</option>
                                                    <optgroup label="Enterprise">
                                                        <option value="Grocery Shop" {{ old('business_name', $lip->business_name) == 'Grocery Shop' ? 'selected' : '' }}>Grocery Shop</option>
                                                        <option value="General Store" {{ old('business_name', $lip->business_name) == 'General Store' ? 'selected' : '' }}>General Store</option>
                                                        <option value="Vegetable Shop" {{ old('business_name', $lip->business_name) == 'Vegetable Shop' ? 'selected' : '' }}>Vegetable Shop</option>
                                                        <option value="Fruit Shop" {{ old('business_name', $lip->business_name) == 'Fruit Shop' ? 'selected' : '' }}>Fruit Shop</option>
                                                        <option value="Meat Shop" {{ old('business_name', $lip->business_name) == 'Meat Shop' ? 'selected' : '' }}>Meat Shop</option>
                                                        <option value="Poultry Meat Shop" {{ old('business_name', $lip->business_name) == 'Poultry Meat Shop' ? 'selected' : '' }}>Poultry Meat Shop</option>
                                                        <option value="Fish Shop" {{ old('business_name', $lip->business_name) == 'Fish Shop' ? 'selected' : '' }}>Fish Shop</option>
                                                        <option value="Bakery" {{ old('business_name', $lip->business_name) == 'Bakery' ? 'selected' : '' }}>Bakery</option>
                                                        <option value="Tea Stall" {{ old('business_name', $lip->business_name) == 'Tea Stall' ? 'selected' : '' }}>Tea Stall</option>
                                                        <option value="Juice Shop" {{ old('business_name', $lip->business_name) == 'Juice Shop' ? 'selected' : '' }}>Juice Shop</option>
                                                        <option value="Small Restaurant" {{ old('business_name', $lip->business_name) == 'Small Restaurant' ? 'selected' : '' }}>Small Restaurant</option>
                                                        <option value="Tailoring Shop" {{ old('business_name', $lip->business_name) == 'Tailoring Shop' ? 'selected' : '' }}>Tailoring Shop</option>
                                                        <option value="Embroidery Unit" {{ old('business_name', $lip->business_name) == 'Embroidery Unit' ? 'selected' : '' }}>Embroidery Unit</option>
                                                        <option value="Handicrafts" {{ old('business_name', $lip->business_name) == 'Handicrafts' ? 'selected' : '' }}>Handicrafts</option>
                                                        <option value="Carpet Weaving" {{ old('business_name', $lip->business_name) == 'Carpet Weaving' ? 'selected' : '' }}>Carpet Weaving</option>
                                                        <option value="Garments Stitching" {{ old('business_name', $lip->business_name) == 'Garments Stitching' ? 'selected' : '' }}>Garments Stitching</option>
                                                        <option value="Shoe Shop/Repair" {{ old('business_name', $lip->business_name) == 'Shoe Shop/Repair' ? 'selected' : '' }}>Shoe Shop/Repair</option>
                                                        <option value="Mobile Repair Shop" {{ old('business_name', $lip->business_name) == 'Mobile Repair Shop' ? 'selected' : '' }}>Mobile Repair Shop</option>
                                                        <option value="Stationery Shop" {{ old('business_name', $lip->business_name) == 'Stationery Shop' ? 'selected' : '' }}>Stationery Shop</option>
                                                        <option value="Small Hardware Shop" {{ old('business_name', $lip->business_name) == 'Small Hardware Shop' ? 'selected' : '' }}>Small Hardware Shop</option>
                                                        <option value="Cosmetic Shop" {{ old('business_name', $lip->business_name) == 'Cosmetic Shop' ? 'selected' : '' }}>Cosmetic Shop</option>
                                                        <option value="Jewelry Shop" {{ old('business_name', $lip->business_name) == 'Jewelry Shop' ? 'selected' : '' }}>Jewelry Shop</option>
                                                        <option value="Home-Based Food Processing" {{ old('business_name', $lip->business_name) == 'Home-Based Food Processing' ? 'selected' : '' }}>Home-Based Food Processing</option>
                                                        <option value="Atta Chakki (Small Flour Mill)" {{ old('business_name', $lip->business_name) == 'Atta Chakki (Small Flour Mill)' ? 'selected' : '' }}>Atta Chakki (Small Flour Mill)</option>
                                                        <option value="Date Processing Unit" {{ old('business_name', $lip->business_name) == 'Date Processing Unit' ? 'selected' : '' }}>Date Processing Unit</option>
                                                    </optgroup>
                                                    <optgroup label="Livestock">
                                                        <option value="Goat Rearing" {{ old('business_name', $lip->business_name) == 'Goat Rearing' ? 'selected' : '' }}>Goat Rearing</option>
                                                        <option value="Sheep Rearing" {{ old('business_name', $lip->business_name) == 'Sheep Rearing' ? 'selected' : '' }}>Sheep Rearing</option>
                                                        <option value="Cattle Rearing (Small Scale)" {{ old('business_name', $lip->business_name) == 'Cattle Rearing (Small Scale)' ? 'selected' : '' }}>Cattle Rearing (Small Scale)</option>
                                                        <option value="Dairy Farming (1–5 animals)" {{ old('business_name', $lip->business_name) == 'Dairy Farming (1–5 animals)' ? 'selected' : '' }}>Dairy Farming (1–5 animals)</option>
                                                        <option value="Poultry Farming (Backyard)" {{ old('business_name', $lip->business_name) == 'Poultry Farming (Backyard)' ? 'selected' : '' }}>Poultry Farming (Backyard)</option>
                                                        <option value="Broiler Rearing" {{ old('business_name', $lip->business_name) == 'Broiler Rearing' ? 'selected' : '' }}>Broiler Rearing</option>
                                                        <option value="Layer Farming (Small Scale)" {{ old('business_name', $lip->business_name) == 'Layer Farming (Small Scale)' ? 'selected' : '' }}>Layer Farming (Small Scale)</option>
                                                        <option value="Livestock Fattening" {{ old('business_name', $lip->business_name) == 'Livestock Fattening' ? 'selected' : '' }}>Livestock Fattening</option>
                                                        <option value="Milk Production (Household)" {{ old('business_name', $lip->business_name) == 'Milk Production (Household)' ? 'selected' : '' }}>Milk Production (Household)</option>
                                                        <option value="Livestock Trading (Small Scale)" {{ old('business_name', $lip->business_name) == 'Livestock Trading (Small Scale)' ? 'selected' : '' }}>Livestock Trading (Small Scale)</option>
                                                        <option value="Beekeeping" {{ old('business_name', $lip->business_name) == 'Beekeeping' ? 'selected' : '' }}>Beekeeping</option>
                                                        <option value="Fodder Production (Small Plot)" {{ old('business_name', $lip->business_name) == 'Fodder Production (Small Plot)' ? 'selected' : '' }}>Fodder Production (Small Plot)</option>
                                                        <option value="Animal Feed Mixing (Small Unit)" {{ old('business_name', $lip->business_name) == 'Animal Feed Mixing (Small Unit)' ? 'selected' : '' }}>Animal Feed Mixing (Small Unit)</option>
                                                    </optgroup>
                                                    <optgroup label="Agriculture">
                                                        <option value="Wheat Farming (Small Land)" {{ old('business_name', $lip->business_name) == 'Wheat Farming (Small Land)' ? 'selected' : '' }}>Wheat Farming (Small Land)</option>
                                                        <option value="Vegetable Farming" {{ old('business_name', $lip->business_name) == 'Vegetable Farming' ? 'selected' : '' }}>Vegetable Farming</option>
                                                        <option value="Fruit Farming" {{ old('business_name', $lip->business_name) == 'Fruit Farming' ? 'selected' : '' }}>Fruit Farming</option>
                                                        <option value="Date Palm Farming" {{ old('business_name', $lip->business_name) == 'Date Palm Farming' ? 'selected' : '' }}>Date Palm Farming</option>
                                                        <option value="Kitchen Gardening" {{ old('business_name', $lip->business_name) == 'Kitchen Gardening' ? 'selected' : '' }}>Kitchen Gardening</option>
                                                        <option value="Nursery Raising" {{ old('business_name', $lip->business_name) == 'Nursery Raising' ? 'selected' : '' }}>Nursery Raising</option>
                                                        <option value="Orchard Maintenance (Small Scale)" {{ old('business_name', $lip->business_name) == 'Orchard Maintenance (Small Scale)' ? 'selected' : '' }}>Orchard Maintenance (Small Scale)</option>
                                                        <option value="Seed Production" {{ old('business_name', $lip->business_name) == 'Seed Production' ? 'selected' : '' }}>Seed Production</option>
                                                        <option value="Greenhouse/Tunnel Farming (Small Unit)" {{ old('business_name', $lip->business_name) == 'Greenhouse/Tunnel Farming (Small Unit)' ? 'selected' : '' }}>Greenhouse/Tunnel Farming (Small Unit)</option>
                                                        <option value="Fodder Crops" {{ old('business_name', $lip->business_name) == 'Fodder Crops' ? 'selected' : '' }}>Fodder Crops</option>
                                                        <option value="Organic Farming" {{ old('business_name', $lip->business_name) == 'Organic Farming' ? 'selected' : '' }}>Organic Farming</option>
                                                        <option value="Rain-fed Farming" {{ old('business_name', $lip->business_name) == 'Rain-fed Farming' ? 'selected' : '' }}>Rain-fed Farming</option>
                                                    </optgroup>
                                                    <optgroup label="Services">
                                                        <option value="Mobile Repairing" {{ old('business_name', $lip->business_name) == 'Mobile Repairing' ? 'selected' : '' }}>Mobile Repairing</option>
                                                        <option value="Electrical Work" {{ old('business_name', $lip->business_name) == 'Electrical Work' ? 'selected' : '' }}>Electrical Work</option>
                                                        <option value="Plumbing" {{ old('business_name', $lip->business_name) == 'Plumbing' ? 'selected' : '' }}>Plumbing</option>
                                                        <option value="Carpentry" {{ old('business_name', $lip->business_name) == 'Carpentry' ? 'selected' : '' }}>Carpentry</option>
                                                        <option value="Welding" {{ old('business_name', $lip->business_name) == 'Welding' ? 'selected' : '' }}>Welding</option>
                                                        <option value="Masonry" {{ old('business_name', $lip->business_name) == 'Masonry' ? 'selected' : '' }}>Masonry</option>
                                                        <option value="Painting" {{ old('business_name', $lip->business_name) == 'Painting' ? 'selected' : '' }}>Painting</option>
                                                        <option value="Auto Mechanic (Small Workshop)" {{ old('business_name', $lip->business_name) == 'Auto Mechanic (Small Workshop)' ? 'selected' : '' }}>Auto Mechanic (Small Workshop)</option>
                                                        <option value="Motorcycle Repair" {{ old('business_name', $lip->business_name) == 'Motorcycle Repair' ? 'selected' : '' }}>Motorcycle Repair</option>
                                                        <option value="Tyre Repair" {{ old('business_name', $lip->business_name) == 'Tyre Repair' ? 'selected' : '' }}>Tyre Repair</option>
                                                        <option value="Generator Repair" {{ old('business_name', $lip->business_name) == 'Generator Repair' ? 'selected' : '' }}>Generator Repair</option>
                                                        <option value="Solar Installation (Small Scale)" {{ old('business_name', $lip->business_name) == 'Solar Installation (Small Scale)' ? 'selected' : '' }}>Solar Installation (Small Scale)</option>
                                                        <option value="Computer Services" {{ old('business_name', $lip->business_name) == 'Computer Services' ? 'selected' : '' }}>Computer Services</option>
                                                        <option value="Printing/Photocopy Shop" {{ old('business_name', $lip->business_name) == 'Printing/Photocopy Shop' ? 'selected' : '' }}>Printing/Photocopy Shop</option>
                                                        <option value="Driving Services" {{ old('business_name', $lip->business_name) == 'Driving Services' ? 'selected' : '' }}>Driving Services</option>
                                                        <option value="Transport (Small Vehicle)" {{ old('business_name', $lip->business_name) == 'Transport (Small Vehicle)' ? 'selected' : '' }}>Transport (Small Vehicle)</option>
                                                        <option value="Barber Shop" {{ old('business_name', $lip->business_name) == 'Barber Shop' ? 'selected' : '' }}>Barber Shop</option>
                                                        <option value="Beauty Salon" {{ old('business_name', $lip->business_name) == 'Beauty Salon' ? 'selected' : '' }}>Beauty Salon</option>
                                                        <option value="Tuition/Teaching" {{ old('business_name', $lip->business_name) == 'Tuition/Teaching' ? 'selected' : '' }}>Tuition/Teaching</option>
                                                        <option value="Freelancing" {{ old('business_name', $lip->business_name) == 'Freelancing' ? 'selected' : '' }}>Freelancing</option>
                                                        <option value="Graphic Designing" {{ old('business_name', $lip->business_name) == 'Graphic Designing' ? 'selected' : '' }}>Graphic Designing</option>
                                                        <option value="Event Support Services" {{ old('business_name', $lip->business_name) == 'Event Support Services' ? 'selected' : '' }}>Event Support Services</option>
                                                        <option value="Basic Health/Paravet Services" {{ old('business_name', $lip->business_name) == 'Basic Health/Paravet Services' ? 'selected' : '' }}>Basic Health/Paravet Services</option>
                                                    </optgroup>
                                                </select>
                                            </div>
                                            <div class="row g-3 mt-3 business-detail-group d-none">
                                                <div class="col-md-6">
                                                    <label class="form-label" for="business_start_date">Business Start Date</label>
                                                    <input id="business_start_date" name="business_start_date" class="form-control" type="date" value="{{ old('business_start_date', $lip->business_start_date?->format('Y-m-d')) }}" />
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label" for="current_investment">Current Investment</label>
                                                    <input id="current_investment" name="current_investment" class="form-control" type="number" step="0.01" value="{{ old('current_investment', $lip->current_investment) }}" />
                                                </div>
                                            </div>
                                        </div>
                                    </div>





                                </div>

                                <div class="col-md-6">
                                    <h6>Earnings, Expenses, Materials & Skills</h6>
                                    <div class="card mb-3">
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0">Earnings</h6>
                                            <button id="add-earning-row" type="button" class="btn btn-sm btn-secondary">Add Earning</button>
                                        </div>
                                        <div class="card-body">
                                            <div id="earning-rows">
                                                @foreach($lip->earnings as $i => $earning)
                                                    <div class="dynamic-row row g-3 align-items-end mb-3" data-type="earning">
                                                        <div class="col-md-3">
                                                            <label class="form-label">Person Name</label>
                                                            <input type="text" class="form-control" name="earnings[{{ $i }}][person_name]" data-name-template="earnings[INDEX][person_name]" value="{{ $earning->person_name }}" />
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label">Source</label>
                                                            <input type="text" class="form-control" name="earnings[{{ $i }}][source]" data-name-template="earnings[INDEX][source]" value="{{ $earning->source }}" />
                                                        </div>
                                                        <div class="col-md-2">
                                                            <label class="form-label">Monthly Amount</label>
                                                            <input type="number" step="0.01" class="form-control" name="earnings[{{ $i }}][monthly_amount]" data-name-template="earnings[INDEX][monthly_amount]" data-calc="earning-monthly" value="{{ $earning->monthly_amount }}" />
                                                        </div>
                                                        <div class="col-md-2">
                                                            <label class="form-label">Yearly Amount</label>
                                                            <input type="number" step="0.01" class="form-control" name="earnings[{{ $i }}][yearly_amount]" data-name-template="earnings[INDEX][yearly_amount]" readonly value="{{ $earning->yearly_amount }}" />
                                                        </div>
                                                        <div class="col-md-2">
                                                            <button type="button" class="btn btn-outline-danger remove-dynamic-row w-100">Remove</button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card mb-3">
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0">Household Expenses</h6>
                                            <button id="add-expense-row" type="button" class="btn btn-sm btn-secondary">Add Expense</button>
                                        </div>
                                        <div class="card-body">
                                            <div id="expense-rows">
                                                @foreach($lip->expenses as $i => $expense)
                                                    <div class="dynamic-row row g-3 align-items-end mb-3" data-type="expense">
                                                        <div class="col-md-5">
                                                            <label class="form-label">Description</label>
                                                            <input type="text" class="form-control" name="expenses[{{ $i }}][description]" data-name-template="expenses[INDEX][description]" value="{{ $expense->description }}" />
                                                        </div>
                                                        <div class="col-md-2">
                                                            <label class="form-label">Monthly Avg</label>
                                                            <input type="number" step="0.01" class="form-control" name="expenses[{{ $i }}][monthly_avg]" data-name-template="expenses[INDEX][monthly_avg]" data-calc="expense-monthly" value="{{ $expense->monthly_avg }}" />
                                                        </div>
                                                        <div class="col-md-2">
                                                            <label class="form-label">Yearly Avg</label>
                                                            <input type="number" step="0.01" class="form-control" name="expenses[{{ $i }}][yearly_avg]" data-name-template="expenses[INDEX][yearly_avg]" readonly value="{{ $expense->yearly_avg }}" />
                                                        </div>
                                                        <div class="col-md-3">
                                                            <button type="button" class="btn btn-outline-danger remove-dynamic-row w-100">Remove</button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card mb-3">
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0">Materials</h6>
                                            <button id="add-material-row" type="button" class="btn btn-sm btn-secondary">Add Material</button>
                                        </div>
                                        <div class="card-body">
                                            <div id="material-rows">
                                                @foreach($lip->materials as $i => $material)
                                                    <div class="dynamic-row row g-3 align-items-end mb-3" data-type="material">
                                                        <div class="col-md-2">
                                                            <label class="form-label">Item No</label>
                                                            <input type="text" class="form-control" name="materials[{{ $i }}][item_no]" data-name-template="materials[INDEX][item_no]" value="{{ $material->item_no }}" />
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label">Name / Detail</label>
                                                            <input type="text" class="form-control" name="materials[{{ $i }}][name_detail]" data-name-template="materials[INDEX][name_detail]" value="{{ $material->name_detail }}" />
                                                        </div>
                                                        <div class="col-md-2">
                                                            <label class="form-label">Quantity</label>
                                                            <input type="number" step="0.01" class="form-control" name="materials[{{ $i }}][quantity]" data-name-template="materials[INDEX][quantity]" data-calc="material-quantity" value="{{ $material->quantity }}" />
                                                        </div>
                                                        <div class="col-md-2">
                                                            <label class="form-label">Unit Price</label>
                                                            <input type="number" step="0.01" class="form-control" name="materials[{{ $i }}][unit_price]" data-name-template="materials[INDEX][unit_price]" data-calc="material-unit" value="{{ $material->unit_price }}" />
                                                        </div>
                                                        <div class="col-md-2">
                                                            <label class="form-label">Total Cost</label>
                                                            <input type="number" step="0.01" class="form-control" name="materials[{{ $i }}][total_cost]" data-name-template="materials[INDEX][total_cost]" readonly value="{{ $material->total_cost }}" />
                                                        </div>
                                                        <div class="col-md-1">
                                                            <button type="button" class="btn btn-outline-danger remove-dynamic-row w-100">Remove</button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card mb-3">
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0">Skills / Training</h6>
                                            <button id="add-skill-row" type="button" class="btn btn-sm btn-secondary">Add Skill</button>
                                        </div>
                                        <div class="card-body">
                                            <div id="skill-rows">
                                                @foreach($lip->skills as $i => $skill)
                                                    <div class="dynamic-row row g-3 align-items-end mb-3" data-type="skill">
                                                        <div class="col-md-4">
                                                            <label class="form-label">Name</label>
                                                            <input type="text" class="form-control" name="skills[{{ $i }}][name]" data-name-template="skills[INDEX][name]" value="{{ $skill->name }}" />
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label">Relation</label>
                                                            <input type="text" class="form-control" name="skills[{{ $i }}][relation]" data-name-template="skills[INDEX][relation]" value="{{ $skill->relation }}" />
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label">Skill Name</label>
                                                            <input type="text" class="form-control" name="skills[{{ $i }}][skill_name]" data-name-template="skills[INDEX][skill_name]" value="{{ $skill->skill_name }}" />
                                                        </div>
                                                        <div class="col-md-1">
                                                            <button type="button" class="btn btn-outline-danger remove-dynamic-row w-100">Remove</button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card mb-3">
                                        <div class="card-header">
                                            <h6 class="mb-0">Monthly Financial Summary</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label" for="current_income_total">Current Income Total</label>
                                                    <input id="current_income_total" class="form-control" type="number" step="0.01" readonly value="{{ $lip->current_income_total }}" />
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label" for="total_expenses">Total Expenses</label>
                                                    <input id="total_expenses" class="form-control" type="number" step="0.01" readonly value="{{ $lip->total_expenses }}" />
                                                </div>
                                            </div>
                                            <div class="row g-3 mt-3">
                                                <div class="col-md-6">
                                                    <label class="form-label" for="total_income">Total Income</label>
                                                    <input id="total_income" class="form-control" type="number" step="0.01" readonly value="{{ $lip->total_income }}" />
                                                </div>
                                            </div>
                                        </div>
                                    </div>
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
    @endif

<!-- Correct Modal -->
<div class="modal fade" id="correctModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="correctForm" action="{{ route('lip.submit', $lip->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Submit Corrections</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0">Submit your corrections and forward to Head Office?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Submit Corrections</button>
                </div>
            </form>
        </div>
    </div>
</div>
