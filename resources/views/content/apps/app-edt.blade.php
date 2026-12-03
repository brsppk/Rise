@extends('layouts/layoutMaster')

@section('title', 'EDT Data - Enterprise Development Training')

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss', 'resources/assets/vendor/libs/animate-css/animate.scss', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'])
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'])
@endsection

@section('page-script')
  <script>
    window.canSync = {{ $canSync ? 'true' : 'false' }};
    window.currentStatus = '{{ $status }}';
    window.csrfToken = '{{ csrf_token() }}';
  </script>
  @vite(['resources/assets/js/edt.js'])
@endsection

@section('content')
  @php
    $statusLabel = ucwords(str_replace('_', ' ', $status));
  @endphp

  <div class="container-fluid">
    <!-- Stats Cards -->
    <div class="row g-6 mb-6">
      <div class="col-sm-6 col-xl-2">
        <div class="card">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div class="me-1">
                <p class="text-heading mb-1">{{ $statusLabel }} Trainings</p>
                <h4 class="mb-1 me-2" id="totalSubmissions">0</h4>
              </div>
              <div class="avatar">
                <div class="avatar-initial bg-label-primary rounded-3">
                  <div class="icon-base ri ri-group-line icon-26px"></div>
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
                <p class="text-heading mb-1">{{ $statusLabel }} Districts</p>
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
                <p class="text-heading mb-1">{{ $statusLabel }} Tehsils</p>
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
                <p class="text-heading mb-1">{{ $statusLabel }} UCs</p>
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
                <p class="text-heading mb-1">{{ $statusLabel }} Villages</p>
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
                <p class="text-heading mb-1">{{ $statusLabel }} Participants</p>
		<h4 class="mb-1 me-2" id="totalParticipants">0</h4>
              </div>
              <div class="avatar">
                <div class="avatar-initial bg-label-secondary rounded-3">
                  <div class="icon-base ri ri-user-star-line icon-26px"></div>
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
        <div class="row g-3">
          <div class="col-md-3">
            <select id="filter_district" class="form-select">
              <option value="">All Districts</option>
            </select>
          </div>
          <div class="col-md-3">
            <select id="filter_tehsil" class="form-select">
              <option value="">All Tehsils</option>
            </select>
          </div>
          <div class="col-md-3">
            <select id="filter_uc" class="form-select">
              <option value="">All UCs</option>
            </select>
          </div>
          <div class="col-md-3">
            <button id="resetFilters" class="btn btn-secondary">
              <i class="ri-refresh-line"></i> Reset Filters
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- EDT Data Table -->
    <div class="card">
      <div class="card-header">
        <h5 class="card-title mb-0">EDT Data - Enterprise Development Training</h5>
      </div>
      <div class="card-datatable">
        <table class="datatables-edt-data table">
          <thead>
  <tr>
    <th></th>
    <th>District</th>
    <th>Tehsil</th>
    <th>UC</th>
    <th>Village</th>
    <th>Venue</th>
    <th>Training Start</th>
    <th>Training End</th>
    <th>Participants</th>
    <th>ECRP Name</th>
    <th>ECRP Contact</th>
    <th>Submitted</th>
    <th>Status</th>
    <th>Actions</th>
  </tr>
</thead>
        </table>
      </div>
    </div>
  </div>
@endsection
