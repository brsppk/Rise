/**
 * Page User List
 */

'use strict';

// Datatable (js)
document.addEventListener('DOMContentLoaded', function (e) {
  let borderColor, bodyBg, headingColor;

  borderColor = config.colors.borderColor;
  bodyBg = config.colors.bodyBg;
  headingColor = config.colors.headingColor;

  // Variable declaration for table
  const dt_user_table = document.querySelector('.datatables-users'),
    userView = baseUrl + 'app/user/view/account',
    statusObj = {
      1: { title: 'Pending', class: 'bg-label-warning' },
      2: { title: 'Active', class: 'bg-label-success' },
      3: { title: 'Inactive', class: 'bg-label-secondary' }
    };
  var select2 = $('.select2');

  if (select2.length) {
    var $this = select2;
    select2Focus($this);
    $this.select2({
      placeholder: 'Select Country',
      dropdownParent: $this.parent()
    });
  }

// Locations DataTable
const dtLocationTable = document.querySelector('.datatables-locations');

if (dtLocationTable) {

    fetch('/get-locations')
        .then(response => response.json())
        .then(data => {
            console.log('Locations data:', data);
        });



    window.dt_locations = new DataTable(dtLocationTable, {
        ajax: {
            url: '/get-locations',
            type: 'GET',
            dataSrc: 'data'
        },
        columns: [
            { data: 'no' },
            { data: 'id' },
            { data: 'district' },
            { data: 'tehsil' },
            { data: 'uc' },
            { data: 'village' },
            { data: 'id' }
        ],
        columnDefs: [
            {
                targets: 0,
                render: function(data, type, full) {
                    return '<span class="fw-medium">' + full.id + '</span>';
                }
            },
            {
                targets: 1,
                render: function(data, type, full) {
                    return '<span>' + (full.district || '-') + '</span>';
                }
            },
            {
                targets: 2,
                render: function(data, type, full) {
                    return '<span>' + (full.tehsil || '-') + '</span>';
                }
            },
            {
                targets: 3,
                render: function(data, type, full) {
                    return '<span>' + (full.uc || '-') + '</span>';
                }
            },
            {
                targets: 4,
                render: function(data, type, full) {
                    return '<span>' + (full.village || '-') + '</span>';
                }
            },
            {
                targets: -1,
                title: 'Actions',
                searchable: false,
                orderable: false,
                render: function(data, type, full) {
                    return `
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-icon btn-text-secondary rounded-pill edit-location"
                                    data-id="${full.id}"
                                    data-district="${full.district || ''}"
                                    data-tehsil="${full.tehsil || ''}"
                                    data-uc="${full.uc || ''}"
                                    data-village="${full.village || ''}">
                                <i class="icon-base ri ri-pencil-line icon-18px"></i>
                            </button>
                            <button class="btn btn-sm btn-icon btn-text-secondary rounded-pill delete-location"
                                    data-id="${full.id}"
                                    data-name="${full.district || full.tehsil || full.uc || full.village}">
                                <i class="icon-base ri ri-delete-bin-7-line icon-18px"></i>
                            </button>
                        </div>
                    `;
                }
            }
        ],
        order: [[1, 'asc']]
    });
}

  // Filter form control to default size
  // ? setTimeout used for user-list table initialization
  setTimeout(() => {
    const elementsToModify = [
      { selector: '.dt-buttons .btn', classToRemove: 'btn-secondary' },
      { selector: '.dt-length .form-select', classToAdd: 'ms-0' },
      { selector: '.dt-length', classToAdd: 'mb-md-4 mb-0' },
      {
        selector: '.dt-layout-end',
        classToRemove: 'justify-content-between',
        classToAdd: 'd-flex gap-md-4 justify-content-md-between justify-content-center gap-md-2 flex-wrap mt-0'
      },
      { selector: '.dt-layout-start', classToAdd: 'mt-md-0 mt-5' },
      {
        selector: '.dt-layout-start .dt-buttons',
        classToAdd: 'd-md-flex d-block gap-4 justify-content-center'
      },
      {
        selector: '.dt-layout-end .dt-buttons',
        classToAdd: 'd-md-flex d-block gap-4 mb-md-0 mb-5 justify-content-center'
      },
      { selector: '.dt-layout-table', classToRemove: 'row mt-2' },
      { selector: '.dt-layout-full', classToRemove: 'col-md col-12' },
      { selector: '.dt-layout-full .table', classToAdd: 'table-responsive' }
    ];

    // Delete record
    elementsToModify.forEach(({ selector, classToRemove, classToAdd }) => {
      document.querySelectorAll(selector).forEach(element => {
        if (classToRemove) {
          classToRemove.split(' ').forEach(className => element.classList.remove(className));
        }
        if (classToAdd) {
          classToAdd.split(' ').forEach(className => element.classList.add(className));
        }
      });
    });
  }, 100);

  // Validation & Phone mask
  const phoneMaskList = document.querySelectorAll('.phone-mask'),
    addNewUserForm = document.getElementById('addNewUserForm');

  // Phone Number
  if (phoneMaskList) {
    phoneMaskList.forEach(function (phoneMask) {
      phoneMask.addEventListener('input', event => {
        const cleanValue = event.target.value.replace(/\D/g, '');
        phoneMask.value = formatGeneral(cleanValue, {
          blocks: [3, 3, 4],
          delimiters: [' ', ' ']
        });
      });
      registerCursorTracker({
        input: phoneMask,
        delimiter: ' '
      });
    });
  }
  // Add New User Form Validation
  const fv = FormValidation.formValidation(addNewUserForm, {
    fields: {
      userFullname: {
        validators: {
          notEmpty: {
            message: 'Please enter fullname '
          }
        }
      },
      userEmail: {
        validators: {
          notEmpty: {
            message: 'Please enter your email'
          },
          emailAddress: {
            message: 'The value is not a valid email address'
          }
        }
      }
    },
    plugins: {
      trigger: new FormValidation.plugins.Trigger(),
      bootstrap5: new FormValidation.plugins.Bootstrap5({
        // Use this for enabling/changing valid/invalid class
        eleValidClass: '',
        rowSelector: function (field, ele) {
          // field is the field name & ele is the field element
          return '.form-control-validation';
        }
      }),
      submitButton: new FormValidation.plugins.SubmitButton(),
      // Submit the form when all fields are valid
      // defaultSubmit: new FormValidation.plugins.DefaultSubmit(),
      autoFocus: new FormValidation.plugins.AutoFocus()
    }
  });
});
