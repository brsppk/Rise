/**
 * App Access Roles - Complete Management (Roles + Users)
 */

'use strict';

document.addEventListener('DOMContentLoaded', function() {


  // ==================== ROLES MANAGEMENT ====================

  // Handle Add Role Form Submission
  const addRoleForm = document.getElementById('addRoleForm');
  if (addRoleForm) {
    addRoleForm.addEventListener('submit', function(e) {
      e.preventDefault();

      const selectedPermissions = [];
      document.querySelectorAll('#addRoleForm input[name="permissions[]"]:checked').forEach(cb => {
        selectedPermissions.push(cb.value);
      });

      const formData = {
        name: document.getElementById('role_name').value,
        permissions: selectedPermissions,
        _token: document.querySelector('meta[name="csrf-token"]').content
      };

      const submitBtn = this.querySelector('button[type="submit"]');
      const originalText = submitBtn.textContent;
      submitBtn.textContent = 'Saving...';
      submitBtn.disabled = true;



      fetch('/roles', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(formData)
      })
       .then(response => {
      // Check for permission errors
      if (response.status === 403) {
         Swal.fire({
      title: 'Access Denied!',
      text: 'You do not have permission to perform this action',
      icon: 'error',
      confirmButtonText: 'OK'
    });
    throw new Error('Permission denied');
      }
      if (response.status === 401) {
         Swal.fire({
      title: 'Login Required!',
      text: 'Please login to continue',
      icon: 'warning',
      confirmButtonText: 'OK'
    });
    throw new Error('Unauthorized');
      }
      return response.json();
    })
      .then(data => {
        if (data.success) {
             Swal.fire({
      title: 'Success!',
      text: 'Role created successfully!',
      icon: 'success',
      timer: 2000,
      showConfirmButton: false
    }).then(() => {
      location.reload();
    });

        } else if (data.errors) {
          let errorMsg = '';
          for (let key in data.errors) {
            errorMsg += data.errors[key][0] + '\n';
          }
          alert(errorMsg);
        } else {
        //  alert(data.message || 'Error creating role');
        }
      })
      .catch(error => {
        console.error('Error:', error);
      //  alert(error.message || 'Network error. Please try again.');
      })
      .finally(() => {
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
      });
    });
  }

  // Handle Edit Role - Populate Modal
  document.querySelectorAll('.role-edit-modal').forEach(button => {
    button.addEventListener('click', function() {
      const id = this.getAttribute('data-id');
      const name = this.getAttribute('data-name');

      document.getElementById('edit_role_id').value = id;
      document.getElementById('edit_role_name').value = name;

      // Get current role permissions
      fetch('/get-roles-list')
         .then(response => {
      // Check for permission errors
      if (response.status === 403) {
         Swal.fire({
      title: 'Access Denied!',
      text: 'You do not have permission to perform this action',
      icon: 'error',
      confirmButtonText: 'OK'
    });
    throw new Error('Permission denied');
      }
      if (response.status === 401) {
        Swal.fire({
      title: 'Access Denied!',
      text: 'Please login to continue',
      icon: 'error',
      confirmButtonText: 'OK'
    });
    throw new Error('Not authenticated');
      }
      return response.json();
    })
        .then(data => {
          const role = data.data.find(r => r.uuid == id);
          if (role && role.permissions) {
            document.querySelectorAll('#editRoleForm .permission-checkbox').forEach(cb => {
              cb.checked = role.permissions.includes(cb.value);
            });
          }
        });
    });
  });

  // Handle Edit Role Form Submission
  const editRoleForm = document.getElementById('editRoleForm');
  if (editRoleForm) {
    editRoleForm.addEventListener('submit', function(e) {
      e.preventDefault();

      const roleId = document.getElementById('edit_role_id').value;
      const selectedPermissions = [];
      document.querySelectorAll('#editRoleForm input[name="permissions[]"]:checked').forEach(cb => {
        selectedPermissions.push(cb.value);
      });

      const formData = {
        name: document.getElementById('edit_role_name').value,
        permissions: selectedPermissions,
        _token: document.querySelector('meta[name="csrf-token"]').content,
        _method: 'PUT'
      };

      const submitBtn = this.querySelector('button[type="submit"]');
      const originalText = submitBtn.textContent;
      submitBtn.textContent = 'Updating...';
      submitBtn.disabled = true;

      fetch(`/roles/${roleId}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(formData)
      })
      .then(response => {
      // Check for permission errors
      if (response.status === 403) {
         Swal.fire({
      title: 'Access Denied!',
      text: 'You do not have permission to delete roles',
      icon: 'error',
      confirmButtonText: 'OK'
    });
    throw new Error('Permission denied');
      }
      if (response.status === 401) {
        Swal.fire({
      title: 'Login Required!',
      text: 'Please login to continue',
      icon: 'warning',
      confirmButtonText: 'OK'
    });
    throw new Error('Unauthorized');
      }
      return response.json();
    })
      .then(data => {
        if (data.success) {
             Swal.fire({
      title: 'Success!',
      text: 'Role updated successfully!',
      icon: 'success',
      timer: 2000,
      showConfirmButton: false
    }).then(() => {
      location.reload();
    });
        } else if (data.errors) {
          let errorMsg = '';
          for (let key in data.errors) {
            errorMsg += data.errors[key][0] + '\n';
          }
      //    alert(errorMsg);
        } else {
        //  alert(data.message || 'Error updating role');
        }
      })
      .catch(error => {
        console.error('Error:', error);
        //alert(error.message || 'Network error. Please try again.');
      })
      .finally(() => {
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
      });
    });
  }

  // Handle Delete Role
  document.querySelectorAll('.delete-role').forEach(button => {
    button.addEventListener('click', function() {
      const roleId = this.getAttribute('data-id');
      const roleName = this.getAttribute('data-name');

      if (confirm(`Are you sure you want to delete role "${roleName}"?`)) {
        fetch(`/roles/${roleId}`, {
          method: 'DELETE',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
          }
        })
         .then(response => {
      // Check for permission errors
      if (response.status === 403) {
        throw new Error('You do not have permission to Delete roles');
      }
      if (response.status === 401) {
        throw new Error('Please login to continue');
      }
      return response.json();
    })
        .then(data => {
          if (data.success) {
             Swal.fire({
    title: 'Deleted!',
    text: 'Role deleted successfully!',
    icon: 'success',
    timer: 2000,
    showConfirmButton: false
  }).then(() => {
    location.reload();
  });
          } else {
         //   alert(data.message || error.message || 'Error deleting role');
          }
        })
        .catch(error => {
          console.error('Error:', error);
         // alert(error.message || 'Network error. Please try again.');
        });
      }
    });
  });


  // ==================== USERS MANAGEMENT ====================

  // Users DataTable
  const dtUserTable = document.querySelector('.datatables-users');


  if (dtUserTable) {

    window.dtUser = new DataTable(dtUserTable, {
      ajax: {
        url: '/getusers',
        type: 'GET',
        dataSrc: 'data'
      },
      columns: [
         { data: 'name' },
        { data: 'email' },
        { data: 'role' },
        { data: 'status' }
      ],
       columnDefs: [
      {
        targets: 0,
        render: function(data, type, full) {
          const name = full.name;
          const email = full.email;
          const initials = name.split(' ').map(word => word[0]).join('').toUpperCase().substring(0, 2);
          return `
            <div class="d-flex align-items-center">
              <div class="avatar avatar-sm me-3">
                <span class="avatar-initial rounded-circle bg-label-primary">${initials}</span>
              </div>
              <div class="d-flex flex-column">
                <span class="fw-medium">${name}</span>
                <small>${email}</small>
              </div>
            </div>
          `;
        }
      },
      {
        targets: 1,
        render: function(data, type, full) {
          return '<span>' + full.email + '</span>';
        }
      },
      {
        targets: 2,
        render: function(data, type, full) {
          return '<span class="badge bg-label-info">' + full.role + '</span>';
        }
      },
      {
        targets: 3,
        render: function(data, type, full) {
          const status = full.status;
          const statusClass = status === 'active' ? 'bg-label-success' : 'bg-label-secondary';
          const statusText = status === 'active' ? 'Active' : 'Inactive';
          return '<span class="badge rounded-pill ' + statusClass + '">' + statusText + '</span>';
        }
      }
    ],

        order: [[0, 'asc']]

    });

  }
});
