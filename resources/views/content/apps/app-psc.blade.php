@extends('layouts/layoutMaster')

@section('title', 'PSC Data - People Significant Control')

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss', 'resources/assets/vendor/libs/animate-css/animate.scss', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'])
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'])
@endsection

@section('page-script')
  <script>
    window.userRole = '{{ auth()->user()->getRoleNames()->first() }}';
    window.currentStatus = '{{ $status }}';
  </script>
  @vite(['resources/assets/js/psc.js'])
@endsection

@section('content')
<style>
  /* NACTA highlight (currently listed persons) */
  table > tbody > tr.nacta-row > * { background-color: #fdecea !important; }
  table > tbody > tr.nacta-row > td:first-child { box-shadow: inset 4px 0 0 #dc3545 !important; }
</style>
  <div class="container-fluid">
    <!-- Stats Cards -->
    <div class="row g-6 mb-6">
      <div class="col-sm-6 col-xl-2">
        <div class="card">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div class="me-1">
                <p class="text-heading mb-1">{{ ucfirst($status) }} Submissions</p>
                <h4 class="mb-1 me-2" id="totalSubmissions">0</h4>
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
                <h4 class="mb-1 me-2" id="totalDistricts">0</h4>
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
                <h4 class="mb-1 me-2" id="totalTehsils">0</h4>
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
                <h4 class="mb-1 me-2" id="totalUcs">0</h4>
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
                <h4 class="mb-1 me-2" id="totalVillages">0</h4>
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
                <h4 class="mb-1 me-2" id="totalHouseholds">0</h4>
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
            <button id="resetFilters" class="btn btn-secondary">
              <i class="ri-refresh-line"></i> Reset Filters
            </button>
            @if(auth()->user()->hasAnyRole(['admin', 'Admin', 'head_office', 'head-office', 'Head Office']))
            <button id="filterNacta" type="button" class="btn btn-outline-danger ms-2">
              <i class="icon-base ri ri-alert-fill me-1"></i> NACTA
            </button>
            @endif
          </div>
        </div>
      </div>
    </div>

    <!-- PSC Data Table -->
    <div class="card">
      <div class="card-header">
        <h5 class="card-title mb-0">PSC Data - Poverty Score Card</h5>
      </div>
      <div class="card-datatable">
        <table class="datatables-psc-data table">
          <thead>
            <tr>
              <th></th>
        <th>District</th>
        <th>Tehsil</th>
        <th>UC</th>
        <th>Village</th>
        <th>Beneficiary Name</th>
        <th>Contact No</th>
        {{-- <th>HHID</th> --}}
        <th>CNIC</th>
        <th>CNIC Expiry</th>
        <th>Age</th>
        
        <th>Total Members</th>
        <th>Poverty Category</th>
        <th>Family ID</th>
        <th>Status</th>
        <th>Date of Birth</th>
        <th>Actions</th>
            </tr>
          </thead>
        </table>
      </div>
    </div>
  </div>
@endsection
