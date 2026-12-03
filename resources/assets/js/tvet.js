import 'datatables.net-bs5';
import 'datatables.net-responsive-bs5';
import Swal from 'sweetalert2';

const tvetIndexTable = document.querySelector('.datatables-tvet-data');

function populateSelect(select, items, placeholder, selectedValue = '') {
  if (!select) return;
  select.innerHTML = `<option value="">${placeholder}</option>`;

  items.forEach(item => {
    const option = document.createElement('option');
    option.value = item.id || item.value;
    option.textContent = item.name || item.label || item.text;
    if (String(option.value) === String(selectedValue)) {
      option.selected = true;
    }
    select.appendChild(option);
  });
}

function fetchTvetFilterOptions() {
  const districtSelect = document.getElementById('filter_district');
  const statusSelect = document.getElementById('filter_status');

  if (!districtSelect && !statusSelect) {
    return Promise.resolve();
  }

  return fetch('/get-tvet-filter-options')
    .then(response => response.json())
    .then(data => {
      if (districtSelect) {
        populateSelect(districtSelect, data.districts || [], 'All Districts', getQueryParam('district'));
      }
      if (statusSelect) {
        populateSelect(
          statusSelect,
          data.statuses || [],
          'All Status',
          window.tvetStatus || getQueryParam('status') || 'forwarded'
        );
      }
    })
    .catch(error => {
      console.error('Failed to fetch TVET filter options:', error);
    });
}

function getQueryParam(name) {
  const url = new URL(window.location.href);
  return url.searchParams.get(name);
}

function buildQueryParams() {
  return {
    district_id: document.getElementById('filter_district')?.value || '',
    tehsil_id: document.getElementById('filter_tehsil')?.value || '',
    uc_id: document.getElementById('filter_uc')?.value || '',
    status: document.getElementById('filter_status')?.value || window.tvetStatus || 'forwarded',
    search: document.getElementById('search_text')?.value || '',
    has_all_documents: document.getElementById('has_all_documents_filter')?.value || '',
    nacta_only: document.getElementById('nacta_only_filter')?.value || ''
  };
}

function initializeFilters() {
  const districtFilter = document.getElementById('filter_district');
  const tehsilFilter = document.getElementById('filter_tehsil');
  const ucFilter = document.getElementById('filter_uc');
  const statusFilter = document.getElementById('filter_status');
  const searchText = document.getElementById('search_text');
  const resetButton = document.getElementById('resetFilters');
  const filterCompleteDocsButton = document.getElementById('filterCompleteDocs');
  const showAllRecordsButton = document.getElementById('showAllRecords');
  const hasAllDocumentsInput = document.getElementById('has_all_documents_filter');
  const nactaButton = document.getElementById('filterNacta');
  const nactaInput = document.getElementById('nacta_only_filter');

  const setNactaButton = active => {
    if (nactaInput) nactaInput.value = active ? '1' : '';
    nactaButton?.classList.toggle('btn-danger', active);
    nactaButton?.classList.toggle('active', active);
    nactaButton?.classList.toggle('btn-outline-danger', !active);
  };

  if (!districtFilter && !statusFilter && !searchText) {
    return;
  }

  const onChange = () => {
    if (window.dt_tvet) {
      window.dt_tvet.ajax.reload();
    }
  };

  [districtFilter, tehsilFilter, ucFilter, statusFilter].forEach(select => {
    if (select) {
      select.addEventListener('change', onChange);
    }
  });

  if (searchText) {
    searchText.addEventListener('keypress', event => {
      if (event.key === 'Enter') {
        onChange();
      }
    });
  }

  if (filterCompleteDocsButton && hasAllDocumentsInput) {
    filterCompleteDocsButton.addEventListener('click', () => {
      hasAllDocumentsInput.value = '1';
      filterCompleteDocsButton.classList.remove('btn-outline-success');
      filterCompleteDocsButton.classList.add('btn-success', 'active');
      showAllRecordsButton?.classList.remove('btn-primary', 'active');
      showAllRecordsButton?.classList.add('btn-outline-primary');
      onChange();
    });
  }

  if (showAllRecordsButton && hasAllDocumentsInput) {
    showAllRecordsButton.addEventListener('click', () => {
      hasAllDocumentsInput.value = '';
      showAllRecordsButton.classList.remove('btn-outline-primary');
      showAllRecordsButton.classList.add('btn-primary', 'active');
      filterCompleteDocsButton?.classList.remove('btn-success', 'active');
      filterCompleteDocsButton?.classList.add('btn-outline-success');
      onChange();
    });
  }

  if (nactaButton && nactaInput) {
    nactaButton.addEventListener('click', () => {
      setNactaButton(!nactaInput.value);
      onChange();
    });
  }

  if (resetButton) {
    resetButton.addEventListener('click', () => {
      if (districtFilter) districtFilter.value = '';
      if (tehsilFilter) tehsilFilter.value = '';
      if (ucFilter) ucFilter.value = '';
      if (statusFilter) statusFilter.value = 'all';
      if (searchText) searchText.value = '';
      if (hasAllDocumentsInput) hasAllDocumentsInput.value = '';
      setNactaButton(false);
      filterCompleteDocsButton?.classList.remove('btn-success', 'active');
      filterCompleteDocsButton?.classList.add('btn-outline-success');
      showAllRecordsButton?.classList.remove('btn-primary', 'active');
      showAllRecordsButton?.classList.add('btn-outline-primary');
      onChange();
    });
  }
}

function getEndpoint(type, parentId) {
  const endpoints = {
    tehsil: `/get-tvet-tehsils/${parentId}`,
    uc: `/get-tvet-ucs/${parentId}`,
    village: `/get-tvet-villages/${parentId}`
  };

  return endpoints[type];
}

function loadLocationOptions(type, parentId, select, placeholder, selectedValue = '') {
  if (!select) return Promise.resolve();
  if (!parentId) {
    select.innerHTML = `<option value="">${placeholder}</option>`;
    return Promise.resolve();
  }

  return fetch(getEndpoint(type, parentId))
    .then(response => response.json())
    .then(data => {
      populateSelect(select, data || [], placeholder, selectedValue);
    })
    .catch(error => {
      console.error(`Failed to load ${type} options:`, error);
      select.innerHTML = `<option value="">${placeholder}</option>`;
    });
}

function initializeLocationSelectors() {
  const districtSelect = document.getElementById('district_id');
  const tehsilSelect = document.getElementById('tehsil_id');
  const ucSelect = document.getElementById('uc_id');
  const villageSelect = document.getElementById('village_id');

  const filterDistrict = document.getElementById('filter_district');
  const filterTehsil = document.getElementById('filter_tehsil');
  const filterUc = document.getElementById('filter_uc');

  if (filterDistrict) {
    filterDistrict.addEventListener('change', () => {
      loadLocationOptions('tehsil', filterDistrict.value, filterTehsil, 'All Tehsils');
    });
  }

  if (filterTehsil) {
    filterTehsil.addEventListener('change', () => {
      loadLocationOptions('uc', filterTehsil.value, filterUc, 'All UCs');
    });
  }

  if (districtSelect && tehsilSelect) {
    const selectedTehsil = tehsilSelect.dataset.selected || '';
    const selectedUc = ucSelect?.dataset.selected || '';
    const selectedVillage = villageSelect?.dataset.selected || '';

    districtSelect.addEventListener('change', () => {
      loadLocationOptions('tehsil', districtSelect.value, tehsilSelect, 'Select Tehsil');
      ucSelect && (ucSelect.innerHTML = '<option value="">Select UC</option>');
      villageSelect && (villageSelect.innerHTML = '<option value="">Select Village</option>');
    });

    tehsilSelect.addEventListener('change', () => {
      loadLocationOptions('uc', tehsilSelect.value, ucSelect, 'Select UC');
      villageSelect && (villageSelect.innerHTML = '<option value="">Select Village</option>');
    });

    ucSelect?.addEventListener('change', () => {
      loadLocationOptions('village', ucSelect.value, villageSelect, 'Select Village');
    });

    if (districtSelect.value) {
      loadLocationOptions('tehsil', districtSelect.value, tehsilSelect, 'Select Tehsil', selectedTehsil).then(() => {
        if (tehsilSelect.value) {
          loadLocationOptions('uc', tehsilSelect.value, ucSelect, 'Select UC', selectedUc).then(() => {
            if (ucSelect?.value) {
              loadLocationOptions('village', ucSelect.value, villageSelect, 'Select Village', selectedVillage);
            }
          });
        }
      });
    }
  }
}

function initializeFormControls() {
  const postPlan = document.getElementById('post_training_plan');
  const completedTvetYes = document.getElementById('completed_tvet_course_yes');
  const completedTvetNo = document.getElementById('completed_tvet_course_no');

  const togglePlanSections = () => {
    const value = postPlan ? postPlan.value : '';
    document.querySelectorAll('.plan-dependent').forEach(section => section.classList.add('d-none'));
    if (value === 'employment') {
      document.querySelectorAll('.employment-only').forEach(section => section.classList.remove('d-none'));
    }
    if (value === 'self_employment') {
      document.querySelectorAll('.self-employment-only').forEach(section => section.classList.remove('d-none'));
    }
    if (value === 'business') {
      document.querySelectorAll('.business-only').forEach(section => section.classList.remove('d-none'));
    }
  };

  const toggleCourseOrganization = () => {
    const value = document.querySelector('input[name="completed_tvet_course"]:checked')?.value;
    const courseSection = document.querySelector('.course-organization');
    courseSection?.classList.toggle('d-none', value !== '1');
  };

  postPlan?.addEventListener('change', togglePlanSections);
  completedTvetYes?.addEventListener('change', toggleCourseOrganization);
  completedTvetNo?.addEventListener('change', toggleCourseOrganization);
  togglePlanSections();
  toggleCourseOrganization();
}

function initializeTvetTable() {
  if (!tvetIndexTable) {
    return;
  }

  window.dt_tvet = new DataTable(tvetIndexTable, {
    responsive: true,
    serverSide: false,
    autoWidth: false,
    pageLength: 10,
    ajax: {
      url: '/get-tvet-data',
      type: 'GET',
      data: function () {
        return buildQueryParams();
      },
      dataSrc: function (json) {
        return json.data || [];
      }
    },
    columns: [
      { data: 'tvet_number' },
      { data: 'full_name' },
      { data: 'cnic' },
      { data: 'district' },
      { data: 'tehsil' },
      { data: 'uc' },
      { data: 'status' },
      { data: 'created_by' },
      { data: 'completion_status', orderable: false },
      { data: 'actions', orderable: false, searchable: false }
    ],
    createdRow: function (row, data) {
      if (data.is_nacta) {
        row.classList.add('nacta-row');
      }
    },
    columnDefs: [
      {
        targets: 1, // Full Name - NACTA badge
        render: function (data, type, full) {
          if (type !== 'display' || !full.is_nacta) return data;
          return (
            (data || '') +
            ' <span class="badge bg-danger ms-1" title="Currently on NACTA list"><i class="icon-base ri ri-alert-fill me-1"></i>NACTA</span>'
          );
        }
      },
      {
        targets: 6,
        render: function (data) {
          const labels = {
            draft: 'bg-label-secondary',
            pending: 'bg-label-warning',
            forwarded: 'bg-label-info',
            under_review: 'bg-label-warning',
            approved: 'bg-label-success',
            rejected: 'bg-label-danger'
          };
          const label = labels[data] || 'bg-label-secondary';
          return `<span class="badge ${label}">${data ? data.charAt(0).toUpperCase() + data.slice(1).replace('_', ' ') : 'N/A'}</span>`;
        }
      },
      {
        targets: 9,
        render: function (data) {
          return data || '';
        }
      }
    ],
    order: [[0, 'desc']]
  });
}

function initialize() {
  fetchTvetFilterOptions().then(() => {
    initializeFilters();
    initializeFormControls();
    initializeLocationSelectors();
    initializeTvetTable();
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initialize);
} else {
  initialize();
}
