@extends('layouts/layoutMaster')

@section('title', 'Create LIP Entry')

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
@vite(['resources/assets/js/lip.js'])
@endsection

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">Create LIP Entry</h4>
                <p class="text-muted mb-0">Lookup CNIC from PWR data and create a new LIP record.</p>
            </div>
            <a href="{{ route('lip-index') }}" class="btn btn-outline-secondary">Back to LIP List</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="cnic_search" class="form-label">Search by CNIC</label>
                    <input id="cnic_search" class="form-control" type="text" placeholder="12345-1234567-1" />
                </div>
                <div class="col-md-2">
                    <button id="lipCnicSearchButton" class="btn btn-primary w-100">Lookup PWR</button>
                </div>
                <div class="col-md-6" id="cnic-search-result"></div>
            </div>
        </div>
    </div>

    <form id="lipForm" method="POST" action="{{ route('lip.store') }}">
        @csrf

        <div id="lip-form-alerts">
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
        </div>

        <input type="hidden" name="pwr_data_id" id="pwr_data_id" value="" />
        <input type="hidden" name="psc_id" id="psc_id" value="" />

        <div class="row">
            <div class="col-xl-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">PWR Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="full_name">Full Name</label>
                            <input id="full_name" name="full_name" class="form-control" type="text" readonly />
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="contact_no">Contact No</label>
                                <input id="contact_no" name="contact_no" class="form-control" type="text" readonly />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="cnic">CNIC</label>
                                <input id="cnic" name="cnic" class="form-control" type="text" readonly />
                            </div>
                        </div>
                        <div class="row g-3 mt-3">
                            <div class="col-md-6">
                                <label class="form-label" for="district_id">District</label>
                                <input id="district_name" class="form-control" type="text" readonly />
                                <input type="hidden" id="district_id" name="district_id" />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="tehsil_name">Tehsil</label>
                                <input id="tehsil_name" class="form-control" type="text" readonly />
                                <input type="hidden" id="tehsil_id" name="tehsil_id" />
                            </div>
                        </div>
                        <div class="row g-3 mt-3">
                            <div class="col-md-6">
                                <label class="form-label" for="uc_name">UC</label>
                                <input id="uc_name" class="form-control" type="text" readonly />
                                <input type="hidden" id="uc_id" name="uc_id" />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="village_name">Village</label>
                                <input id="village_name" class="form-control" type="text" readonly />
                                <input type="hidden" id="village_id" name="village_id" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Basic Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="age">Age</label>
                                <input id="age" name="age" class="form-control" type="number" min="1" required/>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="gender">Gender</label>
                                <select id="gender" name="gender" class="form-select" required>
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Business Exists</label>
                                <div class="d-flex gap-3 align-items-center">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="business_exists" id="business_exists_yes" value="1" required />
                                        <label class="form-check-label" for="business_exists_yes">Yes</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="business_exists" id="business_exists_no" value="0" checked />
                                        <label class="form-check-label" for="business_exists_no">No</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <label class="form-label" for="business_name">Business Name</label>
                            



<select id="business_name" name="business_name" class="form-select" required>
    <option value="">Select Business Name</option>

    <optgroup label="Enterprise">
        <option value="Grocery Shop">Grocery Shop</option>
        <option value="General Store">General Store</option>
        <option value="Vegetable Shop">Vegetable Shop</option>
        <option value="Fruit Shop">Fruit Shop</option>
        <option value="Meat Shop">Meat Shop</option>
        <option value="Poultry Meat Shop">Poultry Meat Shop</option>
        <option value="Fish Shop">Fish Shop</option>
        <option value="Bakery">Bakery</option>
        <option value="Tea Stall">Tea Stall</option>
        <option value="Juice Shop">Juice Shop</option>
        <option value="Small Restaurant">Small Restaurant</option>
        <option value="Tailoring Shop">Tailoring Shop</option>
	<option value="Ladies Cloth Shop">Ladies Cloth Shop</option>
        <option value="Embroidery">Embroidery</option>
        <option value="Handicrafts">Handicrafts</option>
        <option value="Carpet Weaving">Carpet Weaving</option>
        <option value="Garments Stitching">Garments Stitching</option>
        <option value="Shoe Shop/Repair">Shoe Shop/Repair</option>
        <option value="Mobile Repair Shop">Mobile Repair Shop</option>
        <option value="Stationery Shop">Stationery Shop</option>
        <option value="Small Hardware Shop">Small Hardware Shop</option>
        <option value="Cosmetic Shop">Cosmetic Shop</option>
	<option value="Cement Shop">Cement Shop</option>
        <option value="Artificial Jewelry Shop">Artificial Jewelry Shop</option>
        <option value="Home-Based Food Processing">Home-Based Food Processing</option>
        <option value="Atta Chakki (Small Flour Mill)">Atta Chakki (Small Flour Mill)</option>
        <option value="Date Processing Unit">Date Processing Unit</option>
    </optgroup>

    <optgroup label="Livestock">
        <option value="Goat purchasing & Rearing">Goat purchasing & Rearing</option>
        <option value="Sheep purchasing & Rearing">Sheep purchasing & Rearing</option>
        <option value="Cattle Rearing (Small Scale)">Cattle Rearing (Small Scale)</option>
        <option value="Dairy Farming (1–5 animals)">Dairy Farming (1–5 animals)</option>
        <option value="Poultry Farming (Backyard)">Poultry Farming (Backyard)</option>
        <option value="Broiler Rearing">Broiler Rearing</option>
        <option value="Layer Farming (Small Scale)">Layer Farming (Small Scale)</option>
        <option value="Livestock Fattening">Livestock Fattening</option>
        <option value="Milk Production (Household)">Milk Production (Household)</option>
        <option value="Livestock Trading (Small Scale)">Livestock Trading (Small Scale)</option>
        <option value="Beekeeping">Beekeeping</option>
        <option value="Fodder Production (Small Plot)">Fodder Production (Small Plot)</option>
        <option value="Animal Feed Mixing (Small Unit)">Animal Feed Mixing (Small Unit)</option>
    </optgroup>

    <optgroup label="Agriculture">
        <option value="Wheat Farming (Small Land)">Wheat Farming (Small Land)</option>
        <option value="Vegetable Farming">Vegetable Farming</option>
        <option value="Fruit Farming">Fruit Farming</option>
        <option value="Date Palm Farming">Date Palm Farming</option>
        <option value="Kitchen Gardening">Kitchen Gardening</option>
        <option value="Nursery Raising">Nursery Raising</option>
        <option value="Orchard Maintenance (Small Scale)">Orchard Maintenance (Small Scale)</option>
        <option value="Seed Production">Seed Production</option>
        <option value="Greenhouse/Tunnel Farming (Small Unit)">Greenhouse/Tunnel Farming (Small Unit)</option>
        <option value="Fodder Crops">Fodder Crops</option>
        <option value="Organic Farming">Organic Farming</option>
        <option value="Rain-fed Farming">Rain-fed Farming</option>
    </optgroup>

    <optgroup label="Services">
        <option value="Mobile Repairing">Mobile Repairing</option>
        <option value="Electrical Work">Electrical Work</option>
        <option value="Plumbing">Plumbing</option>
        <option value="Carpentry">Carpentry</option>
        <option value="Welding">Welding</option>
        <option value="Masonry">Masonry</option>
        <option value="Painting">Painting</option>
        <option value="Auto Mechanic (Small Workshop)">Auto Mechanic (Small Workshop)</option>
        <option value="Motorcycle Repair">Motorcycle Repair</option>
        <option value="Tyre Repair">Tyre Repair</option>
        <option value="Generator Repair">Generator Repair</option>
        <option value="Solar Installation (Small Scale)">Solar Installation (Small Scale)</option>
        <option value="Computer Services">Computer Services</option>
        <option value="Printing/Photocopy Shop">Printing/Photocopy Shop</option>
        <option value="Driving Services">Driving Services</option>
        <option value="Transport (Small Vehicle)">Transport (Small Vehicle)</option>
        <option value="Barber Shop">Barber Shop</option>
        <option value="Beauty Salon">Beauty Salon</option>
        <option value="Tuition/Teaching">Tuition/Teaching</option>
        <option value="Freelancing">Freelancing</option>
        <option value="Graphic Designing">Graphic Designing</option>
        <option value="Event Support Services">Event Support Services</option>
        <option value="Basic Health/Paravet Services">Basic Health/Paravet Services</option>
    </optgroup>
</select>




                        </div>
                        <div class="row g-3 mt-3 business-detail-group d-none">
                            <div class="col-md-6">
                                <label class="form-label" for="business_start_date">Business Start Date</label>
                                <input id="business_start_date" name="business_start_date" class="form-control" type="date" />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="current_investment">Current Investment</label>
                                <input id="current_investment" name="current_investment" class="form-control" type="number" step="0.01" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">PSC Data</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="family_number">Family Number</label>
                                <input id="family_number" name="family_number" class="form-control" type="text" readonly />
                            </div>
                            
<div class="col-md-6" style="display:none">
    <input id="poverty_score" name="poverty_score" type="hidden" />
</div>
                        </div>
                        <div class="row g-3 mt-3">
                            <div class="col-md-4">
                                <label class="form-label" for="total_members">Total Members</label>
                                <input id="total_members" name="total_members" class="form-control" type="number" readonly />
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="male_members">Male Members</label>
                                <input id="male_members" name="male_members" class="form-control" type="number" readonly />
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="female_members">Female Members</label>
                                <input id="female_members" name="female_members" class="form-control" type="number" readonly />
                            </div>
                        </div>
                        <div class="row g-3 mt-3">
                            <div class="col-md-4">
                                <label class="form-label" for="working_age_members">18-65 Members</label>
                                <input id="working_age_members" name="working_age_members" class="form-control" type="number" readonly />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-6">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Earnings</h5>
                        <button id="add-earning-row" type="button" class="btn btn-sm btn-secondary">Add Earning</button>
                    </div>
                    <div class="card-body">
                        <div id="earning-rows"></div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Expenses</h5>
                        <button id="add-expense-row" type="button" class="btn btn-sm btn-secondary">Add Expense</button>
                    </div>
                    <div class="card-body">
                        <div id="expense-rows"></div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Business Materials</h5>
                        <button id="add-material-row" type="button" class="btn btn-sm btn-secondary">Add Material</button>
                    </div>

		<div id="materials-summary" class="mt-2 p-2 rounded">
                        <small id="materials-message" class="text-muted d-block">Note! Total materials amount must not exceed 150,000.</small>
            		<div class="fw-semibold mt-1">Materials Total: <strong id="materials-total" style="font-size: 1.1em;">0.00</strong></div>
                </div>

                    <div class="card-body">
                        <div id="material-rows"></div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Skills / Training</h5>
                        <button id="add-skill-row" type="button" class="btn btn-sm btn-secondary">Add Skill</button>
                    </div>
                    <div class="card-body">
                        <div id="skill-rows"></div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Financial Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="own_capital">Own Capital</label>
                                <input id="own_capital" name="own_capital" class="form-control" type="number" step="0.01" />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="expected_income">Expected Income</label>
                                <input id="expected_income" name="expected_income" class="form-control" type="number" step="0.01" />
                            </div>
                        </div>
                        <div class="row g-3 mt-3">
                            <div class="col-md-6">
                                <label class="form-label" for="current_income_total">Current Income Total</label>
                                <input id="current_income_total" name="current_income_total" class="form-control" type="number" step="0.01" readonly />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="total_expenses">Total Expenses</label>
                                <input id="total_expenses" name="total_expenses" class="form-control" type="number" step="0.01" readonly />
                            </div>
                        </div>
                        <div class="row g-3 mt-3">
                            <div class="col-md-6">
                                <label class="form-label" for="total_income">Total Income</label>
                                <input id="total_income" name="total_income" class="form-control" type="number" step="0.01" readonly />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="beneficiary_name">Beneficiary Name</label>
                                <input id="beneficiary_name" name="beneficiary_name" class="form-control" type="text" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary">Save LIP</button>
        </div>
    </form>
</div>

<script>
window.addEventListener('load', function () {
    if (window.__lipCreatePageInitialized) {
        return;
    }

    const renumberDynamicRows = function (container) {
        Array.from(container.querySelectorAll('.dynamic-row')).forEach((row, idx) => {
            row.dataset.index = idx;
            row.querySelectorAll('[data-name-template]').forEach(input => {
                input.name = input.dataset.nameTemplate.replace(/INDEX/g, idx);
            });
        });
    };

    const createRow = function (html) {
        const row = document.createElement('div');
        row.className = 'dynamic-row row g-3 align-items-end mb-3';
        row.innerHTML = html;
        return row;
    };

    const wireSection = function (containerId, buttonId, htmlFn) {
        const container = document.getElementById(containerId);
        const button = document.getElementById(buttonId);
        if (!container || !button) {
            return;
        }

        const addRow = function () {
            const row = createRow(htmlFn(container.querySelectorAll('.dynamic-row').length));
            container.appendChild(row);
            renumberDynamicRows(container);
        };

        button.addEventListener('click', function (event) {
            event.preventDefault();
            addRow();
        });

        container.addEventListener('click', function (event) {
            const target = event.target.closest('.remove-dynamic-row');
            if (target) {
                const row = target.closest('.dynamic-row');
                row && row.remove();
                renumberDynamicRows(container);
            }
        });

        addRow();
    };

    wireSection('earning-rows', 'add-earning-row', function (idx) {
        return `
            <div class="col-md-3">
                <label class="form-label">Person Name</label>
                <input type="text" class="form-control" data-name-template="earnings[INDEX][person_name]" value="" />
            </div>
            <div class="col-md-3">
                <label class="form-label">Source</label>
                <input type="text" class="form-control" data-name-template="earnings[INDEX][source]" value="" />
            </div>
            <div class="col-md-2">
                <label class="form-label">Monthly Amount</label>
                <input type="number" step="0.01" class="form-control" data-name-template="earnings[INDEX][monthly_amount]" value="" />
            </div>
            <div class="col-md-2">
                <label class="form-label">Yearly Amount</label>
                <input type="number" step="0.01" class="form-control" data-name-template="earnings[INDEX][yearly_amount]" readonly value="" />
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-outline-danger remove-dynamic-row w-100">Remove</button>
            </div>
        `;
    });

    wireSection('expense-rows', 'add-expense-row', function (idx) {
        return `
            <div class="col-md-5">
                <label class="form-label">Description</label>
                <input type="text" class="form-control" data-name-template="expenses[INDEX][description]" value="" />
            </div>
            <div class="col-md-2">
                <label class="form-label">Monthly Avg</label>
                <input type="number" step="0.01" class="form-control" data-name-template="expenses[INDEX][monthly_avg]" value="" />
            </div>
            <div class="col-md-2">
                <label class="form-label">Yearly Avg</label>
                <input type="number" step="0.01" class="form-control" data-name-template="expenses[INDEX][yearly_avg]" readonly value="" />
            </div>
            <div class="col-md-3">
                <button type="button" class="btn btn-outline-danger remove-dynamic-row w-100">Remove</button>
            </div>
        `;
    });

    wireSection('material-rows', 'add-material-row', function (idx) {
        return `
            <div class="col-md-2">
                <label class="form-label">Item No</label>
                <input type="text" class="form-control" data-name-template="materials[INDEX][item_no]" value="" />
            </div>
            <div class="col-md-3">
                <label class="form-label">Name / Detail</label>
                <input type="text" class="form-control" data-name-template="materials[INDEX][name_detail]" value="" />
            </div>
            <div class="col-md-2">
                <label class="form-label">Quantity</label>
                <input type="number" step="0.01" class="form-control" data-name-template="materials[INDEX][quantity]" value="" />
            </div>
            <div class="col-md-2">
                <label class="form-label">Unit Price</label>
                <input type="number" step="0.01" class="form-control" data-name-template="materials[INDEX][unit_price]" value="" />
            </div>
            <div class="col-md-2">
                <label class="form-label">Total Cost</label>
                <input type="number" step="0.01" class="form-control" data-name-template="materials[INDEX][Business Materials_cost]" readonly value="" />
            </div>
            <div class="col-md-1">
                <button type="button" class="btn btn-outline-danger remove-dynamic-row w-100">Remove</button>
            </div>
        `;
    });

    wireSection('skill-rows', 'add-skill-row', function (idx) {
        return `
            <div class="col-md-4">
                <label class="form-label">Name</label>
                <input type="text" class="form-control" data-name-template="skills[INDEX][name]" value="" />
            </div>
            <div class="col-md-4">
                <label class="form-label">Relation</label>
                <input type="text" class="form-control" data-name-template="skills[INDEX][relation]" value="" />
            </div>
            <div class="col-md-3">
                <label class="form-label">Skill Name</label>
                <input type="text" class="form-control" data-name-template="skills[INDEX][skill_name]" value="" />
            </div>
            <div class="col-md-1">
                <button type="button" class="btn btn-outline-danger remove-dynamic-row w-100">Remove</button>
            </div>
        `;
    });
});
</script>
@endsection
