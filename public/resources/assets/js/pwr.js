/**
 * PWR Data - Dynamic Status Pages
 */

'use strict';

// Define updateStats function globally
function updateStats(stats) {
    if (document.getElementById('totalSubmissions')) {
        document.getElementById('totalSubmissions').textContent = stats.total_submissions || 0;
    }
    if (document.getElementById('totalDistricts')) {
        document.getElementById('totalDistricts').textContent = stats.total_districts || 0;
    }
    if (document.getElementById('totalTehsils')) {
        document.getElementById('totalTehsils').textContent = stats.total_tehsils || 0;
    }
    if (document.getElementById('totalUcs')) {
        document.getElementById('totalUcs').textContent = stats.total_ucs || 0;
    }
    if (document.getElementById('totalVillages')) {
        document.getElementById('totalVillages').textContent = stats.total_villages || 0;
    }
    if (document.getElementById('totalHouseholds')) {
        document.getElementById('totalHouseholds').textContent = stats.total_households || 0;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // ========== ADD THIS LINE - Get status from URL ==========
    const urlParams = new URLSearchParams(window.location.search);
    const status = urlParams.get('status') || 'pending';
    // =========================================================

    // Initialize DataTable
    const dtPWRTable = document.querySelector('.datatables-pwr-data');

    if (dtPWRTable) {
        window.dt_pwr = new DataTable(dtPWRTable, {
            // ========== CHANGE THIS LINE - Add ?status= ==========
            ajax: {
                url: '/get-pwr-data?status=' + status,
                type: 'GET',
                dataSrc: function(json) {
                    console.log('Data received:', json);
                    if (json.stats) {
                        updateStats(json.stats);
                    }
                    return json.data;
                },
                error: function(xhr, error, thrown) {
                    console.log('AJAX Error:', xhr);
                }
            },
            // =====================================================
            columns: [
                { data: 'id' },
                { data: 'district' },
                { data: 'tehsil' },
                { data: 'uc' },
                { data: 'village' },
                { data: 'household_name' },
                { data: 'contact_no' },
                { data: 'cnic' },
                { data: 'wealth_ranking' },
                { data: 'enumerator_name' },
                { data: 'status' },
                { data: 'id' }
            ],
            columnDefs: [
                {
                    className: 'control',
                    searchable: false,
                    orderable: false,
                    responsivePriority: 1,
                    targets: 0,
                    render: function() {
                        return '';
                    }
                },
                {
                    targets: 1,
                    responsivePriority: 2,
                },
                {
                    targets: 2,
                    responsivePriority: 3,
                },
                {
                    targets: 3,
                    responsivePriority: 4,
                },
                {
                    targets: 4,
                    responsivePriority: 5,
                },
                {
                    targets: 5,
                    responsivePriority: 6,
                },
                {
                    targets: 6,
                    responsivePriority: 7,
                },
                {
                      targets: 7, // CNIC column
                      responsivePriority: 8,
                      render: function(data, type, full) {
                             if (full.is_duplicate) {
                                return '<span style="color: #dc3545; font-weight: bold; background-color: #ffebee; padding: 4px 8px; border-radius: 4px; display: inline-block;">' + (data || '-') + '</span>';
                            }
                            return '<span>' + (data || '-') + '</span>';
                      }
                },
                {
                    targets: 8,
                    responsivePriority: 9,
                    render: function(data, type, full) {
                        let rankClass = '';
                        let rankText = data || '-';
                        switch(data) {
                            case 'Ultra_Poor':
                                rankClass = 'bg-label-danger';
                                break;
                            case 'Vulnerale_Poor':
                                rankClass = 'bg-label-warning';
                                break;
                            case 'Transitory_Poor':
                                rankClass = 'bg-label-info';
                                break;
                            case 'Non_Poor':
                                rankClass = 'bg-label-success';
                                break;
                            default:
                                rankClass = 'bg-label-secondary';
                        }
                        return '<span class="badge ' + rankClass + '">' + rankText + '</span>';
                    }
                },
                {
                    targets: 9,
                    responsivePriority: 10,
                },
                {
                    targets: 10,
                    responsivePriority: 11,
                    render: function(data, type, full) {
                        let statusClass = '';
                        let statusText = '';
                        switch(data) {
                            case 'approved':
                                statusClass = 'bg-label-success';
                                statusText = 'Approved';
                                break;
                            case 'rejected':
                                statusClass = 'bg-label-danger';
                                statusText = 'Rejected';
                                break;
                            case 'archived':
                                statusClass = 'bg-label-secondary';
                                statusText = 'Archived';
                                break;
                            default:
                                statusClass = 'bg-label-warning';
                                statusText = 'Pending';
                        }
                        return '<span class="badge ' + statusClass + '">' + statusText + '</span>';
                    }
                },
                {
                    targets: -1,
                    title: 'Actions',
                    searchable: false,
                    orderable: false,
                    responsivePriority: 12,
                    render: function(data, type, full) {
                                return `
                          <div class="d-flex align-items-center">
                              <a href="/pwr/${full.id}" class="btn btn-sm btn-icon btn-text-secondary rounded-pill">
                                  <i class="icon-base ri ri-eye-line icon-18px"></i>
                              </a>
                          </div>
                      `;
                    }
                }
            ],
            order: [[1, 'asc']],
            layout: {
                topStart: {
                    rowClass: 'row m-2 my-0 mt-0 justify-content-between',
                    features: [
                        {
                            buttons: [
                                {
                                    extend: 'collection',
                                    className: 'btn btn-outline-secondary dropdown-toggle waves-effect',
                                    text: '<span class="d-flex align-items-center gap-2"><i class="icon-base ri ri-upload-2-line icon-16px me-sm-1"></i> <span class="d-none d-sm-inline-block">Export</span></span>',
                                    buttons: [
                                        {
                                            extend: 'print',
                                            text: `<span class="d-flex align-items-center"><i class="icon-base ri ri-printer-line me-1"></i>Print</span>`,
                                            className: 'dropdown-item',
                                            exportOptions: {
                                                columns: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10],
                                                format: {
                                                    body: function(inner, coldex, rowdex) {
                                                        if (inner.length <= 0) return inner;
                                                        const el = new DOMParser().parseFromString(inner, 'text/html').body.childNodes;
                                                        let result = '';
                                                        el.forEach(item => {
                                                            if (item.classList && item.classList.contains('user-name')) {
                                                                result += item.lastChild.firstChild.textContent;
                                                            } else {
                                                                result += item.textContent || item.innerText || '';
                                                            }
                                                        });
                                                        return result;
                                                    }
                                                }
                                            },
                                            customize: function(win) {
                                                win.document.body.style.color = config.colors.headingColor;
                                                win.document.body.style.borderColor = config.colors.borderColor;
                                                win.document.body.style.backgroundColor = config.colors.bodyBg;
                                                const table = win.document.body.querySelector('table');
                                                table.classList.add('compact');
                                                table.style.color = 'inherit';
                                                table.style.borderColor = 'inherit';
                                                table.style.backgroundColor = 'inherit';
                                            }
                                        },
                                        {
                                            extend: 'csv',
                                            text: `<span class="d-flex align-items-center"><i class="icon-base ri ri-file-text-line me-1"></i>Csv</span>`,
                                            className: 'dropdown-item',
                                            exportOptions: {
                                                columns: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10]
                                            }
                                        },
                                        {
                                            extend: 'excel',
                                            text: `<span class="d-flex align-items-center"><i class="icon-base ri ri-file-excel-line me-1"></i>Excel</span>`,
                                            className: 'dropdown-item',
                                            exportOptions: {
                                                columns: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10]
                                            }
                                        },
                                        {
                                            extend: 'pdf',
                                            text: `<span class="d-flex align-items-center"><i class="icon-base ri ri-file-pdf-line me-1"></i>Pdf</span>`,
                                            className: 'dropdown-item',
					    pageSize: 'A4',
				            orientation: 'landscape', 
                                            exportOptions: {
                                                columns: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10]
                                            }
                                        },
                                        {
                                            extend: 'copy',
                                            text: `<i class="icon-base ri ri-file-copy-line me-1"></i>Copy`,
                                            className: 'dropdown-item',
                                            exportOptions: {
                                                columns: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10]
                                            }
                                        }
                                    ]
                                }
                            ]
                        }
                    ]
                },
                topEnd: {
                    features: [
                        {
                            search: {
                                placeholder: 'Search PWR Data...',
                                text: '_INPUT_'
                            }
                        },
                        {
                            buttons: window.userRole === 'Admin' ? [
                                {
                                    text: '<i class="ri-refresh-line"></i> Sync Data',
                                    className: 'btn btn-primary',
                                    action: function() {
                                        syncData();
                                    }
                                }
                            ] : []
                        }
                    ]
                },
                bottomStart: {
                    rowClass: 'row mx-3 justify-content-between',
                    features: ['info']
                },
                bottomEnd: 'paging'
            },
            language: {
                paginate: {
                    next: '<i class="icon-base ri ri-arrow-right-s-line scaleX-n1-rtl icon-22px"></i>',
                    previous: '<i class="icon-base ri ri-arrow-left-s-line scaleX-n1-rtl icon-22px"></i>',
                    first: '<i class="icon-base ri ri-skip-back-mini-line scaleX-n1-rtl icon-22px"></i>',
                    last: '<i class="icon-base ri ri-skip-forward-mini-line scaleX-n1-rtl icon-22px"></i>'
                }
            },
            responsive: {
                details: {
                    display: DataTable.Responsive.display.modal({
                        header: function(row) {
                            var data = row.data();
                            return 'Details of ' + (data.household_name || 'Record');
                        }
                    }),
                    type: 'column',
                    renderer: function(api, rowIdx, columns) {
                        var data = $.map(columns, function(col, i) {
                            return col.title !== '' ?
                                '<tr data-dt-row="' + col.rowIndex + '" data-dt-column="' + col.columnIndex + '">' +
                                    '<td>' + col.title + ':' + '</td>' +
                                    '<td>' + col.data + '</td>' +
                                '<tr>' :
                                '';
                        }).join('');

                        return data ?
                            $('<table class="table"/><tbody />').append(data) :
                            false;
                    }
                }
            }
        });
    }

    // Sync Data Function
    function syncData() {
        Swal.fire({
            title: 'Sync Data',
            text: 'Are you sure you want to sync data from ODK?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, sync it!'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Syncing...',
                    text: 'Please wait while data is being synced',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                fetch('/pwr/sync', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Success!', data.message, 'success');
                        window.dt_pwr.ajax.reload();
                    } else {
                        Swal.fire('Error!', data.message, 'error');
                    }
                })
                .catch(error => {
                    Swal.fire('Error!', 'Network error. Please try again.', 'error');
                });
            }
        });
    }

    function loadFilterOptions() {
        // ========== CHANGE THIS LINE - Add ?status= ==========
        fetch('/get-pwr-filter-options?status=' + status)
            .then(response => response.json())
            .then(data => {
                const districtSelect = document.getElementById('filter_district');
                districtSelect.innerHTML = '<option value="">All Districts</option>';
                for (const [id, name] of Object.entries(data.districts)) {
                    districtSelect.innerHTML += `<option value="${name}">${name}</option>`;
                }

                const wealthSelect = document.getElementById('filter_wealth_ranking');
                wealthSelect.innerHTML = '<option value="">All Wealth Rankings</option>';
                data.wealth_rankings.forEach(ranking => {
                    if (ranking) {
                        wealthSelect.innerHTML += `<option value="${ranking}">${ranking}</option>`;
                    }
                });
            })
            .catch(error => {
                console.error('Error loading filters:', error);
            });
        // ======================================================
    }

    // Filters
    $('#filter_district').on('change', function() {
        const district = $(this).val();
        if (window.dt_pwr) {
            window.dt_pwr.column(1).search(district).draw();
        }
    });

    $('#filter_wealth_ranking').on('change', function() {
        const ranking = $(this).val();
        if (window.dt_pwr) {
            window.dt_pwr.column(8).search(ranking).draw();
        }
    });

    $('#resetFilters').on('click', function() {
        $('#filter_district').val('');
        $('#filter_wealth_ranking').val('');
        if (window.dt_pwr) {
            window.dt_pwr.columns().search('').draw();
        }
    });

    loadFilterOptions();
});
