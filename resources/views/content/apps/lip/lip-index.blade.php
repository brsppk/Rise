@extends('layouts/layoutMaster')

@section('title', 'LIP Data')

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
@vite(['resources/assets/js/lip.js'])
@endsection

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">LIP Records</h4>
                <p class="text-muted mb-0">Manage LIP entries and filter by location, status, or search.</p>
            </div>
            <a href="{{ route('lip.create') }}" class="btn btn-primary">Create New LIP</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label" for="filter_district">District</label>
                    <select id="filter_district" class="form-select">
                        <option value="">All Districts</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="filter_tehsil">Tehsil</label>
                    <select id="filter_tehsil" class="form-select">
                        <option value="">All Tehsils</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="filter_uc">UC</label>
                    <select id="filter_uc" class="form-select">
                        <option value="">All UCs</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="filter_status">Status</label>
                    <select id="filter_status" class="form-select">
                        <option value="all">All Status</option>
                    </select>
                </div>
            </div>
            <div class="row g-3 mt-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="search_text">Search</label>
                    <input id="search_text" class="form-control" type="text" placeholder="Search LIP number, name or CNIC" />
                </div>
                <div class="col-md-8 d-flex gap-2 justify-content-end">
                    <button id="resetFilters" class="btn btn-outline-secondary mt-3">Reset Filters</button>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-datatable">
            <table class="datatables-lip-data table">
                <thead>
                    <tr>
                        <th>LIP No</th>
                        <th>Full Name</th>
                        <th>CNIC</th>
                        <th>District</th>
                        <th>Tehsil</th>
                        <th>UC</th>
                        <th>Status</th>
                        <th>Created By</th>
                        <th>Business Name</th>
                        <th>Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection
