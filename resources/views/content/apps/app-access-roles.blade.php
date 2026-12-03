@php
  $configData = Helper::appClasses();
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Roles - Apps')



@section('vendor-style')
  @vite(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
         'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
         'resources/assets/vendor/libs/@form-validation/form-validation.scss',
         'resources/assets/vendor/libs/animate-css/animate.scss',
         'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'])
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
         'resources/assets/vendor/libs/@form-validation/popular.js',
         'resources/assets/vendor/libs/@form-validation/bootstrap5.js',
         'resources/assets/vendor/libs/@form-validation/auto-focus.js',
         'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'])
@endsection

@section('page-script')
  @vite(['resources/assets/js/app-access-roles.js',
         'resources/assets/js/extended-ui-sweetalert2.js'])
@endsection











@section('content')
  <h4 class="mb-1">Roles List</h4>
  <p class="mb-6">A role provided access to predefined menus and features so that depending on assigned role an
    administrator can have access to what user needs.</p>

  <!-- Role cards -->
  <div class="row g-6" id="roles-container">
    @foreach($roles as $role)
    <div class="col-xl-4 col-lg-6 col-md-6 role-card" data-role-id="{{ $role->id }}">
      <div class="card">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <p class="mb-0">Total {{ $role->users_count ?? 0 }} users</p>
            <ul class="list-unstyled d-flex align-items-center avatar-group mb-0">
              @foreach($role->users->take(3) as $user)
              <li data-bs-toggle="tooltip" data-popup="tooltip-custom" data-bs-placement="top" title="{{ $user->name }}"
                class="avatar pull-up">
                <span class="avatar-initial rounded-circle bg-label-primary">{{ substr($user->name, 0, 1) }}</span>
              </li>
              @endforeach
              @if(($role->users_count ?? 0) > 3)
              <li class="avatar">
                <span class="avatar-initial rounded-circle pull-up bg-lightest text-body" data-bs-toggle="tooltip"
                  data-bs-placement="bottom" title="{{ $role->users_count - 3 }} more">+{{ $role->users_count - 3 }}</span>
              </li>
              @endif
            </ul>
          </div>
          <div class="d-flex justify-content-between align-items-center">
            <div class="role-heading">
              <h5 class="mb-1">{{ $role->name }}</h5>
              <a href="javascript:;" data-bs-toggle="modal" data-bs-target="#editRoleModal"
                 class="role-edit-modal" data-id="{{ $role->uuid }}" data-name="{{ $role->name }}">
                <p class="mb-0">Edit Role</p>
              </a>
            </div>
            <button class="btn btn-icon btn-text-secondary delete-role" data-id="{{ $role->uuid }}" data-name="{{ $role->name }}">
              <i class="icon-base ri ri-delete-bin-7-line icon-22px"></i>
            </button>
          </div>
        </div>
      </div>
    </div>
    @endforeach

    <!-- Add Role Card -->
    <div class="col-xl-4 col-lg-6 col-md-6">
      <div class="card h-100">
        <div class="row h-100">
          <div class="col-5">
            <div class="d-flex align-items-end h-100 justify-content-center">
              <img src="{{ asset('assets/img/illustrations/add-new-role-illustration.png') }}" class="img-fluid"
                alt="Image" width="68" />
            </div>
          </div>
          <div class="col-7">
            <div class="card-body text-sm-end text-center ps-sm-0">
              <button data-bs-target="#addRoleModal" data-bs-toggle="modal"
                class="btn btn-sm btn-primary mb-4 text-nowrap add-new-role">Add Role</button>
              <p class="mb-0">
                Add new role,<br />
                if it doesn't exist
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Add Role Modal -->
  <div class="modal fade" id="addRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Add New Role</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <form id="addRoleForm">
            @csrf
            <div class="mb-3">
              <label class="form-label">Role Name</label>
              <input type="text" class="form-control" id="role_name" name="name" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Permissions</label>
              <div class="row">
                @foreach($permissions as $permission)
                <div class="col-md-3 mb-2">
                  <div class="form-check">
                    <input type="checkbox" class="form-check-input" name="permissions[]" value="{{ $permission->name }}" id="perm_{{ $permission->uuid }}">
                    <label class="form-check-label" for="perm_{{ $permission->uuid }}">
                      {{ $permission->name }}
                    </label>
                  </div>
                </div>
                @endforeach
              </div>
            </div>
            <div class="text-end">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary">Save Role</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Edit Role Modal -->
  <div class="modal fade" id="editRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Edit Role</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <form id="editRoleForm">
            @csrf
            @method('PUT')
            <input type="hidden" id="edit_role_id" name="role_id">
            <div class="mb-3">
              <label class="form-label">Role Name</label>
              <input type="text" class="form-control" id="edit_role_name" name="name" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Permissions</label>
              <div class="row">
                @foreach($permissions as $permission)
                <div class="col-md-3 mb-2">
                  <div class="form-check">
                    <input type="checkbox" class="form-check-input permission-checkbox" name="permissions[]" value="{{ $permission->name }}" id="edit_perm_{{ $permission->uuid }}">
                    <label class="form-check-label" for="edit_perm_{{ $permission->uuid }}">
                      {{ $permission->name }}
                    </label>
                  </div>
                </div>
                @endforeach
              </div>
            </div>
            <div class="text-end">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary">Update Role</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Users Table -->
  <div class="col-12 mt-6">
    <h4 class="mt-6 mb-1">Total users with their roles</h4>
    <p class="mb-0">Find all of your company’s administrator accounts and their associate roles.</p>
  </div>
  <div class="col-12 mt-4">
    <div class="card">
      <div class="card-datatable table-responsive">
        <table class="datatables-users table">
          <thead>
            <tr>
               <th>User</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
            </tr>
          </thead>
        </table>
      </div>
    </div>
  </div>
@endsection
