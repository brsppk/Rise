<template>
  <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddUser" aria-labelledby="offcanvasAddUserLabel">
    <div class="offcanvas-header border-bottom">
      <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Add User</h5>
      <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body mx-0 flex-grow-0 h-100">
      <form class="add-new-user pt-0" @submit.prevent="submitForm">
        <!-- Full Name -->
        <div class="form-floating form-floating-outline mb-5 form-control-validation" :class="{ 'has-error': errors.name }">
          <input type="text" class="form-control" id="add-user-fullname" placeholder="John Doe"
            v-model="form.name" />
          <label for="add-user-fullname">Full Name <span class="text-danger">*</span></label>
          <div class="invalid-feedback" v-if="errors.name">{{ errors.name }}</div>
        </div>

        <!-- Email -->
        <div class="form-floating form-floating-outline mb-5 form-control-validation" :class="{ 'has-error': errors.email }">
          <input type="email" id="add-user-email" class="form-control" placeholder="john.doe@example.com"
            v-model="form.email" />
          <label for="add-user-email">Email <span class="text-danger">*</span></label>
          <div class="invalid-feedback" v-if="errors.email">{{ errors.email }}</div>
        </div>

        <!-- Password -->
        <div class="form-floating form-floating-outline mb-5" :class="{ 'has-error': errors.password }">
          <input type="password" id="add-user-password" class="form-control" placeholder="Password"
            v-model="form.password" />
          <label for="add-user-password">Password <span class="text-danger">*</span></label>
          <div class="invalid-feedback" v-if="errors.password">{{ errors.password }}</div>
        </div>

        <!-- Confirm Password -->
        <div class="form-floating form-floating-outline mb-5" :class="{ 'has-error': errors.password_confirmation }">
          <input type="password" id="add-user-password-confirm" class="form-control" placeholder="Confirm Password"
            v-model="form.password_confirmation" />
          <label for="add-user-password-confirm">Confirm Password <span class="text-danger">*</span></label>
          <div class="invalid-feedback" v-if="errors.password_confirmation">{{ errors.password_confirmation }}</div>
        </div>

        <!-- District Dropdown -->
        <div class="form-floating form-floating-outline mb-5" :class="{ 'has-error': errors.district_id }">
          <select id="district" class="form-control" v-model="form.district_id">
            <option value="">Select District</option>
            <option v-for="district in districts" :key="district.id" :value="district.id">
              {{ district.name }}
            </option>
          </select>
          <label for="district">District <span class="text-danger">*</span></label>
          <div class="invalid-feedback" v-if="errors.district_id">{{ errors.district_id }}</div>
        </div>

        <!-- Role Dropdown -->
        <div class="form-floating form-floating-outline mb-5" :class="{ 'has-error': errors.roles }">
          <select id="role" class="form-control" v-model="form.roles">
            <option value="">Select Role</option>
            <option v-for="(roleName, roleValue) in roles" :key="roleValue" :value="roleValue">
              {{ roleName }}
            </option>
          </select>
          <label for="role">Role <span class="text-danger">*</span></label>
          <div class="invalid-feedback" v-if="errors.roles">{{ errors.roles }}</div>
        </div>

        <!-- Buttons -->
        <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit" :disabled="loading">
          {{ loading ? 'Saving...' : 'Submit' }}
        </button>
        <button type="reset" class="btn btn-outline-danger" data-bs-dismiss="offcanvas">Cancel</button>

        <!-- Messages -->
        <div v-if="successMsg" class="alert alert-success mt-3">{{ successMsg }}</div>
        <div v-if="errorMsg" class="alert alert-danger mt-3">{{ errorMsg }}</div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted } from 'vue'

const form = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  district_id: '',
  roles: ''
})

const roles = ref({})
const districts = ref([])
const errors = ref({})
const loading = ref(false)
const successMsg = ref('')
const errorMsg = ref('')

// Validation function
const validateForm = () => {
  const newErrors = {}

  if (!form.name || form.name.trim() === '') {
    newErrors.name = 'Full name is required'
  }

  if (!form.email || form.email.trim() === '') {
    newErrors.email = 'Email is required'
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)) {
    newErrors.email = 'Please enter a valid email address'
  }

  if (!form.password) {
    newErrors.password = 'Password is required'
  } else if (form.password.length < 6) {
    newErrors.password = 'Password must be at least 6 characters'
  }

  if (!form.password_confirmation) {
    newErrors.password_confirmation = 'Please confirm your password'
  } else if (form.password !== form.password_confirmation) {
    newErrors.password_confirmation = 'Passwords do not match'
  }

  if (!form.district_id) {
    newErrors.district_id = 'Please select a district'
  }

  if (!form.roles) {
    newErrors.roles = 'Please select a role'
  }

  errors.value = newErrors
  return Object.keys(newErrors).length === 0
}

// Fetch roles from UserController
const fetchRoles = async () => {
  try {
    const response = await fetch('/get-roles')
    const data = await response.json()
    roles.value = data
  } catch (error) {
    console.error('Error fetching roles:', error)
  }
}

// Fetch districts from UserController
const fetchDistricts = async () => {
  try {
    const response = await fetch('/get-districts')
    const data = await response.json()
    districts.value = data
  } catch (error) {
    console.error('Error fetching districts:', error)
  }
}

const submitForm = async () => {
  // Clear previous errors
  errors.value = {}
  successMsg.value = ''
  errorMsg.value = ''

  // Validate form first
  if (!validateForm()) {
    return
  }

  loading.value = true

  try {
    const response = await fetch('/users', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
      },
      body: JSON.stringify(form)
    })

    const data = await response.json()

  if (data.success) {
  Swal.fire({
    title: 'Success!',
    text: 'User added successfully!',
    icon: 'success',
    timer: 2000,
    showConfirmButton: false
  }).then(() => {
    // Reset form
    form.name = ''
    form.email = ''
    form.password = ''
    form.password_confirmation = ''
    form.district_id = ''
    form.roles = ''
    errors.value = {}
    successMsg.value = ''

    // Close modal and reload table
    const offcanvas = bootstrap.Offcanvas.getInstance(document.getElementById('offcanvasAddUser'))
    offcanvas.hide()
    $('.datatables-users').DataTable().ajax.reload()
  });
}else if (data.errors) {
      // Server-side validation errors
      errors.value = data.errors
      errorMsg.value = 'Please fix the errors above'
    } else {
      errorMsg.value = data.message || 'Error saving user'
    }
  } catch (err) {
    console.error('Submit error:', err)
    errorMsg.value = 'Network error. Please try again.'
  } finally {
    loading.value = false
  }
}

// Load data when component mounts
onMounted(() => {
  fetchRoles()
  fetchDistricts()
})
</script>

<style scoped>
.has-error .form-control,
.has-error .form-select {
  border-color: #dc3545;
}

.invalid-feedback {
  display: block;
  font-size: 0.875em;
  color: #dc3545;
  margin-top: 0.25rem;
}

.text-danger {
  color: #dc3545;
}
</style>
