@extends('layouts/layoutMaster')

@section('title', 'PWR Data - Project Wealth Ranking')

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
    // Pass user role to JavaScript
    window.userRole = '{{ auth()->user()->getRoleNames()->first() }}';

</script>
@vite(['resources/assets/js/pwr.js'])
@endsection

@section('content')
<div class="container-fluid">
    <!-- Stats Cards -->
    <!-- Stats Cards -->
<div class="row g-6 mb-6">
    <div class="col-sm-6 col-xl-2">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div class="me-1">
                        <p class="text-heading mb-1">{{ ucfirst($status) }} Submissions</p>
                        <div class="d-flex align-items-center">
                            <h4 class="mb-1 me-2" id="totalSubmissions">0</h4>
                        </div>
                        
                    </div>
                    <div class="avatar">
                        <div class="avatar-initial bg-label-primary rounded-3">
                            <div class="icon-base ri ri-file-list-line icon-26px"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div class="me-1">
                        <p class="text-heading mb-1">{{ ucfirst($status) }} Districts</p>
                        <div class="d-flex align-items-center">
                            <h4 class="mb-1 me-2" id="totalDistricts">0</h4>
                        </div>

                    </div>
                    <div class="avatar">
                        <div class="avatar-initial bg-label-success rounded-3">
                            <div class="icon-base ri ri-map-pin-line icon-26px"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div class="me-1">
                        <p class="text-heading mb-1">{{ ucfirst($status) }} Tehsils</p>
                        <div class="d-flex align-items-center">
                            <h4 class="mb-1 me-2" id="totalTehsils">0</h4>
                        </div>

                    </div>
                    <div class="avatar">
                        <div class="avatar-initial bg-label-warning rounded-3">
                            <div class="icon-base ri ri-building-line icon-26px"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div class="me-1">
                        <p class="text-heading mb-1">{{ ucfirst($status) }} UCs</p>
                        <div class="d-flex align-items-center">
                            <h4 class="mb-1 me-2" id="totalUcs">0</h4>
                        </div>

                    </div>
                    <div class="avatar">
                        <div class="avatar-initial bg-label-info rounded-3">
                            <div class="icon-base ri ri-government-line icon-26px"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div class="me-1">
                        <p class="text-heading mb-1">{{ ucfirst($status) }} Villages</p>
                        <div class="d-flex align-items-center">
                            <h4 class="mb-1 me-2" id="totalVillages">0</h4>
                        </div>

                    </div>
                    <div class="avatar">
                        <div class="avatar-initial bg-label-danger rounded-3">
                            <div class="icon-base ri ri-community-line icon-26px"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div class="me-1">
                        <p class="text-heading mb-1">{{ ucfirst($status) }} Households</p>
                        <div class="d-flex align-items-center">
                            <h4 class="mb-1 me-2" id="totalHouseholds">0</h4>
                        </div>

                    </div>
                    <div class="avatar">
                        <div class="avatar-initial bg-label-secondary rounded-3">
                            <div class="icon-base ri ri-home-line icon-26px"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

    <!-- Filters -->
    <div class="card mb-6">
        <div class="card-header">
            <h5 class="card-title mb-0">Filters</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <select id="filter_district" class="form-select">
                        <option value="">All Districts</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <select id="filter_wealth_ranking" class="form-select">
                        <option value="">All Wealth Rankings</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button id="resetFilters" class="btn btn-secondary">
                        <i class="ri-refresh-line"></i> Reset Filters
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- PWR Data Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">PWR Data - Poverty Wealth Ranking</h5>
        </div>
        <div class="card-datatable">
            <table class="datatables-pwr-data table">
                <thead>
                    <tr>
                        <th></th>
                        <th>District</th>
                        <th>Tehsil</th>
                        <th>UC</th>
                        <th>Village</th>
                        <th>Household Name</th>
                        <th>Contact No</th>
                        <th>CNIC</th>
                        <th>Wealth Ranking</th>
                        <th>Enumerator</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection
