'use strict';

function populateSelect(select, items, placeholder) {
  if (!select) return;
  select.innerHTML = `<option value="">${placeholder}</option>`;

  items.forEach(item => {
    const option = document.createElement('option');
    option.value = item.id || item.value;
    option.textContent = item.name || item.label || item.text;
    select.appendChild(option);
  });
}

function getInitialStatus() {
  const urlParams = new URLSearchParams(window.location.search);
  return urlParams.get('status') || 'forwarded';
}

function fetchLipFilters() {
  const districtSelect = document.getElementById('filter_district');
  const statusSelect = document.getElementById('filter_status');
  const initialStatus = getInitialStatus();

  if (!districtSelect && !statusSelect) {
    return Promise.resolve();
  }

  return fetch('/get-lip-filter-options')
    .then(response => response.json())
    .then(data => {
      if (districtSelect) {
        populateSelect(districtSelect, data.districts || [], 'All Districts');
      }
      if (statusSelect) {
        populateSelect(statusSelect, data.statuses || [], 'All Status');
        statusSelect.value = initialStatus;
      }
    })
    .catch(err => {
      console.error('Failed to fetch filters:', err);
    });
}

function initLipDataTable() {
  const table = document.querySelector('.datatables-lip-data');
  if (!table) return;

  const status = window.lipStatus || 'all';

  // Update header based on status
  const ths = table.querySelectorAll('thead th');
  if (ths[7]) {
    ths[7].textContent = status === 'approved' ? 'Approved By' : 'Created By';
  }

  window.dt_lip = new DataTable(table, {
    ajax: {
      url: '/get-lip-data',
      type: 'GET',
      data: function () {
        return {
          district_id: document.getElementById('filter_district')?.value || '',
          tehsil_id: document.getElementById('filter_tehsil')?.value || '',
          uc_id: document.getElementById('filter_uc')?.value || '',
          status: document.getElementById('filter_status')?.value || status,
          search: document.getElementById('search_text')?.value || ''
        };
      },
      dataSrc: function (json) {
        return json.data || [];
      }
    },
    columns: [
      { data: 'lip_number' },
      { data: 'full_name' },
      { data: 'cnic' },
      { data: 'district' },
      { data: 'tehsil' },
      { data: 'uc' },
      { data: 'status' },
      { data: status === 'approved' ? 'approver_name' : 'creator_name' },
      { data: 'business_name' },
      { data: 'id' }
    ],
    columnDefs: [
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
          return `<span class="badge ${label}">${data ? data.charAt(0).toUpperCase() + data.slice(1) : 'N/A'}</span>`;
        }
      },
      {
        targets: 7,
        render: function (data) {
          return data || 'N/A';
        }
      },
      {
        targets: 8,
        render: function (data) {
          return data || 'N/A';
        }
      },
      {
        targets: 9,
        searchable: false,
        orderable: false,
        render: function (data) {
          return `<a href="/lip/${data}" class="btn btn-sm btn-icon btn-text-secondary rounded-pill"><i class="icon-base ri ri-eye-line icon-18px"></i></a>`;
        }
      }
    ],
    order: [[0, 'desc']]
  });
}

function reloadLipTable() {
  if (window.dt_lip) {
    window.dt_lip.ajax.reload();
  }
}

function onLipFiltersChanged() {
  ['filter_district', 'filter_tehsil', 'filter_uc', 'filter_status', 'search_text'].forEach(id => {
    const el = document.getElementById(id);
    if (el) {
      el.addEventListener('change', reloadLipTable);
      el.addEventListener('keyup', function (event) {
        if (event.key === 'Enter') {
          reloadLipTable();
        }
      });
    }
  });

  const resetButton = document.getElementById('resetFilters');
  if (resetButton) {
    resetButton.addEventListener('click', function () {
      document.getElementById('filter_district')?.value && (document.getElementById('filter_district').value = '');
      document.getElementById('filter_tehsil')?.value && (document.getElementById('filter_tehsil').value = '');
      document.getElementById('filter_uc')?.value && (document.getElementById('filter_uc').value = '');
      document.getElementById('filter_status')?.value && (document.getElementById('filter_status').value = 'all');
      document.getElementById('search_text')?.value && (document.getElementById('search_text').value = '');
      reloadLipTable();
    });
  }
}

function populateLocationOptions(select, type, parentId) {
  if (!select) return;
  const endpointMap = {
    tehsil: `/get-lip-tehsils/${parentId}`,
    uc: `/get-lip-ucs/${parentId}`,
    village: `/get-lip-villages/${parentId}`
  };

  fetch(endpointMap[type])
    .then(response => response.json())
    .then(data => {
      populateSelect(select, data || [], `All ${type.charAt(0).toUpperCase() + type.slice(1)}s`);
    })
    .catch(console.error);
}

function showLipFormAlert(type, content) {
  const alertContainer = document.getElementById('lip-form-alerts');
  if (!alertContainer) return;

  alertContainer.innerHTML = `
      <div class="alert alert-${type} alert-dismissible fade show" role="alert">
          ${content}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    `;
}

function serializeFormErrors(errors) {
  if (!errors) {
    return '';
  }

  if (typeof errors === 'string') {
    return `<li>${errors}</li>`;
  }

  if (Array.isArray(errors)) {
    return errors.map(err => `<li>${err}</li>`).join('');
  }

  if (typeof errors === 'object') {
    return Object.values(errors)
      .flat()
      .map(err => `<li>${err}</li>`)
      .join('');
  }

  return `<li>${String(errors)}</li>`;
}

function initLipLocationFilters() {
  const district = document.getElementById('filter_district');
  const tehsil = document.getElementById('filter_tehsil');
  const uc = document.getElementById('filter_uc');

  if (!district) {
    return;
  }

  district.addEventListener('change', function () {
    if (tehsil) {
      populateLocationOptions(tehsil, 'tehsil', district.value);
      if (uc) {
        uc.innerHTML = '<option value="">All UCs</option>';
      }
    }
    reloadLipTable();
  });

  if (tehsil) {
    tehsil.addEventListener('change', function () {
      if (uc) {
        populateLocationOptions(uc, 'uc', tehsil.value);
      }
      reloadLipTable();
    });
  }
}

function initLipCreatePage() {
  const cnicSearch = document.getElementById('lipCnicSearchButton');
  if (!cnicSearch) return;

  const cnicInput = document.getElementById('cnic_search');
  const resultContainer = document.getElementById('cnic-search-result');

  cnicSearch.addEventListener('click', function (event) {
    event.preventDefault();
    const cnic = cnicInput.value.trim();

    if (!cnic) {
      resultContainer.innerHTML = '<div class="alert alert-warning">Please enter a CNIC first.</div>';
      return;
    }

    fetch('/lip/search-cnic', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      body: JSON.stringify({ cnic })
    })
      .then(response => {
        if (!response.ok) {
          return response.json().then(err => Promise.reject(err));
        }
        return response.json();
      })
      .then(data => {
        const source = data.source || 'pwr';
        const msg =
          source === 'pwr'
            ? 'PWR data found and loaded.'
            : source === 'psc'
              ? 'PSC data found and loaded.'
              : 'Data loaded.';
        resultContainer.innerHTML = `<div class="alert alert-success">${msg}</div>`;

        document.getElementById('pwr_data_id').value = data.pwr_data_id || '';
        document.getElementById('psc_id').value = data.psc_id || '';
        document.getElementById('cnic').value = data.cnic || '';
        document.getElementById('full_name').value = data.full_name || '';
        const beneficiaryNameElement = document.getElementById('beneficiary_name');
        if (beneficiaryNameElement && !beneficiaryNameElement.value) {
          beneficiaryNameElement.value = data.full_name || '';
        }
        document.getElementById('contact_no').value = data.contact_no || '';
        document.getElementById('district_name').value = data.district_name || '';
        document.getElementById('district_id').value = data.district_id || '';
        document.getElementById('tehsil_name').value = data.tehsil_name || '';
        document.getElementById('tehsil_id').value = data.tehsil_id || '';
        document.getElementById('uc_name').value = data.uc_name || '';
        document.getElementById('uc_id').value = data.uc_id || '';
        document.getElementById('village_name').value = data.village_name || '';
        document.getElementById('village_id').value = data.village_id || '';

        if (data.psc) {
          document.getElementById('family_number').value = data.family_number || data.psc.family_number || '';
          document.getElementById('poverty_score').value = data.poverty_score ?? data.psc.score ?? '';
          document.getElementById('total_members').value = data.total_members ?? data.psc.total_members ?? '';
          document.getElementById('male_members').value = data.male_members ?? data.psc.male_members ?? '';
          document.getElementById('female_members').value = data.female_members ?? data.psc.female_members ?? '';
          document.getElementById('working_age_members').value =
            data.working_age_members ?? data.psc.working_age_members ?? '';

          if (!data.district_name && data.psc.district_name) {
            document.getElementById('district_name').value = data.psc.district_name;
            document.getElementById('district_id').value = data.psc.district_id || '';
          }
          if (!data.tehsil_name && data.psc.tehsil_name) {
            document.getElementById('tehsil_name').value = data.psc.tehsil_name;
            document.getElementById('tehsil_id').value = data.psc.tehsil_id || '';
          }
          if (!data.uc_name && data.psc.uc_name) {
            document.getElementById('uc_name').value = data.psc.uc_name;
            document.getElementById('uc_id').value = data.psc.uc_id || '';
          }
          if (!data.village_name && data.psc.village_name) {
            document.getElementById('village_name').value = data.psc.village_name;
            document.getElementById('village_id').value = data.psc.village_id || '';
          }
        }
      })
      .catch(error => {
        const message = error.error || 'Unable to locate CNIC. Please verify and try again.';
        resultContainer.innerHTML = `<div class="alert alert-danger">${message}</div>`;
      });
  });

  const lipForm = document.getElementById('lipForm');
  if (lipForm) {
    lipForm.addEventListener('submit', function (event) {
      event.preventDefault();

      if (!lipForm.checkValidity()) {
        showLipFormAlert('danger', 'Please fill in Age, Gender, Business Exists, and Business Name before saving.');
        lipForm.reportValidity();
        return;
      }

      // Check materials total validation
      const materialCostInputs = Array.from(document.querySelectorAll('[data-calc-target="material-total"]'));
      const totalMaterials = materialCostInputs.reduce((sum, input) => sum + (parseFloat(input.value) || 0), 0);

      if (totalMaterials > 150000) {
        showLipFormAlert(
          'danger',
          `<strong>Materials total exceeds the 150,000 limit!</strong> Current total: ${totalMaterials.toFixed(2)}. Please reduce the materials amount and try again.`
        );
        document.getElementById('materials-total').scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }

      const submitButton = lipForm.querySelector('button[type="submit"]');
      const originalText = submitButton ? submitButton.innerHTML : null;
      if (submitButton) {
        submitButton.disabled = true;
        submitButton.innerHTML = 'Saving...';
      }

      const formData = new FormData(lipForm);

      fetch(lipForm.action, {
        method: 'POST',
        headers: {
          Accept: 'application/json'
        },
        body: formData
      })
        .then(async response => {
          const data = await response.json().catch(() => null);

          if (!response.ok) {
            const message = data?.message || data?.error || 'Unable to save LIP. Please check the form and try again.';
            const errorList = data?.errors ? `<ul class="mb-0">${serializeFormErrors(data.errors)}</ul>` : '';
            showLipFormAlert('danger', `<strong>${message}</strong>${errorList}`);
            return;
          }

          const message = data?.message || 'LIP created successfully.';
          showLipFormAlert('success', message);
          setTimeout(() => {
            window.location.href = '/lip?status=forwarded';
          }, 1500);
        })
        .catch(error => {
          const message = error?.message || 'Unable to save LIP. Please try again.';
          showLipFormAlert('danger', message);
        })
        .finally(() => {
          if (submitButton) {
            submitButton.disabled = false;
            submitButton.innerHTML = originalText;
          }
        });
    });
  }
}

function createDynamicRow(type, index, html) {
  const row = document.createElement('div');
  row.className = 'dynamic-row row g-3 align-items-end mb-3';
  row.dataset.type = type;
  row.dataset.index = index;
  row.innerHTML = html;
  return row;
}

function renumberDynamicRows(container) {
  Array.from(container.querySelectorAll('.dynamic-row')).forEach((row, idx) => {
    row.dataset.index = idx;
    row.querySelectorAll('[data-name-template]').forEach(input => {
      input.name = input.dataset.nameTemplate.replace(/INDEX/g, idx);
    });
  });
}

function refreshFinancialSummary() {
  const incomeInputs = Array.from(document.querySelectorAll('[data-calc="earning-monthly"]'));
  const expenseInputs = Array.from(document.querySelectorAll('[data-calc="expense-monthly"]'));
  const materialCostInputs = Array.from(document.querySelectorAll('[data-calc-target="material-total"]'));
  const expectedIncome = parseFloat(document.getElementById('expected_income').value) || 0;

  const totalIncome = incomeInputs.reduce((sum, input) => sum + (parseFloat(input.value) || 0), 0);
  const totalExpenses = expenseInputs.reduce((sum, input) => sum + (parseFloat(input.value) || 0), 0);
  const totalMaterials = materialCostInputs.reduce((sum, input) => sum + (parseFloat(input.value) || 0), 0);

  document.getElementById('current_income_total').value = totalIncome.toFixed(2);
  document.getElementById('total_expenses').value = totalExpenses.toFixed(2);
  document.getElementById('total_income').value = (totalIncome + expectedIncome).toFixed(2);

  // Update materials total and validation
  const materialsTotal = document.getElementById('materials-total');
  const materialsMessage = document.getElementById('materials-message');
  if (materialsTotal) {
    materialsTotal.textContent = totalMaterials.toFixed(2);
    materialsTotal.style.color = totalMaterials > 150000 ? '#dc3545' : '#000';
  }
  if (materialsMessage) {
    if (totalMaterials > 150000) {
   materialsMessage.innerHTML = `<strong style="color: #dc3545;">&#9888; Materials total exceeds 150,000 limit! Current: ${totalMaterials.toFixed(2)}</strong>`;
      materialsMessage.classList.add('text-danger');
    } else if (totalMaterials > 140000) {
      materialsMessage.innerHTML = `<strong style="color: #ff9800;">&#9888; Materials total is close to limit (${totalMaterials.toFixed(2)} / 150,000)</strong>`;
      materialsMessage.style.color = '#ff9800';      

    } else {
      materialsMessage.innerHTML = `<small class="text-muted d-block">Total materials amount must not exceed 150,000.</small>`;
      materialsMessage.classList.remove('text-danger');
    }
  }
}

function createEarningRow(index, data = {}) {
  return createDynamicRow(
    'earning',
    index,
    `
        <div class="col-md-3">
            <label class="form-label">Person Name</label>
            <input type="text" class="form-control" data-name-template="earnings[INDEX][person_name]" value="${data.person_name || ''}" />
        </div>
        <div class="col-md-3">
            <label class="form-label">Source</label>
            <input type="text" class="form-control" data-name-template="earnings[INDEX][source]" value="${data.source || ''}" />
        </div>
        <div class="col-md-2">
            <label class="form-label">Monthly Amount</label>
            <input type="number" step="0.01" class="form-control" data-name-template="earnings[INDEX][monthly_amount]" data-calc="earning-monthly" value="${data.monthly_amount || ''}" />
        </div>
        <div class="col-md-2">
            <label class="form-label">Yearly Amount</label>
            <input type="number" step="0.01" class="form-control" data-name-template="earnings[INDEX][yearly_amount]" readonly value="${data.yearly_amount || ''}" data-calc-target="yearly_amount" />
        </div>
        <div class="col-md-2">
            <button type="button" class="btn btn-outline-danger remove-dynamic-row w-100">Remove</button>
        </div>
    `
  );
}

function createExpenseRow(index, data = {}) {
  return createDynamicRow(
    'expense',
    index,
    `
        <div class="col-md-5">
            <label class="form-label">Description</label>
            <input type="text" class="form-control" data-name-template="expenses[INDEX][description]" value="${data.description || ''}" />
        </div>
        <div class="col-md-2">
            <label class="form-label">Monthly Avg</label>
            <input type="number" step="0.01" class="form-control" data-name-template="expenses[INDEX][monthly_avg]" data-calc="expense-monthly" value="${data.monthly_avg || ''}" />
        </div>
        <div class="col-md-2">
            <label class="form-label">Yearly Avg</label>
            <input type="number" step="0.01" class="form-control" data-name-template="expenses[INDEX][yearly_avg]" readonly value="${data.yearly_avg || ''}" data-calc-target="yearly_avg" />
        </div>
        <div class="col-md-3">
            <button type="button" class="btn btn-outline-danger remove-dynamic-row w-100">Remove</button>
        </div>
    `
  );
}

function createMaterialRow(index, data = {}) {
  return createDynamicRow(
    'material',
    index,
    `
        <div class="col-md-2">
            <label class="form-label">Item No</label>
            <input type="text" class="form-control" data-name-template="materials[INDEX][item_no]" value="${data.item_no || ''}" />
        </div>
        <div class="col-md-3">
            <label class="form-label">Name / Detail</label>
            <input type="text" class="form-control" data-name-template="materials[INDEX][name_detail]" value="${data.name_detail || ''}" />
        </div>
        <div class="col-md-2">
            <label class="form-label">Quantity</label>
            <input type="number" step="0.01" class="form-control" data-name-template="materials[INDEX][quantity]" data-calc="material-quantity" value="${data.quantity || ''}" />
        </div>
        <div class="col-md-2">
            <label class="form-label">Unit Price</label>
            <input type="number" step="0.01" class="form-control" data-name-template="materials[INDEX][unit_price]" data-calc="material-unit" value="${data.unit_price || ''}" />
        </div>
        <div class="col-md-2">
            <label class="form-label">Total Cost</label>
            <input type="number" step="0.01" class="form-control" data-name-template="materials[INDEX][total_cost]" readonly value="${data.total_cost || ''}" data-calc-target="material-total" />
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-outline-danger remove-dynamic-row w-100">Remove</button>
        </div>
    `
  );
}

function createSkillRow(index, data = {}) {
  return createDynamicRow(
    'skill',
    index,
    `
        <div class="col-md-4">
            <label class="form-label">Name</label>
            <input type="text" class="form-control" data-name-template="skills[INDEX][name]" value="${data.name || ''}" />
        </div>
        <div class="col-md-4">
            <label class="form-label">Relation</label>
            <input type="text" class="form-control" data-name-template="skills[INDEX][relation]" value="${data.relation || ''}" />
        </div>
        <div class="col-md-3">
            <label class="form-label">Skill Name</label>
            <input type="text" class="form-control" data-name-template="skills[INDEX][skill_name]" value="${data.skill_name || ''}" />
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-outline-danger remove-dynamic-row w-100">Remove</button>
        </div>
    `
  );
}

function calculateRowValues(row) {
  if (!row) return;
  if (row.dataset.type === 'earning') {
    const monthly = parseFloat(row.querySelector('[data-calc="earning-monthly"]').value) || 0;
    const yearlyInput = row.querySelector('[data-calc-target="yearly_amount"]');
    yearlyInput.value = (monthly * 12).toFixed(2);
  }

  if (row.dataset.type === 'expense') {
    const monthly = parseFloat(row.querySelector('[data-calc="expense-monthly"]').value) || 0;
    const yearlyInput = row.querySelector('[data-calc-target="yearly_avg"]');
    yearlyInput.value = (monthly * 12).toFixed(2);
  }

  if (row.dataset.type === 'material') {
    const quantity = parseFloat(row.querySelector('[data-calc="material-quantity"]').value) || 0;
    const unit = parseFloat(row.querySelector('[data-calc="material-unit"]').value) || 0;
    const totalInput = row.querySelector('[data-calc-target="material-total"]');
    totalInput.value = (quantity * unit).toFixed(2);
  }
}

function initDynamicSection(containerId, addButtonId, createRowFn, addInitial = false) {
  const container = document.getElementById(containerId);
  const addButton = document.getElementById(addButtonId);
  if (!container) {
    console.warn(`Dynamic section container not found: ${containerId}`);
    return;
  }
  if (!addButton) {
    console.warn(`Dynamic section add button not found: ${addButtonId}`);
    return;
  }

  const addRow = (data = {}) => {
    const index = container.querySelectorAll('.dynamic-row').length;
    const row = createRowFn(index, data);
    container.appendChild(row);
    renumberDynamicRows(container);
  };

  addButton.addEventListener('click', function (event) {
    event.preventDefault();
    addRow();
  });

  container.addEventListener('click', function (event) {
    if (event.target.closest('.remove-dynamic-row')) {
      const row = event.target.closest('.dynamic-row');
      row?.remove();
      renumberDynamicRows(container);
      refreshFinancialSummary();
    }
  });

  container.addEventListener('input', function (event) {
    const row = event.target.closest('.dynamic-row');
    if (row) {
      calculateRowValues(row);
      refreshFinancialSummary();
    }
  });

  // Only add an initial empty row if requested (create page). Edit pages should pre-populate server rows.
  if (addInitial && container.querySelectorAll('.dynamic-row').length === 0) {
    addRow();
  }
}

function initializeCreateRepeaterSections() {
  initDynamicSection('earning-rows', 'add-earning-row', createEarningRow, true);
  initDynamicSection('expense-rows', 'add-expense-row', createExpenseRow, true);
  initDynamicSection('material-rows', 'add-material-row', createMaterialRow, true);
  initDynamicSection('skill-rows', 'add-skill-row', createSkillRow, true);
}

function initializeEditRepeaterSections() {
  initDynamicSection('earning-rows', 'add-earning-row', createEarningRow, false);
  initDynamicSection('expense-rows', 'add-expense-row', createExpenseRow, false);
  initDynamicSection('material-rows', 'add-material-row', createMaterialRow, false);
  initDynamicSection('skill-rows', 'add-skill-row', createSkillRow, false);
}

function initBusinessExistsToggle() {
  const yes = document.getElementById('business_exists_yes') || document.getElementById('edit_business_exists_yes');
  const no = document.getElementById('business_exists_no') || document.getElementById('edit_business_exists_no');
  const group = document.querySelector('.business-detail-group');

  const update = () => {
    const visible = yes ? yes.checked : false;
    group?.classList.toggle('d-none', !visible);
  };

  yes?.addEventListener('change', update);
  no?.addEventListener('change', update);
  update();
}

function initLipPage() {
  const initialStatus = getInitialStatus();
  const statusSelect = document.getElementById('filter_status');

  if (statusSelect) {
    statusSelect.value = initialStatus;
  }

  // Load filters first
  fetchLipFilters()
    .then(() => {
      // Then apply initial status filter if on the list page (not create page)
      if (statusSelect && initialStatus && initialStatus !== 'all') {
        statusSelect.value = initialStatus;
      }

      // Initialize DataTable after filters are loaded
      initLipDataTable();

      // Then set up filter change handlers
      onLipFiltersChanged();
      initLipLocationFilters();
    })
    .catch(() => {
      // Fallback: still init the table even if filter load fails
      initLipDataTable();
      onLipFiltersChanged();
      initLipLocationFilters();
    });

  initLipCreatePage();
  if (document.getElementById('lipForm')) {
    // Create page: initialize repeater sections with an initial empty row
    initializeCreateRepeaterSections();
  } else if (document.getElementById('editLipModal')) {
    // Edit modal present: initialize repeaters but do not add empty starter rows
    initializeEditRepeaterSections();
  }
  initBusinessExistsToggle();

  const expectedIncome = document.getElementById('expected_income');
  if (expectedIncome) {
    expectedIncome.addEventListener('input', refreshFinancialSummary);
  }
  window.__lipCreatePageInitialized = true;
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initLipPage);
} else {
  initLipPage();
}
