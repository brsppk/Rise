/**
 * PSC Data - Dynamic Status Pages
 */

'use strict';

function updateStats(stats) {
  const elements = {
    totalSubmissions: stats.total_submissions || 0,
    totalDistricts: stats.total_districts || 0,
    totalTehsils: stats.total_tehsils || 0,
    totalUcs: stats.total_ucs || 0,
    totalVillages: stats.total_villages || 0,
    totalHouseholds: stats.total_households || 0
  };

  Object.entries(elements).forEach(([id, value]) => {
    const element = document.getElementById(id);
    if (element) element.textContent = value;
  });
}

document.addEventListener('DOMContentLoaded', function () {
  const urlParams = new URLSearchParams(window.location.search);
  const status = urlParams.get('status') || 'forwarded';

  const dtPSCTable = document.querySelector('.datatables-psc-data');

  if (dtPSCTable) {
    window.dt_psc = new DataTable(dtPSCTable, {
      ajax: {
        url: '/psc/get-data?status=' + status,
        type: 'GET',
        dataSrc: function (json) {
          if (json.stats) updateStats(json.stats);
          return json.data;
        },
        error: function (xhr, error, thrown) {
          console.log('AJAX Error:', xhr);
        }
      },
      columns: [
        { data: 'id' }, // 0
        { data: 'district' }, // 1
        { data: 'tehsil' }, // 2
        { data: 'uc' }, // 3
        { data: 'village' }, // 4
        { data: 'beneficiary_name' }, // 5
        { data: 'contact_no' }, // 6
        { data: 'cnic_no' }, // 7
        { data: 'cnic_expiry' }, // 8
        { data: 'age' }, // 9
        { data: 'total_members' }, // 10
        { data: 'poverty_category' }, // 11 - Poverty Category
        { data: 'id' }, // 12 - HHID
        { data: 'status' }, // 13 - Status
        { data: 'dob' }, // 14 - Date of Birth
        { data: 'id' }, // 15 - Actions
        { data: 'has_igg' }, // 16 - IGG Flag (hidden)
	{ data: 'member_cnics' }
      ],
      columnDefs: [
        {
          className: 'control',
          searchable: false,
          orderable: false,
          responsivePriority: 1,
          targets: 0,
          render: function () {
            return '';
          }
        },
        {
          targets: 1,
          responsivePriority: 2
        },
        {
          targets: 2,
          responsivePriority: 3
        },
        {
          targets: 3,
          responsivePriority: 4
        },
        {
          targets: 4,
          responsivePriority: 5
        },
        {
          targets: 5, // Beneficiary Name - NACTA badge
          responsivePriority: 6,
          render: function (data, type, full) {
            if (type !== 'display' || !full.is_nacta) return data;
            const esc = v =>
              String(v || '').replace(
                /[&<>"']/g,
                c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]
              );
            const label = full.nacta_match === 'head' ? 'NACTA' : 'NACTA (family member)';
            const tip = 'Currently on NACTA list' + (full.nacta_names ? ': ' + full.nacta_names : '');
            return (
              (data || '') +
              ' <span class="badge bg-danger ms-1" title="' +
              esc(tip) +
              '"><i class="icon-base ri ri-alert-fill me-1"></i>' +
              label +
              '</span>'
            );
          }
        },
        {
          targets: 6,
          responsivePriority: 7
        },
        {
          targets: 7, // CNIC column
          responsivePriority: 8,
          render: function (data, type, full) {
            if (full.is_duplicate) {
              return (
                '<span style="color: #dc3545; font-weight: bold; background-color: #ffebee; padding: 4px 8px; border-radius: 4px; display: inline-block;">' +
                (data || '-') +
                '</span>'
              );
            }
            return '<span>' + (data || '-') + '</span>';
          }
        },
        {
          targets: 9, // Total Members column
          responsivePriority: 10
        },
        {
          targets: 11, // Poverty Category column
          title: 'Poverty Category',
          responsivePriority: 11,
          render: function (data, type, full) {
            let color = 'secondary';
            let icon = 'ri-information-line';

            if (data === 'Extreme Poverty' || data === 'Extreme_Poverty') {
              color = 'danger';
              icon = 'ri-alert-fill';
            } else if (data === 'Moderate Poverty' || data === 'Moderate_Poverty') {
              color = 'warning';
              icon = 'ri-error-warning-line';
            } else if (data === 'Vulnerable' || data === 'Vulnerable_Poverty') {
              color = 'info';
              icon = 'ri-arrow-up-down-line';
            } else if (data === 'Non-Poor' || data === 'Non_Poor') {
              color = 'success';
              icon = 'ri-check-circle-fill';
            }

            if (full.poverty_color) {
              color = full.poverty_color;
            }
            if (full.poverty_icon) {
              icon = full.poverty_icon;
            }

            return (
              '<span class="badge bg-label-' +
              color +
              '">' +
              '<i class="' +
              icon +
              ' me-1"></i>' +
              (data || 'N/A') +
              '</span>'
            );
          }
        },
        {
          targets: 12, // HHID column
          title: 'Family ID',
          responsivePriority: 14,
          render: function (data, type, full) {
            return data || '-';
          }
        },
        {
          targets: 13, // Status column
          title: 'Status',
          responsivePriority: 15,
          render: function (data, type, full) {
            let statusClass = 'bg-label-warning';
            let statusText = 'Forwarded';
            if (data === 'under_review') {
              statusClass = 'bg-label-danger';
              statusText = 'Under Review';
            } else if (data === 'approved') {
              statusClass = 'bg-label-success';
              statusText = 'Approved';
            }
            return '<span class="badge ' + statusClass + '">' + statusText + '</span>';
          }
        },
        {
          targets: 14,
          title: 'Date of Birth',
          responsivePriority: 16
        },
        {
          targets: 15, // Actions column
          title: 'Actions',
          searchable: false,
          orderable: false,
          responsivePriority: 17,
          render: function (data, type, full) {
            return `<div class="d-flex align-items-center">
                            <a href="/psc/${data}" class="btn btn-sm btn-icon btn-text-secondary rounded-pill">
                                <i class="icon-base ri ri-eye-line icon-18px"></i>
                            </a>
                        </div>`;
          }
        },


        {
          targets: 16, // has_igg column (hidden)
          visible: false,
          searchable: false
        },
        {
          targets: 17, // member_cnics column (hidden, search only)
          visible: false,
          searchable: true,
          orderable: false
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
                  buttons: ['print', 'csv', 'excel', 'pdf', 'copy']
                }
              ]
            }
          ]
        },
        topEnd: {
          features: [
            { search: { placeholder: 'Search PSC Data...' } },
            {
              buttons:
                window.userRole === 'Admin'
                  ? [
                      {
                        text: '<i class="ri-refresh-line"></i> Sync Data',
                        className: 'btn btn-primary',
                        action: () => syncData()
                      }
                    ]
                  : []
            }
          ]
        },
        bottomStart: { rowClass: 'row mx-3 justify-content-between', features: ['info'] },
        bottomEnd: 'paging'
      },
      responsive: {
        details: {
          display: DataTable.Responsive.display.modal({
            header: row => 'Details of ' + (row.data().beneficiary_name || 'Record')
          }),
          type: 'column',
          renderer: (api, rowIdx, columns) => {
            var data = $.map(columns, function (col) {
              return col.title !== ''
                ? `<tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}">
                                    <td>${col.title}:</td>
                                    <td>${col.data}</td>
                                </tr>`
                : '';
            }).join('');
            return data ? $('<table class="table"/><tbody />').append(data) : false;
          }
        }
      },
      drawCallback: function (settings) {
        const table = this.DataTable();
        table.rows({ page: 'current' }).every(function (index) {
          const data = this.data();

          if (data.has_igg === true || data.has_igg == 1 || data.has_igg == '1') {
            const row = this.node();
            row.setAttribute(
              'style',
              'background-color: #d4edda !important; border-left: 4px solid #28a745 !important;'
            );
            console.log('Highlighted IGG:', data.beneficiary_name);
          }

          // NACTA (currently listed) takes priority over IGG highlight
          this.node().classList.toggle('nacta-row', data.is_nacta === true || data.is_nacta == 1);
        });
      }
    });
  }

  function syncData() {
    Swal.fire({
      title: 'Sync Data',
      text: 'Are you sure you want to sync data from ODK?',
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#3085d6',
      cancelButtonColor: '#d33',
      confirmButtonText: 'Yes, sync it!'
    }).then(result => {
      if (result.isConfirmed) {
        Swal.fire({
          title: 'Syncing...',
          text: 'Please wait',
          allowOutsideClick: false,
          didOpen: () => Swal.showLoading()
        });
        fetch('/psc/sync', {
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
              window.dt_psc.ajax.reload();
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
    fetch('/psc/get-filter-options?status=' + status)
      .then(response => response.json())
      .then(data => {
        const districtSelect = document.getElementById('filter_district');
        districtSelect.innerHTML = '<option value="">All Districts</option>';
        for (const [id, name] of Object.entries(data.districts)) {
          districtSelect.innerHTML += `<option value="${name}">${name}</option>`;
        }
      })
      .catch(error => console.error('Error loading filters:', error));
  }

  // NACTA-only toggle (client-side; each row already carries is_nacta)
  let nactaOnly = false;
  DataTable.ext.search.push(function (settings, data, dataIndex) {
    if (!nactaOnly || settings.nTable !== dtPSCTable) return true;
    const row = settings.aoData[dataIndex]._aData;
    return row.is_nacta === true || row.is_nacta == 1;
  });

  function setNactaButton(active) {
    nactaOnly = active;
    $('#filterNacta').toggleClass('btn-danger active', active).toggleClass('btn-outline-danger', !active);
  }

  $('#filterNacta').on('click', function () {
    setNactaButton(!nactaOnly);
    if (window.dt_psc) window.dt_psc.draw();
  });

  // Filters
  $('#filter_district').on('change', function () {
    const district = $(this).val();
    if (window.dt_psc) window.dt_psc.column(1).search(district).draw();
  });

  $('#resetFilters').on('click', function () {
    $('#filter_district').val('');
    setNactaButton(false);
    if (window.dt_psc) window.dt_psc.columns().search('').draw();
  });

  loadFilterOptions();
});
