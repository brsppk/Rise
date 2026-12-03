/**
 * EDT Data - Dynamic Status Pages
 * One row per training. Columns match EDTController@getData.
 */

'use strict';

function updateStats(stats) {
  const elements = {
    totalSubmissions: stats.total_submissions || 0,
    totalParticipants: stats.total_participants || 0,
    totalDistricts: stats.total_districts || 0,
    totalTehsils: stats.total_tehsils || 0,
    totalUcs: stats.total_ucs || 0,
    totalVillages: stats.total_villages || 0
  };

  Object.entries(elements).forEach(([id, value]) => {
    const element = document.getElementById(id);
    if (element) element.textContent = value;
  });
}

function escapeRegex(value) {
  return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

document.addEventListener('DOMContentLoaded', function () {
  const urlParams = new URLSearchParams(window.location.search);
  const status = urlParams.get('status') || 'forwarded';
  const csrf = window.csrfToken || (document.querySelector('meta[name="csrf-token"]') || {}).content;

  const dtEDTTable = document.querySelector('.datatables-edt-data');
  let allRows = [];

  const $district = $('#filter_district');
  const $tehsil = $('#filter_tehsil');
  const $uc = $('#filter_uc');

  // ---------- Cascading filters (built from the rows already scoped to this user) ----------
  function fillSelect($select, label, values) {
    const current = $select.val();
    $select.empty().append(`<option value="">${label}</option>`);
    values.forEach(v => $select.append($('<option>').val(v).text(v)));
    if (current && values.includes(current)) $select.val(current);
  }

  function uniqueSorted(rows, key) {
    return [...new Set(rows.map(r => r[key]).filter(v => v && v !== 'N/A'))].sort((a, b) => a.localeCompare(b));
  }

  function rebuildFilterOptions() {
    const d = $district.val();
    const t = $tehsil.val();

    fillSelect($district, 'All Districts', uniqueSorted(allRows, 'district'));

    const tehsilRows = d ? allRows.filter(r => r.district === d) : allRows;
    fillSelect($tehsil, 'All Tehsils', uniqueSorted(tehsilRows, 'tehsil'));

    const ucRows = t ? tehsilRows.filter(r => r.tehsil === t) : tehsilRows;
    fillSelect($uc, 'All UCs', uniqueSorted(ucRows, 'uc'));
  }

  function applyFilters() {
    const exact = v => (v ? '^' + escapeRegex(v) + '$' : '');
    if (!window.dt_edt) return;
    window.dt_edt.column(1).search(exact($district.val()), true, false);
    window.dt_edt.column(2).search(exact($tehsil.val()), true, false);
    window.dt_edt.column(3).search(exact($uc.val()), true, false);
    window.dt_edt.draw();
  }

  $district.on('change', function () {
    $tehsil.val('');
    $uc.val('');
    rebuildFilterOptions();
    applyFilters();
  });

  $tehsil.on('change', function () {
    $uc.val('');
    rebuildFilterOptions();
    applyFilters();
  });

  $uc.on('change', applyFilters);

  $('#resetFilters').on('click', function () {
    $district.val('');
    $tehsil.val('');
    $uc.val('');
    rebuildFilterOptions();
    if (window.dt_edt) window.dt_edt.columns().search('').draw();
  });

  // ---------- DataTable ----------
  // 0 control | 1 district | 2 tehsil | 3 uc | 4 village | 5 venue | 6 start | 7 end
  // 8 participants | 9 ECRP name | 10 ECRP contact | 11 submitted | 12 status | 13 actions
  const exportColumns = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];

  if (dtEDTTable) {
    window.dt_edt = new DataTable(dtEDTTable, {
      ajax: {
        url: '/edt/get-data?status=' + status,
        type: 'GET',
        dataSrc: function (json) {
          if (json.stats) updateStats(json.stats);
          allRows = json.data || [];
          rebuildFilterOptions();
          return allRows;
        },
        error: function (xhr) {
          console.log('AJAX Error:', xhr);
        }
      },
      columns: [
        { data: 'id' }, // 0  control
        { data: 'district', defaultContent: 'N/A' }, // 1
        { data: 'tehsil', defaultContent: 'N/A' }, // 2
        { data: 'uc', defaultContent: 'N/A' }, // 3
        { data: 'village', defaultContent: 'N/A' }, // 4
        { data: 'training_venue', defaultContent: 'N/A' }, // 5
        { data: { _: 'training_start_date', sort: 'training_start_sort' }, defaultContent: 'N/A' }, // 6
        { data: { _: 'training_end_date', sort: 'training_end_sort' }, defaultContent: 'N/A' }, // 7
        { data: 'participants_count', defaultContent: '0' }, // 8
        { data: 'ecrp_name', defaultContent: 'N/A' }, // 9
        { data: 'ecrp_contact_no', defaultContent: 'N/A' }, // 10
        { data: { _: 'submitted_at', sort: 'submitted_sort' }, defaultContent: 'N/A' }, // 11
        { data: 'status', defaultContent: 'forwarded' }, // 12
        { data: 'id' } // 13 actions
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
        { targets: 1, responsivePriority: 2 },
        { targets: 2, responsivePriority: 5 },
        { targets: 3, responsivePriority: 6 },
        { targets: 4, responsivePriority: 3 },
        { targets: 5, responsivePriority: 9 },
        { targets: 6, responsivePriority: 7 },
        { targets: 7, responsivePriority: 8 },
        { targets: 8, responsivePriority: 4, className: 'text-center' },
        { targets: 9, responsivePriority: 10 },
        { targets: 10, responsivePriority: 11 },
        { targets: 11, responsivePriority: 12 },
        {
          targets: 12, // Status
          responsivePriority: 13,
          render: function (data) {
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
          targets: 13, // Actions
          title: 'Actions',
          searchable: false,
          orderable: false,
          responsivePriority: 14,
          render: function (data) {
            return `<div class="d-flex align-items-center">
                      <a href="/edt/${data}" class="btn btn-sm btn-icon btn-text-secondary rounded-pill">
                        <i class="icon-base ri ri-eye-line icon-18px"></i>
                      </a>
                    </div>`;
          }
        }
      ],
      order: [[11, 'desc']],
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
                    // Trainings + participants (server-side, one row per participant)
                    {
                      text: '<i class="icon-base ri ri-file-excel-2-line me-1"></i> Excel / CSV (with participants)',
                      action: () => exportWithParticipants()
                    },
                    // Table-only exports (trainings without participants)
                    ...['print', 'pdf', 'copy'].map(type => ({
                      extend: type,
                      exportOptions: { columns: exportColumns }
                    }))
                  ]
                }
              ]
            }
          ]
        },
        topEnd: {
          features: [
            { search: { placeholder: 'Search EDT Data...' } },
            {
              buttons: window.canSync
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
            header: row => {
              const d = row.data();
              return 'Details of ' + (d.village || d.district || 'Record');
            }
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
      }
    });
  }

  // ---------- Export trainings + participants ----------
  // Sends the ids of the rows currently shown (filters + search applied) so the file matches the table.
  function exportWithParticipants() {
    if (!window.dt_edt) return;

    const ids = window.dt_edt
      .rows({ search: 'applied' })
      .data()
      .toArray()
      .map(r => r.id);
    if (!ids.length) {
      Swal.fire('Nothing to export', 'No trainings match the current filters.', 'info');
      return;
    }

    Swal.fire({
      title: 'Preparing export...',
      text: 'Please wait',
      allowOutsideClick: false,
      didOpen: () => Swal.showLoading()
    });

    fetch('/edt/export', {
      method: 'POST',
      headers: {
        // json first: validation errors come back as 422 JSON instead of a redirect to the page
        Accept: 'application/json, text/csv',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf
      },
      body: JSON.stringify({ status, ids })
    })
      .then(async response => {
        if (!response.ok) {
          let message = 'Export failed (' + response.status + ')';
          try {
            const err = await response.json();
            if (err.errors) message = Object.values(err.errors).flat().join(' ');
            else if (err.message) message = err.message;
          } catch (e) {}
          throw new Error(message);
        }
        const type = response.headers.get('Content-Type') || '';
        if (!type.includes('csv')) throw new Error('Unexpected response from server (not a CSV file).');
        return response.blob();
      })
      .then(blob => {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'edt-' + status + '-with-participants-' + new Date().toISOString().slice(0, 10) + '.csv';
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
        Swal.close();
      })
      .catch(err => Swal.fire('Error!', err.message || 'Export failed.', 'error'));
  }

  // ---------- Sync ----------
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
      if (!result.isConfirmed) return;

      Swal.fire({
        title: 'Syncing...',
        text: 'Please wait',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
      });

      fetch('/edt/sync', {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf
        }
      })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            Swal.fire('Success!', data.message, 'success');
            window.dt_edt.ajax.reload();
          } else {
            Swal.fire('Error!', data.message || 'Sync failed.', 'error');
          }
        })
        .catch(() => {
          Swal.fire('Error!', 'Network error. Please try again.', 'error');
        });
    });
  }
});
