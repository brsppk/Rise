@extends('layouts/layoutMaster')

@section('title', 'User List - Pages')

@section('vendor-style')
@vite([
'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
'resources/assets/vendor/libs/select2/select2.scss',
'resources/assets/vendor/libs/@form-validation/form-validation.scss',
'resources/assets/vendor/libs/animate-css/animate.scss',
'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'
])
@endsection

@section('vendor-script')
@vite([
'resources/assets/vendor/libs/moment/moment.js',
'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
'resources/assets/vendor/libs/select2/select2.js',
'resources/assets/vendor/libs/@form-validation/popular.js',
'resources/assets/vendor/libs/@form-validation/bootstrap5.js',
'resources/assets/vendor/libs/@form-validation/auto-focus.js',
'resources/assets/vendor/libs/cleave-zen/cleave-zen.js',
'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'
])
@endsection

@section('page-script')
@vite([
'resources/assets/js/app-user-list.js',
'resources/assets/js/extended-ui-sweetalert2.js'
])
@endsection

@section('content')
<div class="row g-6 mb-6">
  <div class="col-sm-6 col-xl-3">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div class="me-1">
            <p class="text-heading mb-1">Total Users</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-2">10</h4>
              <!-- <p class="text-success mb-1">(+29%)</p> -->
            </div>
            <!-- <small class="mb-0">Total Users</small> -->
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
  <div class="col-sm-6 col-xl-3">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div class="me-1">
            <p class="text-heading mb-1">Inactive Users</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-1">1</h4>
              <!-- <p class="text-success mb-1">(+18%)</p> -->
            </div>
            <!-- <small class="mb-0">Last week analytics</small> -->
          </div>
          <div class="avatar">
            <div class="avatar-initial bg-label-danger rounded">
              <div class="icon-base ri ri-user-add-line icon-26px scaleX-n1"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div class="me-1">
            <p class="text-heading mb-1">Active Users</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-1">9</h4>
              <!-- <p class="text-danger mb-1">(-14%)</p> -->
            </div>
            <!-- <small class="mb-0">Last week analytics</small> -->
          </div>
          <div class="avatar">
            <div class="avatar-initial bg-label-success rounded-3">
              <div class="icon-base ri ri-user-follow-line icon-26px"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div class="me-1">
            <p class="text-heading mb-1">Pending Users</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-1">5</h4>
              <!-- <p class="text-success mb-1">(+42%)</p> -->
            </div>
            <!-- <small class="mb-0">Last week analytics</small> -->
          </div>
          <div class="avatar">
            <div class="avatar-initial bg-label-warning rounded-3">
              <div class="icon-base ri ri-user-search-line icon-26px"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>



<!-- Users List Table -->
<div class="card">
      <div class="card-header border-bottom">
        <h5 class="card-title mb-0">Filters</h5>
        <div class="d-flex justify-content-between align-items-center row gx-5 pt-4 gap-5 gap-md-0">
          <div class="col-md-4 user_role"></div>
          <div class="col-md-4 user_status"></div>
        </div>
      </div>
      <div class="card-datatable">
        <table class="datatables-users table">
        <thead>
                <tr>
                    <th></th>
                    <th></th>
                    <th>User</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>District</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
          </thead>
        </table>
      </div>
       <!-- Edit User Modal -->
        <div class="modal fade" id="editUser" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-simple modal-edit-user">
                <div class="modal-content">
                    <div class="modal-body p-0">
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        <div class="text-center mb-6">
                            <h4 class="mb-2">Edit User Information</h4>
                            <p class="mb-6">Updating user details</p>
                        </div>
                        <form id="editUserForm" class="row g-5">
                            <input type="hidden" id="edit_user_id" name="user_id">

                            <!-- Name -->
                            <div class="col-12">
                                <div class="form-floating form-floating-outline">
                                    <input type="text" id="edit_name" class="form-control" placeholder="Name" name="name" required />
                                    <label for="edit_name">Name</label>
                                </div>
                            </div>

                            <!-- Email -->
                            <div class="col-12">
                                <div class="form-floating form-floating-outline">
                                    <input type="email" id="edit_email" class="form-control" placeholder="Email" name="email" required />
                                    <label for="edit_email">Email</label>
                                </div>
                            </div>

                            <!-- Password -->
                            <div class="col-12">
                                <div class="form-floating form-floating-outline">
                                    <input type="password" id="edit_password" class="form-control" placeholder="Password" name="password" />
                                    <label for="edit_password">Password</label>
                                    <small class="text-muted d-block mt-1">Leave blank to keep current password</small>
                                </div>
                            </div>

                            <!-- District -->
                            <div class="col-12">
                                <div class="form-floating form-floating-outline">
                                    <select id="edit_district_id" class="form-select" name="district_id">
                                        <option value="">Select District</option>
                                        @foreach($districts as $district)
                                            <option value="{{ $district->id }}">{{ $district->name }}</option>
                                        @endforeach
                                    </select>
                                    <label for="edit_district_id">District</label>
                                </div>
                            </div>

                            <!-- Role -->
                            <div class="col-12">
                                <div class="form-floating form-floating-outline">
                                    <select id="edit_role" class="form-select" name="role">
                                        <option value="">Select Role</option>
                                        @foreach($roles as $role)
                                            <option value="{{ $role }}">{{ $role }}</option>
                                        @endforeach
                                    </select>
                                    <label for="edit_role">Role</label>
                                </div>
                            </div>

                            <!-- Status -->
                            <div class="col-12">
                                <div class="form-floating form-floating-outline">
                                    <select id="edit_status" class="form-select" name="status">
                                        <option value="1">Active</option>
                                        <option value="0">Inactive</option>
                                    </select>
                                    <label for="edit_status">Status</label>
                                </div>
                            </div>

                            <div class="col-12 text-center">
                                <button type="submit" class="btn btn-primary me-3">Update User</button>
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
  <!-- Offcanvas to add new user -->
   <div class="vue-app">
      <add-user-form></add-user-form>

   </div>



  {{-- <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddUser" aria-labelledby="offcanvasAddUserLabel">
    <div class="offcanvas-header border-bottom">
      <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Add User</h5>
      <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body mx-0 flex-grow-0 h-100">
      <form class="add-new-user pt-0" id="addNewUserForm" onsubmit="return false">
        <div class="form-floating form-floating-outline mb-5 form-control-validation">
          <input type="text" class="form-control" id="add-user-fullname" placeholder="John Doe" name="userFullname"
            aria-label="John Doe" />
          <label for="add-user-fullname">Full Name</label>
        </div>
        <div class="form-floating form-floating-outline mb-5 form-control-validation">
          <input type="text" id="add-user-email" class="form-control" placeholder="john.doe@example.com"
            aria-label="john.doe@example.com" name="userEmail" />
          <label for="add-user-email">Email</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" id="add-user-contact" class="form-control phone-mask" placeholder="+1 (609) 988-44-11"
            aria-label="john.doe@example.com" name="userContact" />
          <label for="add-user-contact">Contact</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" id="add-user-company" class="form-control" placeholder="Web Developer" aria-label="jdoe1"
            name="companyName" />
          <label for="add-user-company">Company</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <select id="country" class="select2 form-select">
            <option value="">Select</option>
            <option value="Australia">Australia</option>
            <option value="Bangladesh">Bangladesh</option>
            <option value="Belarus">Belarus</option>
            <option value="Brazil">Brazil</option>
            <option value="Canada">Canada</option>
            <option value="China">China</option>
            <option value="France">France</option>
            <option value="Germany">Germany</option>
            <option value="India">India</option>
            <option value="Indonesia">Indonesia</option>
            <option value="Israel">Israel</option>
            <option value="Italy">Italy</option>
            <option value="Japan">Japan</option>
            <option value="Korea">Korea, Republic of</option>
            <option value="Mexico">Mexico</option>
            <option value="Philippines">Philippines</option>
            <option value="Russia">Russian Federation</option>
            <option value="South Africa">South Africa</option>
            <option value="Thailand">Thailand</option>
            <option value="Turkey">Turkey</option>
            <option value="Ukraine">Ukraine</option>
            <option value="United Arab Emirates">United Arab Emirates</option>
            <option value="United Kingdom">United Kingdom</option>
            <option value="United States">United States</option>
          </select>
          <label for="country">Country</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <select id="user-role" class="form-select">
            <option value="subscriber">Subscriber</option>
            <option value="editor">Editor</option>
            <option value="maintainer">Maintainer</option>
            <option value="author">Author</option>
            <option value="admin">Admin</option>
          </select>
          <label for="user-role">User Role</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <select id="user-plan" class="form-select">
            <option value="basic">Basic</option>
            <option value="enterprise">Enterprise</option>
            <option value="company">Company</option>
            <option value="team">Team</option>
          </select>
          <label for="user-plan">Select Plan</label>
        </div>
        <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">Submit</button>
        <button type="reset" class="btn btn-outline-danger" data-bs-dismiss="offcanvas">Cancel</button>
      </form>
    </div>
  </div> --}}
</div>
<script>
// Handle edit button click - populate modal
document.addEventListener('click', function(e) {
    const editButton = e.target.closest('.edit-user-btn');
    if (editButton) {
        e.preventDefault();




        // Clean up any existing backdrop first
        const existingBackdrops = document.querySelectorAll('.modal-backdrop');
        existingBackdrops.forEach(backdrop => backdrop.remove());
        document.body.classList.remove('modal-open');
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';

        // Get user data from button
        const id = editButton.getAttribute('data-id');
        const name = editButton.getAttribute('data-name');
        const email = editButton.getAttribute('data-email');
        const role = editButton.getAttribute('data-role');
        const district = editButton.getAttribute('data-district');
        const status = editButton.getAttribute('data-status');
        console.log('Edit button clicked for user ID:', id);
        console.log('User data:', { id, name, email, role, district, status });

        // Populate modal fields
        document.getElementById('edit_user_id').value = id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_role').value = role;
        document.getElementById('edit_district_id').value = district;
        document.getElementById('edit_status').value = status === 'active' ? '1' : '0';
        document.getElementById('edit_password').value = ''; // Clear password field

        // Open modal using Bootstrap
        const modal = new bootstrap.Modal(document.getElementById('editUser'));
        modal.show();

        // Add cleanup after modal closes
        document.getElementById('editUser').addEventListener('hidden.bs.modal', function cleanup() {
            const backdrops = document.querySelectorAll('.modal-backdrop');
            backdrops.forEach(backdrop => backdrop.remove());
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
            // Remove this event listener after cleanup
            document.getElementById('editUser').removeEventListener('hidden.bs.modal', cleanup);
        }, { once: true });
    }
});

// Handle edit form submission - AJAX update
document.getElementById('editUserForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const userId = document.getElementById('edit_user_id').value;
    const formData = {
        name: document.getElementById('edit_name').value,
        email: document.getElementById('edit_email').value,
        password: document.getElementById('edit_password').value,
        district_id: document.getElementById('edit_district_id').value,
        role: document.getElementById('edit_role').value,
        status: document.getElementById('edit_status').value,
        _token: document.querySelector('meta[name="csrf-token"]').getAttribute('content')
    };

    // Remove password if empty
    if (!formData.password) {
        delete formData.password;
    }

    // Show loading state
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Updating...';
    submitBtn.disabled = true;

    // Send AJAX request
    fetch(`/users/${userId}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
    Swal.fire({
        title: 'Success!',
        text: 'User updated successfully!',
        icon: 'success',
        timer: 2000,
        showConfirmButton: false
    }).then(() => {
        // Close modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('editUser'));
        modal.hide();

        // Reload DataTable
        if (window.dt_user) {
            window.dt_user.ajax.reload();
        } else {
            location.reload();
        }
    });
}else if (data.errors) {
            // Show validation errors
            let errorMsg = '';
            for (let key in data.errors) {
                errorMsg += data.errors[key][0] + '\n';
            }
            alert(errorMsg);
        } else {
            alert(data.message || 'Error updating user');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Network error. Please try again.');
    })
    .finally(() => {
        // Reset button state
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
    });
});
</script>
@endsection
