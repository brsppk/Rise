@extends('layouts/layoutMaster')

@section('title', 'IGG Records')

@section('vendor-style')
@vite([
  'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
  'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
  'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
  'resources/assets/vendor/libs/animate-css/animate.scss',
  'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'
])
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.1.0/remixicon.min.css" integrity="sha512-dOnwJe8NsWe/IEyNkIkBiuyPo120Ak2c+f3DRJ/VEngc34wQTerra3/On9Z60+FQnKyS41up86N/VsnQtSmnw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
@endsection

@section('vendor-script')
@vite([
  'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
  'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'
])
@endsection

@section('page-script')
<script>

    document.addEventListener('DOMContentLoaded', function() {
        loadIGGData();
        setupFilters();
        setupImageFilters();
    });


const STAT_MAP = {
    statTotal: 'total',
    statAmount: 'total_amount',
    statDistricts: 'districts',
    statTehsils: 'tehsils',
    statUcs: 'ucs',
    statVillages: 'villages',
    statAccOpened: 'account_opened',
    statAccNotOpened: 'account_not_opened',
    statWithImages: 'with_images',
    statFemale: 'female',
    statMale: 'male',
    statPwd: 'pwd'
};

function updateStats(stats) {
    stats = stats || {};
    const pipe = stats.pipeline || {};
    const num = v => Number(v || 0).toLocaleString();
    const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };

    Object.entries(STAT_MAP).forEach(([id, key]) => {
        set(id, key === 'total_amount' ? 'PKR ' + num(stats[key]) : num(stats[key]));
    });

    ['forwarded', 'under_review', 'igg_under_review', 'approved']
        .forEach(k => set('pipe_' + k, num(pipe[k])));
}





    function loadIGGData() {

$('.datatables-igg-data').on('xhr.dt', function (e, settings, json) {
updateStats(json && json.stats);    
const missing = (json && json.not_found_cnics) || [];
    if (missing.length) {
	$('#cnicNotFoundCount').text(missing.length); 
        $('#cnicNotFoundList').text(missing.join(', '));
        $('#cnicNotFoundAlert').removeClass('d-none');
    } else {
        $('#cnicNotFoundAlert').addClass('d-none');
    }
});

        let table = $('.datatables-igg-data').DataTable({
            processing: true,
            serverSide: true,
            stateSave: true,
            stateDuration: 60 * 5,
            ajax: {
                url: '{{ route('igg.get-data') }}',
                data: function(d) {
                    d.search = $('#search_text').val();
                    d.district_id = $('#filter_district').val();
                    d.tehsil_id = $('#filter_tehsil').val();
                    d.uc_id = $('#filter_uc').val();
                    d.poverty_category = $('#filter_category').val();
                    d.has_image = $('#has_image_filter').val();
                    d.status = $('#status_filter').val() || 'forwarded';
                    d.hhid_from = $('#filter_hhid_from').val();
                    d.hhid_to = $('#filter_hhid_to').val();
                    d.nacta_only = $('#nacta_only_filter').val();
		    d.date_from = $('#filter_date_from').val();
		    d.date_to = $('#filter_date_to').val();
                    d.length = d.length || 10;
                }
            },
            columns: [
    {data: 'hhid'},
    {data: 'head_name'},
    {data: 'head_cnic'},
    {data: 'beneficiary_name', render: function (data, type, full) {    

        if (type !== 'display' || !full.is_nacta) return data;
        return (data || '') + ' <span class="badge bg-danger ms-1" title="Currently on NACTA list"><i class="ri-alert-fill me-1"></i>NACTA</span>';
    }},    
    {data: 'cnic'},
    {data: 'contact_no'},
    {data: 'district'},
    {data: 'tehsil'},
    {data: 'uc'},
    {data: 'village'},
    {data: 'poverty_category'},
    {data: 'trade'},
    {data: 'amount'},
    {data: 'account_no'},
    {data: 'workflow_status', render: function(data) {
        const colorMap = {
            forwarded: 'secondary',
            under_review: 'warning',
            igg_under_review: 'info',
            approved: 'success'
        };
        const labelMap = {
            forwarded: 'Account & Trade',
            under_review: 'Procurement and Distribution',
            igg_under_review: 'Forwarded',
            approved: 'Approved'
        };
        const color = colorMap[data] || 'secondary';
        const label = labelMap[data] || (data || '').replace('_', ' ');
        return `<span class="badge bg-${color}">${label}</span>`;
    }},
    {data: 'actions', orderable: false, searchable: false}
],
            createdRow: function (row, data) {
                if (data.is_nacta) { $(row).addClass('nacta-row'); }
            },

            order: [[0, 'asc']],
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
            responsive: true,
            dom: '<"row me-2"<"col-md-2"<"me-3"l>><"col-md-10"<"dt-action-buttons text-xl-end text-lg-start text-md-start text-muted d-flex align-items-center justify-content-end flex-md-row flex-column"B>>>t<"row mx-2"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
            buttons: [
                {
                    extend: 'collection',
                    className: 'btn btn-outline-secondary dropdown-toggle',
                    text: '<i class="ri-export-2-line me-1"></i> Export',
                    buttons: [
                        {
                            extend: 'print',
                            text: '<i class="ri-printer-line me-2"></i>Print',
                            className: 'dropdown-item'
                        },
                        {
                            extend: 'csv',
                            text: '<i class="ri-file-csv-line me-2"></i>CSV',
                            className: 'dropdown-item'
                        },
                        {
                            extend: 'excel',
                            text: '<i class="ri-file-excel-line me-2"></i>Excel',
                            className: 'dropdown-item'
                        },
                        {
                            text: '<i class="ri-file-pdf-line me-2"></i>Bulk PDF Report',
                            className: 'dropdown-item',
                            action: function () {
                                startBulkPdfReport();
                            }
                        }
                    ]
                }
            ],
            language: {
                sLengthMenu: 'Show _MENU_ records',
                search: '',
                searchPlaceholder: 'Search IGG',
                emptyTable: 'No IGG records found'
            }
        });
            $('#nacta_only_filter').val('');
            $('#filterNacta').removeClass('btn-danger active').addClass('btn-outline-danger');

        // Reload table on filter change
        $('#search_text, #filter_district, #filter_tehsil, #filter_uc, #filter_category, #has_image_filter, #filter_hhid_from, #filter_hhid_to').on('change keyup', function() {
            table.page.len(table.page.len()).draw();
        });
$('#search_text, #filter_district, #filter_tehsil, #filter_uc, #filter_category, #has_image_filter, #filter_hhid_from, #filter_hhid_to, #filter_date_from, #filter_date_to').on('change keyup', function() {
    table.page.len(table.page.len()).draw();
});

        // Reset filters
        $('#resetFilters').click(function() {
            $('#search_text, #filter_district, #filter_tehsil, #filter_uc, #filter_category, #filter_hhid_from, #filter_hhid_to').val('');
            $('#search_text, #filter_district, #filter_tehsil, #filter_uc, #filter_category, #filter_hhid_from, #filter_hhid_to, #filter_date_from, #filter_date_to').val('');
	    $('#has_image_filter').val('');
            $('#filterWithImages').removeClass('btn-success active').addClass('btn-outline-success');
            $('#showAllRecords').removeClass('btn-primary active').addClass('btn-outline-primary');
            table.ajax.reload();
        });

        window.iggTable = table;
        $('#filterNacta').on('click', function () {
            const on = !$('#nacta_only_filter').val();
            $('#nacta_only_filter').val(on ? '1' : '');
            $(this).toggleClass('btn-danger active', on).toggleClass('btn-outline-danger', !on);
            table.ajax.reload();
        });
    }

    function setupFilters() {
        let districtSelect = $('#filter_district');
        let tehsilSelect = $('#filter_tehsil');
        let ucSelect = $('#filter_uc');

        const filterOptions = @json($filterOptions);
        filterOptions.districts.forEach(district => {
            districtSelect.append(`<option value="${district.id}">${district.name}</option>`);
        });

        filterOptions.categories.forEach(category => {
            $('#filter_category').append(`<option value="${category}">${category}</option>`);
        });

        districtSelect.on('change', function() {
            let districtId = $(this).val();
            tehsilSelect.html('<option value="">All Tehsils</option>');
            ucSelect.html('<option value="">All UCs</option>');

            if (districtId) {
                $.get(`/get-igg-tehsils/${districtId}`, function(data) {
                    data.forEach(tehsil => {
                        tehsilSelect.append(`<option value="${tehsil.id}">${tehsil.name}</option>`);
                    });
                });
            }
            window.iggTable.ajax.reload();
        });

        tehsilSelect.on('change', function() {
            let tehsilId = $(this).val();
            ucSelect.html('<option value="">All UCs</option>');

            if (tehsilId) {
                $.get(`/get-igg-ucs/${tehsilId}`, function(data) {
                    data.forEach(uc => {
                        ucSelect.append(`<option value="${uc.id}">${uc.name}</option>`);
                    });
                });
            }
            window.iggTable.ajax.reload();
        });
    }

    function setupImageFilters() {
        $('#filterWithImages').off('click').on('click', function() {
            $('#has_image_filter').val('1');
            var table = $('.datatables-igg-data').DataTable();
            table.ajax.reload();
            $(this).removeClass('btn-outline-success').addClass('btn-success active');
            $('#showAllRecords').removeClass('btn-primary active').addClass('btn-outline-primary');
        });

        $('#showAllRecords').off('click').on('click', function() {
            $('#has_image_filter').val('');
            var table = $('.datatables-igg-data').DataTable();
            table.ajax.reload();
            $(this).removeClass('btn-outline-primary').addClass('btn-primary active');
            $('#filterWithImages').removeClass('btn-success active').addClass('btn-outline-success');
        });
    }

   function startBulkPdfReport() {
    const payload = {
        search: $('#search_text').val(),
        status: $('#status_filter').val() || 'forwarded',
        district_id: $('#filter_district').val(),
        tehsil_id: $('#filter_tehsil').val(),
        uc_id: $('#filter_uc').val(),
        poverty_category: $('#filter_category').val(),
        hhid_from: $('#filter_hhid_from').val(),
        hhid_to: $('#filter_hhid_to').val(),
	date_from: $('#filter_date_from').val(),
	date_to: $('#filter_date_to').val(),
        _token: $('meta[name="csrf-token"]').attr('content')
    };

    Swal.fire({
        title: 'Generating report...',
        text: 'This may take a few minutes for large selections.',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    $.post('{{ route("igg.bulkPdf.request") }}', payload, function(res) {
        pollBulkReportStatus(res.report_id);
    }).fail(function() {
        Swal.fire('Error', 'Could not start report generation.', 'error');
    });
}

    function pollBulkReportStatus(reportId) {
        const interval = setInterval(function() {
            $.get(`/igg/bulk-pdf/${reportId}/status`, function(res) {
                if (res.status === 'completed') {
                    clearInterval(interval);
                    Swal.fire({
                        icon: 'success',
                        title: 'Report Ready',
                        html: `<a href="${res.download_url}" class="btn btn-primary" target="_blank"><i class="ri-download-line me-1"></i>Download PDF</a>`,
                        showConfirmButton: false,
                        showCloseButton: true
                    });
                } else if (res.status === 'failed') {
                    clearInterval(interval);
                    Swal.fire('Failed', res.error_message || 'Report generation failed.', 'error');
                } else {
                    Swal.update({
                        text: res.total_records
                            ? `Processing ${res.processed_records} / ${res.total_records} records...`
                            : 'Preparing...'
                    });
                }
            });
        }, 3000);
    }

</script>
@endsection

@section('content')
<style>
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
    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
            <i class="ri-alert-line me-2"></i>
            {{ session('warning') }}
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
                <h4 class="mb-0">
                    <i class="ri-briefcase-line me-2"></i>IGG Records
                </h4>
                <p class="text-muted mb-0">Manage and view Income Generating Grant data</p>
            </div>

            <div class="d-flex gap-2">
                <!-- @if(auth()->user()->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office']))
                    <a href="{{ route('igg.eligible') }}" class="btn btn-info">
                        <i class="ri-user-follow-line me-1"></i>Eligible (PSC Approved)
                    </a>
                @endif -->
                

              <!--  @if(auth()->user()->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office', 'district_staff', 'dpc']))
                    <a href="{{ route('igg.create') }}" class="btn btn-primary">
                        <i class="ri-add-line me-1"></i>Create IGG
                    </a>
                @endif -->
            </div>
            @if(auth()->user()->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office']))
    <a href="{{ route('igg.nfr.generate-form') }}" class="btn btn-outline-primary">
        <i class="ri-file-add-line me-1"></i>Generate NFR
    </a>
    <a href="{{ route('igg.nfr.index') }}" class="btn btn-outline-secondary">
        <i class="ri-history-line me-1"></i>NFR History
    </a>
@endif
        </div>
    </div>

    <input type="hidden" id="status_filter" value="{{ $status }}">


@php
  $statCards = [
// ['id' => 'statTotal',        'label' => 'Records',            'icon' => 'ri-briefcase-line',           'color' => 'primary'],
  //  ['id' => 'statAmount',       'label' => 'Total Amount',       'icon' => 'ri-money-dollar-circle-line', 'color' => 'success'],
    ['id' => 'statDistricts',    'label' => 'Districts',          'icon' => 'ri-map-pin-line',             'color' => 'warning'],
    ['id' => 'statTehsils',      'label' => 'Tehsils',            'icon' => 'ri-building-line',            'color' => 'info'],
    ['id' => 'statUcs',          'label' => 'UCs',                'icon' => 'ri-government-line',          'color' => 'danger'],
    ['id' => 'statVillages',     'label' => 'Villages',           'icon' => 'ri-community-line',           'color' => 'secondary'],
    ['id' => 'statAccOpened',    'label' => 'Account Opened',     'icon' => 'ri-bank-card-line',   'color' => 'success', 'hideOnLater' => true],
    ['id' => 'statAccNotOpened', 'label' => 'Account Not Opened', 'icon' => 'ri-bank-card-2-line', 'color' => 'danger',  'hideOnLater' => true],
    ['id' => 'statWithImages',   'label' => 'UploadedFiles',        'icon' => 'ri-image-line',       'color' => 'info',    'onlyLater'   => true],
  //  ['id' => 'statFemale',       'label' => 'Female',             'icon' => 'ri-women-line',               'color' => 'primary'],
  //  ['id' => 'statMale',         'label' => 'Male',               'icon' => 'ri-men-line',                 'color' => 'warning'],
  //  ['id' => 'statPwd',          'label' => 'PWD',                'icon' => 'ri-wheelchair-line',          'color' => 'secondary'],
  ];    


  $pipelineCards = [
    ['key' => 'forwarded',        'label' => 'Account & Trade',            'color' => 'secondary'],
    ['key' => 'under_review',     'label' => 'Procurement & Distribution', 'color' => 'warning'],
    ['key' => 'igg_under_review', 'label' => 'Forwarded',           'color' => 'info'],
    ['key' => 'approved',         'label' => 'Approved',                   'color' => 'success'],
  ];
$isLaterStage = in_array($status, ['under_review', 'igg_under_review', 'approved']);

$statCards = collect($statCards)->reject(fn ($c) =>
    (($c['hideOnLater'] ?? false) && $isLaterStage) ||
    (($c['onlyLater'] ?? false) && !$isLaterStage)
)->all();


@endphp

<div class="row g-6 mb-6">
  @foreach ($statCards as $c)
    <div class="col-sm-6 col-xl-2">
      <div class="card">
        <div class="card-body">
          <div class="d-flex justify-content-between">
            <div class="me-1">
              <p class="text-heading mb-1">{{ $c['label'] }}</p>
              <h4 class="mb-1 me-2" id="{{ $c['id'] }}">0</h4>
            </div>
            <div class="avatar">
              <div class="avatar-initial bg-label-{{ $c['color'] }} rounded-3">
                <div class="icon-base ri {{ $c['icon'] }} icon-26px"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  @endforeach
</div>

<div class="row g-4 mb-6">
  @foreach ($pipelineCards as $p)
    <div class="col-sm-6 col-xl-3">
      <a href="{{ route('igg-index', ['status' => $p['key']]) }}" class="text-decoration-none">
        <div class="card {{ $status === $p['key'] ? 'border border-' . $p['color'] : '' }}">
          <div class="card-body d-flex justify-content-between align-items-center py-3">
            <span class="text-heading">{{ $p['label'] }}</span>
            <span class="badge bg-label-{{ $p['color'] }} fs-6" id="pipe_{{ $p['key'] }}">0</span>
          </div>
        </div>
      </a>
    </div>
  @endforeach
</div>




    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label" for="filter_district">District1</label>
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
                    <label class="form-label" for="filter_category">Category</label>
                    <select id="filter_category" class="form-select">
                        <option value="">All Categories</option>
                    </select>
                </div>
            </div>
            <div class="row g-3 mt-2 align-items-end">
                

<div class="col-md-2 d-none">
    <label class="form-label" for="filter_hhid_from">Family ID From</label>
    <input id="filter_hhid_from" type="number" class="form-control" placeholder="e.g. 1" min="0" />
</div>
<div class="col-md-2 d-none">
    <label class="form-label" for="filter_hhid_to">Family ID To</label>
    <input id="filter_hhid_to" type="number" class="form-control" placeholder="e.g. 100" min="0" />
</div>
<div class="col-md-2">
    <label class="form-label" for="filter_date_from">Account Opened From</label>
    <input id="filter_date_from" type="date" class="form-control" />
</div>
<div class="col-md-2">
    <label class="form-label" for="filter_date_to">Account Opened To</label>
    <input id="filter_date_to" type="date" class="form-control" />
</div>







                <div class="col-md-4">
                    <label class="form-label" for="search_text">Search</label>
                    <input id="search_text" class="form-control" type="text" placeholder="Search by name, CNIC or contact" />
                </div>
                <div class="col-md-4 d-flex gap-2 justify-content-end">
                    <button id="filterWithImages" class="btn btn-outline-success" style="color: #077628">
                        <i class="ri-image-line me-1"></i>Apply Filter
                    </button>
                    <button id="showAllRecords" class="btn btn-outline-success" style="color: #077628">
                        <i class="ri-layout-list-line me-1"></i>Show All
                    </button>

@if(auth()->user()->hasAnyRole(['head_office', 'admin', 'Admin', 'head-office', 'Head Office']))
  <button id="filterNacta" type="button" class="btn btn-outline-danger">
      <i class="ri-alert-fill me-1"></i>NACTA
  </button>
@endif
                    <button id="resetFilters" class="btn btn-outline-secondary">
                        <i class="ri-refresh-line me-1"></i>Reset Filters
                    </button>
                </div>
            </div>
            <input type="hidden" id="has_image_filter" value="">
	    <input type="hidden" id="nacta_only_filter" value="">
        </div>
    </div>

<div id="cnicNotFoundAlert" class="alert alert-warning d-none mb-4" role="alert">
    <i class="ri-alert-line me-2"></i>
    <strong>CNIC not found (<span id="cnicNotFoundCount"></span>):</strong> <span id="cnicNotFoundList"></span>
</div>


    <div class="card">
        <div class="card-datatable">
            <table class="datatables-igg-data table">
                <thead class="table-light">
                    <tr>
                        
                        <th>Family ID</th>
                        <th>Family Head</th>
                        <th>Head CNIC</th>
                        <th>Beneficiary Name</th>
                        <th>CNIC</th>
                        <th>Contact No</th>
                        <th>District</th>
                        <th>Tehsil</th>
                        <th>UC</th>
                        <th>Village</th>
                        <th>Poverty Category</th>
                        <th>Trade</th>
                        <th>Amount</th>
                        <th>Account No</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection