@extends('layouts/layoutMaster')

@section('title', 'Eligible for IGG')

@section('page-script')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // ============ Existing: bulk-approve checkbox logic ============
        const selectAllCheckbox = document.getElementById('selectAllCheckbox');
        const rowCheckboxes = document.querySelectorAll('.igg-eligible-checkbox');
        const bulkActionForm = document.getElementById('bulkActionForm');
        const bulkApproveBtn = document.getElementById('bulkApproveBtn');

        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function() {
                rowCheckboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
                updateBulkActionButtonState();
            });
        }

        rowCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                updateBulkActionButtonState();
                if (!this.checked && selectAllCheckbox) {
                    selectAllCheckbox.checked = false;
                }
            });
        });

        function updateBulkActionButtonState() {
            const checkedCount = Array.from(rowCheckboxes).filter(c => c.checked).length;
            if (bulkApproveBtn) {
                if (checkedCount > 0) {
                    bulkApproveBtn.disabled = false;
                    bulkApproveBtn.innerHTML = `<i class="icon-base ri ri-checkbox-circle-line me-1"></i>Approve & Create IGG (${checkedCount} selected)`;
                } else {
                    bulkApproveBtn.disabled = true;
                    bulkApproveBtn.innerHTML = `<i class="icon-base ri ri-checkbox-blank-circle-line me-1"></i>Approve & Create IGG`;
                }
            }
        }

        if (bulkActionForm) {
            bulkActionForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const checkedBoxes = Array.from(rowCheckboxes).filter(c => c.checked);
                if (checkedBoxes.length === 0) {
                    alert('Please select at least one PSC record.');
                    return;
                }

                const pscIds = checkedBoxes.map(c => c.value).join(',');
                document.getElementById('pscIdsInput').value = pscIds;

                const count = checkedBoxes.length;
                if (confirm(`Are you sure you want to approve and create IGG for ${count} beneficiary/beneficiaries?\n\nThis will auto-create IGG records in Account & Trade stage.`)) {
                    this.submit();
                }
            });
        }

        // ============ New: location filter cascading dropdowns ============
        const districtSelect = document.getElementById('filter_district');
        const tehsilSelect = document.getElementById('filter_tehsil');
        const ucSelect = document.getElementById('filter_uc');
        const villageSelect = document.getElementById('filter_village');

        const currentTehsilId = '{{ request('tehsil_id') }}';
        const currentUcId = '{{ request('uc_id') }}';
        const currentVillageId = '{{ request('village_id') }}';

        if (districtSelect.value) {
            loadTehsils(districtSelect.value, currentTehsilId).then(() => {
                if (currentTehsilId) {
                    loadUcs(currentTehsilId, currentUcId).then(() => {
                        if (currentUcId) {
                            loadVillages(currentUcId, currentVillageId);
                        }
                    });
                }
            });
        }

        districtSelect.addEventListener('change', function() {
            tehsilSelect.innerHTML = '<option value="">All Tehsils</option>';
            ucSelect.innerHTML = '<option value="">All UCs</option>';
            villageSelect.innerHTML = '<option value="">All Villages</option>';
            if (this.value) {
                loadTehsils(this.value);
            }
        });

        tehsilSelect.addEventListener('change', function() {
            ucSelect.innerHTML = '<option value="">All UCs</option>';
            villageSelect.innerHTML = '<option value="">All Villages</option>';
            if (this.value) {
                loadUcs(this.value);
            }
        });

        ucSelect.addEventListener('change', function() {
            villageSelect.innerHTML = '<option value="">All Villages</option>';
            if (this.value) {
                loadVillages(this.value);
            }
        });
    });

    // ============ Helper functions (outside DOMContentLoaded) ============
    function selectMatchingOption(select, currentValue) {
        if (!currentValue) return;
        const targetValue = String(currentValue).trim();
        Array.from(select.options).forEach(option => {
            if (String(option.value).trim() === targetValue) {
                option.selected = true;
            }
        });
    }

    function loadTehsils(districtId, currentValue = null) {
        return fetch(`/get-igg-tehsils/${districtId}`)
            .then(response => response.json())
            .then(data => {
                const select = document.getElementById('filter_tehsil');
                data.forEach(item => {
                    const option = document.createElement('option');
                    option.value = item.id;
                    option.textContent = item.name;
                    select.appendChild(option);
                });
                if (currentValue) selectMatchingOption(select, currentValue);
            });
    }

    function loadUcs(tehsilId, currentValue = null) {
        return fetch(`/get-igg-ucs/${tehsilId}`)
            .then(response => response.json())
            .then(data => {
                const select = document.getElementById('filter_uc');
                data.forEach(item => {
                    const option = document.createElement('option');
                    option.value = item.id;
                    option.textContent = item.name;
                    select.appendChild(option);
                });
                if (currentValue) selectMatchingOption(select, currentValue);
            });
    }

    function loadVillages(ucId, currentValue = null) {
        return fetch(`/get-igg-villages/${ucId}`)
            .then(response => response.json())
            .then(data => {
                const select = document.getElementById('filter_village');
                data.forEach(item => {
                    const option = document.createElement('option');
                    option.value = item.id;
                    option.textContent = item.name;
                    select.appendChild(option);
                });
                if (currentValue) selectMatchingOption(select, currentValue);
            });
    }
</script>
@endsection

@section('content')
<div class="container-fluid">
    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="ri-check-circle-line me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
            <i class="ri-alert-circle-line me-2"></i>
            {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="ri-close-circle-line me-2"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0">
                    <i class="icon-base ri ri-user-follow-line icon-24px me-2 text-body"></i>Eligible for IGG Account Opening
                </h4>
                <p class="text-muted mb-0">Approved PSC households not yet linked to an IGG record — Bulk approve and auto-create IGG records</p>
            </div>
            <a href="{{ route('igg-index') }}" class="btn btn-outline-secondary">
                <i class="icon-base ri ri-arrow-left-line me-2"></i>Back to IGG List
            </a>
        </div>
    </div>

   <div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('igg.eligible') }}" class="row g-3">
            <div class="col-md-3">
                <label class="form-label" for="filter_district">District</label>
                <select id="filter_district" name="district_id" class="form-select">
                    <option value="">All Districts</option>
                    @foreach($districts as $district)
                        <option value="{{ $district->id }}" {{ request('district_id') == $district->id ? 'selected' : '' }}>
                            {{ $district->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="filter_tehsil">Tehsil</label>
                <select id="filter_tehsil" name="tehsil_id" class="form-select">
                    <option value="">All Tehsils</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="filter_uc">UC</label>
                <select id="filter_uc" name="uc_id" class="form-select">
                    <option value="">All UCs</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="filter_village">Village</label>
                <select id="filter_village" name="village_id" class="form-select">
                    <option value="">All Villages</option>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="search">Search</label>
                <input id="search" name="search" class="form-control" type="text"
                       value="{{ request('search') }}"
                       placeholder="Search by name, CNIC or Family ID" />
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="icon-base ri ri-search-line me-1"></i>Search
                </button>
            </div>
            @if(request('search') || request('district_id') || request('tehsil_id') || request('uc_id') || request('village_id'))
            <div class="col-md-3 d-flex align-items-end">
                <a href="{{ route('igg.eligible') }}" class="btn btn-outline-secondary w-100">
                    <i class="icon-base ri ri-refresh-line me-1"></i>Reset
                </a>
            </div>
            @endif


@if(!empty($notFoundCnics))
    <div class="alert alert-warning mb-4" role="alert">
        <i class="ri-alert-line me-2"></i>
        <strong>CNIC not found: {{ count($notFoundCnics) }} of {{ $searchedCount }}</strong>
        <div class="mt-1">{{ implode(', ', $notFoundCnics) }}</div>
    </div>
@endif



        </form>
    </div>
</div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">
                            <div class="form-check">
                                <input id="selectAllCheckbox" class="form-check-input" type="checkbox" />
                            </div>
                        </th>
                        <th>Family ID</th>
                        <th>Beneficiary Name</th>
                        <th>CNIC</th>
                        <th>District</th>
                        <th>Tehsil</th>
                        <th>Village</th>
                        <th>Poverty Category</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($eligiblePscs as $psc)
                        <tr>
                            <td>
                                <div class="form-check">
                                    <input class="form-check-input igg-eligible-checkbox" type="checkbox" value="{{ $psc->id }}" />
                                </div>
                            </td>
                            <td>{{ $psc->hhid ?? 'N/A' }}</td>
                            <td><strong>{{ $psc->beneficiary_name ?? 'N/A' }}</strong></td>
                            <td>{{ $psc->cnic_no ?? 'N/A' }}</td>
                            <td>{{ $psc->district->name ?? ($psc->district_name ?? 'N/A') }}</td>
                            <td>{{ $psc->tehsil->name ?? ($psc->tehsil_name ?? 'N/A') }}</td>
                            <td>{{ $psc->village->name ?? ($psc->village_name ?? 'N/A') }}</td>
                            <td>
                                <span class="badge bg-label-info">{{ $psc->wealth_ranking ?? 'N/A' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="ri-user-unfollow-line me-2"></i>
                                No eligible PSC records found
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-body border-top">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <form id="bulkActionForm" method="POST" action="{{ route('igg.approve-and-create-bulk') }}" class="flex-grow-1">
                    @csrf
                    <input type="hidden" id="pscIdsInput" name="psc_ids" value="" />
                    <button id="bulkApproveBtn" type="submit" class="btn btn-success" disabled>
                        <i class="icon-base ri ri-checkbox-blank-circle-line me-1"></i>Approve &amp; Create IGG
                    </button>
                </form>
                @if($eligiblePscs->hasPages())
<div class="ms-auto">
    {{ $eligiblePscs->links('pagination::bootstrap-5') }}
</div>
@endif
            </div>
        </div>
    </div>
</div>
@endsection