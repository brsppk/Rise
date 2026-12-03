@extends('layouts/layoutMaster')

@section('title', isset($igg) ? 'Edit IGG Entry' : 'Create IGG Entry')

@section('vendor-style')
@vite([
  'resources/assets/vendor/libs/flatpickr/flatpickr.scss'
])
@endsection

@section('vendor-script')
@vite([
  'resources/assets/vendor/libs/flatpickr/flatpickr.js'
])
@endsection

@section('page-script')
<script>
    

document.addEventListener('DOMContentLoaded', function() {
    const districtSelect = document.getElementById('district_id');
    const tehsilSelect = document.getElementById('tehsil_id');
    const ucSelect = document.getElementById('uc_id');
    const villageSelect = document.getElementById('village_id');

    // Auto-format CNIC as 00000-0000000-0
    const cnicInput = document.getElementById('cnic');
    if (cnicInput) {
        cnicInput.addEventListener('input', function() {
            let digitsOnly = this.value.replace(/\D/g, '').slice(0, 13);
            let formatted = digitsOnly;
            if (digitsOnly.length > 5) {
                formatted = digitsOnly.slice(0, 5) + '-' + digitsOnly.slice(5);
            }
            if (digitsOnly.length > 12) {
                formatted = digitsOnly.slice(0, 5) + '-' + digitsOnly.slice(5, 12) + '-' + digitsOnly.slice(12);
            }
            this.value = formatted;
        });
    }

    // Location fields are replaced with readonly text + hidden inputs when locked to a PSC
    // record, so the <select> elements won't exist in the DOM — skip cascading logic entirely.
    if (districtSelect) {
        @if(isset($igg))
            const currentTehsilId = '{{ old('tehsil_id', $igg->tehsil_id ?? '') }}';
            const currentUcId = '{{ old('uc_id', $igg->uc_id ?? '') }}';
            const currentVillageId = '{{ old('village_id', $igg->village_id ?? '') }}';

            if (districtSelect.value) {
                loadTehsils(districtSelect.value, currentTehsilId).then(() => {
                    if (currentTehsilId) {
                        loadUcs(currentTehsilId, currentUcId).then(() => {
                            if (currentUcId) {
                                loadVillages(currentUcId, currentVillageId);
                            }
                        });
                    }
                });
            }
        @endif

        districtSelect.addEventListener('change', function() {
            tehsilSelect.innerHTML = '<option value="">Select Tehsil</option>';
            ucSelect.innerHTML = '<option value="">Select UC</option>';
            villageSelect.innerHTML = '<option value="">Select Village</option>';
            if (this.value) {
                loadTehsils(this.value);
            }
        });

        tehsilSelect.addEventListener('change', function() {
            ucSelect.innerHTML = '<option value="">Select UC</option>';
            villageSelect.innerHTML = '<option value="">Select Village</option>';
            if (this.value) {
                loadUcs(this.value);
            }
        });

        ucSelect.addEventListener('change', function() {
            villageSelect.innerHTML = '<option value="">Select Village</option>';
            if (this.value) {
                loadVillages(this.value);
            }
        });
    }

    // Date pickers
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        flatpickr(input, {
            dateFormat: 'Y-m-d',
            mode: 'single',
            disableMobile: true
        });
    });

    const providerSelect = document.getElementById('payment_provider_id');
    const accountInput = document.getElementById('account_no');
    function applyProviderRules() {
        if (!providerSelect || !accountInput) return;
        const o = providerSelect.options[providerSelect.selectedIndex];
        const min = o && o.dataset.min ? parseInt(o.dataset.min) : 0;
        const max = o && o.dataset.max ? parseInt(o.dataset.max) : 30;
        accountInput.maxLength = max;
        accountInput.minLength = min;
        accountInput.pattern = min ? '\\d{' + min + ',' + max + '}' : '';
        accountInput.title = min ? 'Digits only, ' + min + ' to ' + max + ' digits' : '';
    }
    if (providerSelect) {
        providerSelect.addEventListener('change', applyProviderRules);
        applyProviderRules();
    }
});

function selectMatchingOption(select, currentValue) {
    if (!currentValue) {
        return;
    }
    const targetValue = String(currentValue).trim();
    Array.from(select.options).forEach(option => {
        if (String(option.value).trim() === targetValue) {
            option.selected = true;
        }
    });
}

function loadTehsils(districtId, currentValue = null) {
    return fetch(`/get-igg-tehsils/${districtId}`)
        .then(response => response.json())
        .then(data => {
            const select = document.getElementById('tehsil_id');
            data.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.name;
                select.appendChild(option);
            });
            if (currentValue) selectMatchingOption(select, currentValue);
        });
}

function loadUcs(tehsilId, currentValue = null) {
    return fetch(`/get-igg-ucs/${tehsilId}`)
        .then(response => response.json())
        .then(data => {
            const select = document.getElementById('uc_id');
            data.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.name;
                select.appendChild(option);
            });
            if (currentValue) selectMatchingOption(select, currentValue);
        });
}

function loadVillages(ucId, currentValue = null) {
    return fetch(`/get-igg-villages/${ucId}`)
        .then(response => response.json())
        .then(data => {
            const select = document.getElementById('village_id');
            data.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.name;
                select.appendChild(option);
            });
            if (currentValue) selectMatchingOption(select, currentValue);
        });
}



</script>
@endsection

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">{{ isset($igg) ? 'Edit IGG Entry' : 'Create IGG Entry' }}</h4>
                <p class="text-muted mb-0">{{ isset($igg) ? 'Update IGG records and images' : 'Enter new IGG records and upload images' }}</p>
            </div>
            <a href="{{ route('igg-index') }}" class="btn btn-outline-secondary">Back to IGG List</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div id="igg-form-alerts">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>There were validation problems:</strong>
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if(isset($igg) && !$igg->canBeEdited())
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="ri-alert-line me-2"></i>
                        <strong>Warning:</strong> This IGG cannot be edited. PSC/LIP or Member must be completed first.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
            </div>

            <!-- @if($lockPscFields)
    <div class="alert alert-info">
        <i class="ri-information-line me-2"></i>
        This IGG is linked to an approved PSC record. Fields sourced from PSC are locked and can only change if the source PSC record is updated.
    </div>
@endif -->
@if(in_array($igg->status, ['forwarded']) && !empty($igg->missingAccountTradeFields()))
    <div class="alert alert-warning">
        <i class="ri-alert-line me-2"></i>
        Still needed before this can move to Procurement &amp; Distribution: {{ implode(', ', $igg->missingAccountTradeFields()) }}
    </div>
@endif
@if(in_array($igg->status, ['under_review']) && !empty($igg->missingProcurementFields()))
    <div class="alert alert-warning">
        <i class="ri-alert-line me-2"></i>
        Still needed before this can move to IGG Forwarded: {{ implode(', ', $igg->missingProcurementFields()) }}
    </div>
@endif

            <form id="iggForm" method="POST" action="{{ isset($igg) ? route('igg.update', $igg->id) : route('igg.store') }}" enctype="multipart/form-data">
                @csrf
                @if(isset($igg))
                    @method('PUT')
                @endif

             <div class="row">
    <div class="col-xl-12">
        <!-- Beneficiary Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">A. Beneficiary Information</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">

<div class="col-md-4">
    <label class="form-label" for="beneficiary_name">Beneficiary Name <span class="text-danger">*</span></label>
    <input id="beneficiary_name" name="beneficiary_name" class="form-control" type="text"
           value="{{ old('beneficiary_name', $igg->beneficiary_name ?? '') }}"
           {{ $lockPscFields ? 'readonly' : '' }} required />
</div>
<div class="col-md-4">
    <label class="form-label" for="cnic">CNIC <span class="text-danger">*</span></label>
    <input id="cnic" name="cnic" class="form-control" maxlength="15" type="text"
           value="{{ old('cnic', $igg->cnic ?? '') }}" placeholder="xxxxx-xxxxxxx-x"
           {{ $lockPscFields ? 'readonly' : '' }} required />
</div>
<div class="col-md-4">
    <label class="form-label" for="contact_no">Contact No @if(in_array($igg->status, ['under_review','igg_under_review']) && !$igg->isPscFieldLocked('contact_no'))<span class="text-danger">*</span>@endif</label>
    <input id="contact_no" name="contact_no" class="form-control" type="text"
           value="{{ old('contact_no', $igg->contact_no ?? '') }}"
           {{ $igg->isPscFieldLocked('contact_no') ? 'readonly' : '' }}
           {{ (!$igg->isPscFieldLocked('contact_no') && in_array($igg->status, ['under_review','igg_under_review'])) ? 'required' : '' }} />
</div>
<div class="col-md-4 mt-3">
    <label class="form-label" for="parentage">Parentage (S/O, D/O, W/O) <span class="text-danger">*</span></label>
    <input id="parentage" name="parentage" class="form-control" type="text" value="{{ old('parentage', $igg->parentage ?? '') }}" required />
</div>
<div class="col-md-4 mt-3">
    <label class="form-label" for="gender">Gender <span class="text-danger">*</span></label>
    <select id="gender" name="gender" class="form-select" {{ $igg->isPscFieldLocked('gender') ? 'disabled' : 'required' }}>
        <option value="">Select Gender</option>
        <option value="Male" {{ old('gender', $igg->gender ?? '') == 'Male' ? 'selected' : '' }}>Male</option>
        <option value="Female" {{ old('gender', $igg->gender ?? '') == 'Female' ? 'selected' : '' }}>Female</option>
    </select>
    @if($igg->isPscFieldLocked('gender'))
        <input type="hidden" name="gender" value="{{ $igg->gender }}">
    @endif
</div>
<div class="col-md-4 mt-3">
    <label class="form-label" for="pwd_status">PWD Status <span class="text-danger">*</span></label>
    <select id="pwd_status" name="pwd_status" class="form-select" {{ $igg->isPscFieldLocked('pwd_status') ? 'disabled' : 'required' }}>
        <option value="">Select Status</option>
        <option value="Yes" {{ old('pwd_status', $igg->pwd_status ?? '') == 'Yes' ? 'selected' : '' }}>Yes</option>
        <option value="No" {{ old('pwd_status', $igg->pwd_status ?? '') == 'No' ? 'selected' : '' }}>No</option>
    </select>
    @if($igg->isPscFieldLocked('pwd_status'))
        <input type="hidden" name="pwd_status" value="{{ $igg->pwd_status }}">
    @endif
</div>
</div>

                </div>
            </div>
        </div>





                        <!-- Location Information -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">B. Location Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    

<div class="col-md-3">
    <label class="form-label" for="district_id">District <span class="text-danger">*</span></label>
    @if($lockPscFields)
        <input type="text" class="form-control" value="{{ $igg->district->name ?? 'N/A' }}" readonly>
        <input type="hidden" name="district_id" value="{{ $igg->district_id }}">
    @else
        <select id="district_id" name="district_id" class="form-select" required>
            <option value="">Select District</option>
            @foreach($districts as $district)
                <option value="{{ $district->id }}" {{ old('district_id', $igg->district_id ?? '') == $district->id ? 'selected' : '' }}>{{ $district->name }}</option>
            @endforeach
        </select>
    @endif
</div>
<div class="col-md-3">
    <label class="form-label" for="tehsil_id">Tehsil <span class="text-danger">*</span></label>
    @if($lockPscFields)
        <input type="text" class="form-control" value="{{ $igg->tehsil->name ?? 'N/A' }}" readonly>
        <input type="hidden" name="tehsil_id" value="{{ $igg->tehsil_id }}">
    @else
        <select id="tehsil_id" name="tehsil_id" class="form-select" required>
            <option value="">Select Tehsil</option>
        </select>
    @endif
</div>
<div class="col-md-3">
    <label class="form-label" for="uc_id">UC <span class="text-danger">*</span></label>
    @if($lockPscFields)
        <input type="text" class="form-control" value="{{ $igg->uc->name ?? 'N/A' }}" readonly>
        <input type="hidden" name="uc_id" value="{{ $igg->uc_id }}">
    @else
        <select id="uc_id" name="uc_id" class="form-select" required>
            <option value="">Select UC</option>
        </select>
    @endif
</div>
<div class="col-md-3">
    <label class="form-label" for="village_id">Village <span class="text-danger">*</span></label>
    @if($lockPscFields)
        <input type="text" class="form-control" value="{{ $igg->village->name ?? 'N/A' }}" readonly>
        <input type="hidden" name="village_id" value="{{ $igg->village_id }}">
    @else
        <select id="village_id" name="village_id" class="form-select" required>
            <option value="">Select Village</option>
        </select>
    @endif
</div>





                            </div>
                        </div>

                        <!-- IGG Details -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">C. IGG & Business Details</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label" for="poverty_category">Poverty Category <span class="text-danger">*</span></label>
                                        <select id="poverty_category" name="poverty_category" class="form-select" required>
                                            <option value="">Select Category</option>
                                            <option value="Ultra Poor" {{ old('poverty_category', $igg->poverty_category ?? '') == 'Ultra Poor' ? 'selected' : '' }}>Ultra Poor</option>
                                            <option value="Vulnerable Poor" {{ old('poverty_category', $igg->poverty_category ?? '') == 'Vulnerable Poor' ? 'selected' : '' }}>Vulnerable Poor</option>
                                            <option value="Transitory Poor" {{ old('poverty_category', $igg->poverty_category ?? '') == 'Transitory Poor' ? 'selected' : '' }}>Transitory Poor</option>
                                            <option value="Non Poor" {{ old('poverty_category', $igg->poverty_category ?? '') == 'Non Poor' ? 'selected' : '' }}>Non Poor</option>
                                        </select>
                                    </div>
                                  

<div class="col-md-4">
    <label class="form-label" for="preferred_trade_enterprise">Preferred Trade/Enterprise <span class="text-danger">*</span></label>
    <select id="preferred_trade_enterprise" name="preferred_trade_enterprise" class="form-select" required>
        <option value="">Select Trade/Enterprise</option>

        <optgroup label="Enterprise">
            <option value="Grocery Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Grocery Shop' ? 'selected' : '' }}>Grocery Shop</option>
            <option value="General Store" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'General Store' ? 'selected' : '' }}>General Store</option>
            <option value="Vegetable Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Vegetable Shop' ? 'selected' : '' }}>Vegetable Shop</option>
            <option value="Fruit Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Fruit Shop' ? 'selected' : '' }}>Fruit Shop</option>
            <option value="Meat Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Meat Shop' ? 'selected' : '' }}>Meat Shop</option>
            <option value="Poultry Meat Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Poultry Meat Shop' ? 'selected' : '' }}>Poultry Meat Shop</option>
            <option value="Fisheries" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Fisheries' ? 'selected' : '' }}>Fisheries</option>
	    <option value="Fish Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Fish Shop' ? 'selected' : '' }}>Fish Shop</option>
            <option value="Bakery" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Bakery' ? 'selected' : '' }}>Bakery</option>
            <option value="Tea Stall" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Tea Stall' ? 'selected' : '' }}>Tea Stall</option>
            <option value="Juice Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Juice Shop' ? 'selected' : '' }}>Juice Shop</option>
            <option value="Small Restaurant" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Small Restaurant' ? 'selected' : '' }}>Small Restaurant</option>
            <option value="Tailoring Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Tailoring Shop' ? 'selected' : '' }}>Tailoring Shop</option>
            <option value="Embroidery Unit" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Embroidery Unit' ? 'selected' : '' }}>Embroidery Unit</option>
            <option value="Handicrafts" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Handicrafts' ? 'selected' : '' }}>Handicrafts</option>
            <option value="Carpet Weaving" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Carpet Weaving' ? 'selected' : '' }}>Carpet Weaving</option>
            <option value="Cement Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Cement Shop' ? 'selected' : '' }}>Cement Shop</option>
            <option value="Ladies Cloth Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Ladies Cloth Shop' ? 'selected' : '' }}>Ladies Cloth Shop</option>
            <option value="Ladies Threads Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Ladies Threads Shop' ? 'selected' : '' }}>Ladies Threads Shop</option>
            <option value="Ice Cream Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Ice Cream Shop' ? 'selected' : '' }}>Ice Cream Shop</option>
            <option value="Garments Stitching" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Garments Stitching' ? 'selected' : '' }}>Garments Stitching</option>
            <option value="Shoe Shop/Repair" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Shoe Shop/Repair' ? 'selected' : '' }}>Shoe Shop/Repair</option>
            <option value="Mobile Repair Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Mobile Repair Shop' ? 'selected' : '' }}>Mobile Repair Shop</option>
            <option value="Mobile Repair Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Mobile Repair Shop' ? 'selected' : '' }}>Mobile Repair Shop</option>
	    <option value="Popcorn Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Popcorn Shop' ? 'selected' : '' }}>Popcorn Shop</option>
            <option value="Small Hardware Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Small Hardware Shop' ? 'selected' : '' }}>Small Hardware Shop</option>
            <option value="Cosmetic Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Cosmetic Shop' ? 'selected' : '' }}>Cosmetic Shop</option>
            <option value="Jewelry Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Jewelry Shop' ? 'selected' : '' }}>Jewelry Shop</option>
            <option value="Home-Based Food Processing" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Home-Based Food Processing' ? 'selected' : '' }}>Home-Based Food Processing</option>
            <option value="Atta Chakki (Small Flour Mill)" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Atta Chakki (Small Flour Mill)' ? 'selected' : '' }}>Atta Chakki (Small Flour Mill)</option>
            <option value="Date Processing Unit" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Date Processing Unit' ? 'selected' : '' }}>Date Processing Unit</option>
        </optgroup>

        <optgroup label="Livestock">
            <option value="Goat Rearing" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Goat Rearing' ? 'selected' : '' }}>Goat Rearing</option>
            <option value="Sheep Rearing" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Sheep Rearing' ? 'selected' : '' }}>Sheep Rearing</option>
            <option value="Cattle Rearing (Small Scale)" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Cattle Rearing (Small Scale)' ? 'selected' : '' }}>Cattle Rearing (Small Scale)</option>
            <option value="Dairy Farming (1–5 animals)" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Dairy Farming (1–5 animals)' ? 'selected' : '' }}>Dairy Farming (1–5 animals)</option>
            <option value="Poultry Farming (Backyard)" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Poultry Farming (Backyard)' ? 'selected' : '' }}>Poultry Farming (Backyard)</option>
            <option value="Broiler Rearing" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Broiler Rearing' ? 'selected' : '' }}>Broiler Rearing</option>
            <option value="Layer Farming (Small Scale)" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Layer Farming (Small Scale)' ? 'selected' : '' }}>Layer Farming (Small Scale)</option>
            <option value="Livestock Fattening" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Livestock Fattening' ? 'selected' : '' }}>Livestock Fattening</option>
            <option value="Milk Production (Household)" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Milk Production (Household)' ? 'selected' : '' }}>Milk Production (Household)</option>
            <option value="Livestock Trading (Small Scale)" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Livestock Trading (Small Scale)' ? 'selected' : '' }}>Livestock Trading (Small Scale)</option>
            <option value="Beekeeping" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Beekeeping' ? 'selected' : '' }}>Beekeeping</option>
            <option value="Fodder Production (Small Plot)" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Fodder Production (Small Plot)' ? 'selected' : '' }}>Fodder Production (Small Plot)</option>
            <option value="Animal Feed Mixing (Small Unit)" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Animal Feed Mixing (Small Unit)' ? 'selected' : '' }}>Animal Feed Mixing (Small Unit)</option>
        </optgroup>

        <optgroup label="Agriculture">
            <option value="Wheat Farming (Small Land)" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Wheat Farming (Small Land)' ? 'selected' : '' }}>Wheat Farming (Small Land)</option>
            <option value="Vegetable Farming" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Vegetable Farming' ? 'selected' : '' }}>Vegetable Farming</option>
            <option value="Fruit Farming" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Fruit Farming' ? 'selected' : '' }}>Fruit Farming</option>
            <option value="Date Palm Farming" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Date Palm Farming' ? 'selected' : '' }}>Date Palm Farming</option>
            <option value="Kitchen Gardening" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Kitchen Gardening' ? 'selected' : '' }}>Kitchen Gardening</option>
            <option value="Nursery Raising" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Nursery Raising' ? 'selected' : '' }}>Nursery Raising</option>
            <option value="Orchard Maintenance (Small Scale)" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Orchard Maintenance (Small Scale)' ? 'selected' : '' }}>Orchard Maintenance (Small Scale)</option>
            <option value="Seed Production" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Seed Production' ? 'selected' : '' }}>Seed Production</option>
            <option value="Greenhouse/Tunnel Farming (Small Unit)" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Greenhouse/Tunnel Farming (Small Unit)' ? 'selected' : '' }}>Greenhouse/Tunnel Farming (Small Unit)</option>
            <option value="Fodder Crops" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Fodder Crops' ? 'selected' : '' }}>Fodder Crops</option>
            <option value="Organic Farming" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Organic Farming' ? 'selected' : '' }}>Organic Farming</option>
            <option value="Rain-fed Farming" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Rain-fed Farming' ? 'selected' : '' }}>Rain-fed Farming</option>
        </optgroup>

        <optgroup label="Services">
            <option value="Mobile Repairing" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Mobile Repairing' ? 'selected' : '' }}>Mobile Repairing</option>
            <option value="Electrical Work" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Electrical Work' ? 'selected' : '' }}>Electrical Work</option>
            <option value="Plumbing" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Plumbing' ? 'selected' : '' }}>Plumbing</option>
            <option value="Carpentry" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Carpentry' ? 'selected' : '' }}>Carpentry</option>
            <option value="Welding" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Welding' ? 'selected' : '' }}>Welding</option>
            <option value="Masonry" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Masonry' ? 'selected' : '' }}>Masonry</option>
            <option value="Painting" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Painting' ? 'selected' : '' }}>Painting</option>
            <option value="Auto Mechanic (Small Workshop)" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Auto Mechanic (Small Workshop)' ? 'selected' : '' }}>Auto Mechanic (Small Workshop)</option>
            <option value="Motorcycle Repair" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Motorcycle Repair' ? 'selected' : '' }}>Motorcycle Repair</option>
            <option value="Tyre Repair" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Tyre Repair' ? 'selected' : '' }}>Tyre Repair</option>
            <option value="Generator Repair" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Generator Repair' ? 'selected' : '' }}>Generator Repair</option>
            <option value="Solar Installation (Small Scale)" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Solar Installation (Small Scale)' ? 'selected' : '' }}>Solar Installation (Small Scale)</option>
            <option value="Computer Services" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Computer Services' ? 'selected' : '' }}>Computer Services</option>
            <option value="Printing/Photocopy Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Printing/Photocopy Shop' ? 'selected' : '' }}>Printing/Photocopy Shop</option>
            <option value="Driving Services" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Driving Services' ? 'selected' : '' }}>Driving Services</option>
            <option value="Transport (Small Vehicle)" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Transport (Small Vehicle)' ? 'selected' : '' }}>Transport (Small Vehicle)</option>
            <option value="Barber Shop" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Barber Shop' ? 'selected' : '' }}>Barber Shop</option>
            <option value="Beauty Salon" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Beauty Salon' ? 'selected' : '' }}>Beauty Salon</option>
            <option value="Tuition/Teaching" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Tuition/Teaching' ? 'selected' : '' }}>Tuition/Teaching</option>
            <option value="Freelancing" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Freelancing' ? 'selected' : '' }}>Freelancing</option>
            <option value="Graphic Designing" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Graphic Designing' ? 'selected' : '' }}>Graphic Designing</option>
            <option value="Event Support Services" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Event Support Services' ? 'selected' : '' }}>Event Support Services</option>
            <option value="Basic Health/Paravet Services" {{ old('preferred_trade_enterprise', $igg->preferred_trade_enterprise ?? '') == 'Basic Health/Paravet Services' ? 'selected' : '' }}>Basic Health/Paravet Services</option>
        </optgroup>

    </select>
</div>


                                    <div class="col-md-4">
                                        <label class="form-label" for="entry_date">Entry Date</label>
                                        <input id="entry_date" name="entry_date" class="form-control" type="date" value="{{ old('entry_date', isset($igg) && $igg->entry_date ? \Illuminate\Support\Carbon::parse($igg->entry_date)->format('Y-m-d') : '') }}" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Account Details -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">D. Account Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">

                                        @php $providerLocked = !empty($igg->nfr_id) || !empty($igg->procurement_nfr_id); @endphp
                                        <div class="col-md-3">
                                            <label class="form-label" for="payment_provider_id">Payment System <span class="text-danger">*</span></label>
                                            <select id="payment_provider_id" name="payment_provider_id" class="form-select" {{ $providerLocked ? 'disabled' : 'required' }}>
                                                <option value="">Select Payment System</option>
                                                @foreach($providers as $p)
                                                    <option value="{{ $p->id }}" data-min="{{ $p->account_min_length }}" data-max="{{ $p->account_max_length }}"
                                                        {{ old('payment_provider_id', $igg->payment_provider_id ?? '') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                                                @endforeach
                                            </select>
                                            @if($providerLocked)
                                                <input type="hidden" name="payment_provider_id" value="{{ $igg->payment_provider_id }}">
                                                <small class="text-muted">Locked: already included in an NFR.</small>
                                            @endif
                                        </div>


                                    <div class="col-md-3">
                                        <label class="form-label" for="account_no">Account Number <span class="text-danger">*</span></label>
                                        <input id="account_no" name="account_no" class="form-control" type="text" value="{{ old('account_no', $igg->account_no ?? '') }}" required />
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label" for="amount">Amount (PKR) <span class="text-danger">*</span></label>
                                        <input id="amount" name="amount" class="form-control" type="number" step="0.01" min="0" value="{{ old('amount', $igg->amount ?? '0') }}" required />
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label" for="account_opening_status">Account Status <span class="text-danger">*</span></label>
                                        <select id="account_opening_status" name="account_opening_status" class="form-select" required>
                                            <option value="">Select Status</option>
                                            <option value="opened" {{ old('account_opening_status', $igg->account_opening_status ?? '') == 'opened' ? 'selected' : '' }}>Account Opened</option>
                                            <option value="not_opened" {{ old('account_opening_status', $igg->account_opening_status ?? '') == 'not_opened' ? 'selected' : '' }}>Account Not Opened</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
    <label class="form-label" for="account_opening_date">Date Opened <span class="text-danger">*</span></label>
    <input id="account_opening_date" name="account_opening_date" class="form-control" type="date"
           value="{{ old('account_opening_date', isset($igg) && $igg->account_opening_date ? \Illuminate\Support\Carbon::parse($igg->account_opening_date)->format('Y-m-d') : '') }}" required />
</div>
                                </div>
                            </div>
                        </div>


<!-- Vendor Information -->
@php
    $vendors = [
        'Everlast Enterprises',
        'Haji M.Asif',
        'Nosherwani Goat and poultry Farm',
        'M.Yasir',
        'Rafeeq Cow and Goat Supplier',
        'Waseem',
        'Lal khan & Company',
        'Al-khair traders',
        'Hukaz Construction & supplier',
        'Manan Hardwere Shop',
        'Raskoh Agri-Livestock Farm',
        'SM Collection',
        'New Ilyas wholesaler and suger',
        'Manan Hardwere & Machinery',
        'New Taj electronics',
        'kulanch fishing store pasni',
        'Ijaz ali mohd general store',
        'dasht goat farming',
        'Raheem cloth marchant',
	'HSM Energy',
	'Jk enterprises and construction company',
	'Umait Live stock',
	'Dua Rashin shop & karakari',
	'Habib Ullah Beopari Gaye & Bakra Supplier',
	'Bhawani Traders & General Order Supplier',
	'Rind Traders',
	'Ittefaq and Company',
	'Rakhsan Agri And Livestock',

    ];
    $selectedVendor = old('vendor_company', $igg->vendor_company ?? '');
@endphp
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">E. Vendor Information</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="vendor_name">Vendor Name @if(in_array($igg->status, ['under_review','igg_under_review']))<span class="text-danger">*</span>@endif</label>
                <input id="vendor_name" name="vendor_name" class="form-control" type="text" value="{{ old('vendor_name', $igg->vendor_name ?? '') }}"
                       {{ in_array($igg->status, ['under_review','igg_under_review']) ? 'required' : '' }} />
            </div>


            <div class="col-md-4">
                <label class="form-label" for="vendor_company">Vendor Company @if(in_array($igg->status, ['under_review','igg_under_review']))<span class="text-danger">*</span>@endif</label>
                <select id="vendor_company" name="vendor_company" class="form-select" {{ in_array($igg->status, ['under_review','igg_under_review']) ? 'required' : '' }}>
                    <option value="">Select Vendor Company</option>
                    @foreach($vendors as $vendor)
                        <option value="{{ $vendor }}" {{ $selectedVendor == $vendor ? 'selected' : '' }}>{{ $vendor }}</option>
                    @endforeach
                </select>
            </div>


            <div class="col-md-4">
                <label class="form-label" for="vendor_contact_no">Vendor Contact Number @if(in_array($igg->status, ['under_review','igg_under_review']))<span class="text-danger">*</span>@endif</label>
                <input id="vendor_contact_no" name="vendor_contact_no" class="form-control" type="text" value="{{ old('vendor_contact_no', $igg->vendor_contact_no ?? '') }}"
                       {{ in_array($igg->status, ['under_review','igg_under_review']) ? 'required' : '' }} />
            </div>
        </div>
    </div>
</div>

                        <!-- Images Upload -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">F. Upload/Files Images</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
          @php
    $stage2Required = in_array($igg->status, ['under_review', 'igg_under_review']);
    $imageLabels = [
        1 => ['label' => 'Asset Receiving Form', 'required' => $stage2Required],
        2 => ['label' => 'Asset Receiving Picture', 'required' => $stage2Required],
        3 => ['label' => 'Vendor Payment Approval', 'required' => $stage2Required],
        4 => ['label' => 'Alternate Nominee for Account Opening', 'required' => false],
        5 => ['label' => 'LIP Form Picture', 'required' => $stage2Required],
        6 => ['label' => 'Village Procurement Committee', 'required' => $stage2Required],
    ];
@endphp

            @foreach($imageLabels as $i => $data)
            <div class="col-md-6">
                <label class="form-label" for="image_{{ $i }}">{{ $data['label'] }}</label>
                @if($i === 4)
                    <small class="text-muted d-block mb-1">Not required. Must upload for alternate account opening nominees.</small>
                @endif
                <input id="image_{{ $i }}" name="image_{{ $i }}" class="form-control" type="file" accept="image/jpeg,image/png,application/pdf,.pdf" {{ ($data['required'] && !(isset($igg) && $igg->{"image_{$i}"})) ? 'required' : '' }} />
                @if(isset($igg) && $igg->{"image_{$i}"})
                    <small class="text-muted d-block mt-2">
                        Current file: <a href="{{ Illuminate\Support\Facades\Storage::url($igg->{"image_{$i}"}) }}" target="_blank">View</a>
                    </small>
                @endif
            </div>
@endforeach        
{{--
<div class="col-md-6">
    <label class="form-label" for="invoice_bill">Invoice/Bill <small class="text-muted">(optional)</small></label>
    <input id="invoice_bill" name="invoice_bill" class="form-control" type="file" accept="image/jpeg,image/png,application/pdf,.pdf" />
    @if($igg->invoice_bill)
        <small class="text-muted d-block mt-2">Current file: <a href="{{ Illuminate\Support\Facades\Storage::url($igg->invoice_bill) }}" target="_blank">View</a></small>
    @endif
</div>
--}}

        </div>
    </div>
</div>

                        <!-- Form Actions -->
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <a href="{{ route('igg-index') }}" class="btn btn-outline-secondary">Cancel</a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="icon-base ri ri-save-line me-2"></i>
                                        {{ isset($igg) ? 'Update IGG' : 'Create IGG' }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection