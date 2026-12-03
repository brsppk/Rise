@extends('layouts/layoutMaster')

@section('title', 'TVET Records')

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
@vite(['resources/assets/js/tvet.js'])
<script>
    window.tvetStatus = '{{ $status }}';
</script>
@endsection

@section('content')
<style>
  /* NACTA highlight (currently listed persons) */
  table > tbody > tr.nacta-row > * { background-color: #fdecea !important; }
  table > tbody > tr.nacta-row > td:first-child { box-shadow: inset 4px 0 0 #dc3545 !important; }
</style>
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

    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">TVET Records</h4>
                <p class="text-muted mb-0"></p>
            </div>
            <a href="{{ route('tvet.create') }}" class="btn btn-primary">Create New TVET</a>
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
            <div class="row g-3 mt-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="search_text">Search</label>
                    <input id="search_text" class="form-control" type="text" placeholder="Search TVET number, name or CNIC" />
                </div>
                <div class="col-md-8 d-flex gap-2 justify-content-end">
                    <button id="filterCompleteDocs" class="btn btn-outline-success" style="color: #077628">
                        <i class="icon-base ri ri-file-check-line me-1"></i>Show Filter
                    </button>
                    <button id="showAllRecords" class="btn btn-outline-primary">
                        <i class="icon-base ri ri-list-view me-1"></i>Show All
                    </button>
                    @if(auth()->user()->hasAnyRole(['admin', 'Admin', 'head_office', 'head-office', 'Head Office']))
                    <button id="filterNacta" type="button" class="btn btn-outline-danger">
                        <i class="icon-base ri ri-alert-fill me-1"></i>NACTA
                    </button>
                    @endif
                    <button id="resetFilters" class="btn btn-outline-secondary">
                        <i class="icon-base ri ri-refresh-line me-1"></i>Reset Filters
                    </button>
                </div>
            </div>
        </div>
        <input type="hidden" id="has_all_documents_filter" value="">
        <input type="hidden" id="nacta_only_filter" value="">
    </div>

    <div class="card">
        <div class="card-datatable">
            <table class="datatables-tvet-data table">
                <thead>
                    <tr>
                        <th>TVET No</th>
                        <th>Full Name</th>
                        <th>CNIC</th>
                        <th>District</th>
                        <th>Tehsil</th>
                        <th>UC</th>
                        <th>Status</th>
                        <th>Created By</th>
                        <th>Completion Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection