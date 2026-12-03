@extends('layouts/layoutMaster')

@section('title', 'Edit Social Engagement')

@section('vendor-style')
@vite(['resources/assets/vendor/libs/flatpickr/flatpickr.scss'])
@endsection

@section('vendor-script')
@vite(['resources/assets/vendor/libs/flatpickr/flatpickr.js'])
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const districtSelect = document.getElementById('district_id');
    const tehsilSelect = document.getElementById('tehsil_id');

    async function loadTehsils(districtId, selectedId = null) {
        tehsilSelect.innerHTML = '<option value="">Select Tehsil</option>';
        if (!districtId) return;
        try {
            const res = await fetch(`/get-igg-tehsils/${districtId}`);
            const data = await res.json();
            data.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.name;
                if (selectedId && String(selectedId) === String(item.id)) option.selected = true;
                tehsilSelect.appendChild(option);
            });
        } catch (e) {
            console.error('Failed to load tehsils', e);
        }
    }

    districtSelect?.addEventListener('change', function() {
        loadTehsils(this.value);
    });

    const eventTypeSelect = document.querySelector('select[name="event_type"]');
    const participantsSection = document.getElementById('participantsSection');
    const participantList = document.getElementById('participantList');
    const participantRoles = [
        {value: 'participant', label: 'Participant'},
        {value: 'organization', label: 'Organization'},
        {value: 'trainer', label: 'Trainer'},
        {value: 'guest', label: 'Guest'},
        {value: 'chief_guest', label: 'Chief Guest'},
        {value: 'other', label: 'Other'},
    ];

    function shouldShowParticipants(val) {
        if (!val) return false;
        const v = val.toString().toLowerCase();
        if (v.includes('themetic seminar') || v.includes('sports actvity') || v.includes('culture')) return false;
        return true;
    }

    function addParticipantRow(data = {}) {
        const index = participantList.children.length;
        const row = document.createElement('div');
        row.className = 'row g-2 align-items-end mb-2 participant-row';
        row.innerHTML = `
            <div class="col-md-3">
                <label class="form-label">Name</label>
                <input type="text" name="participants[${index}][name]" class="form-control" value="${data.name || ''}" />
            </div>
            <div class="col-md-3">
                <label class="form-label">Designation</label>
                <input type="text" name="participants[${index}][designation]" class="form-control" value="${data.designation || ''}" />
            </div>
            <div class="col-md-3">
                <label class="form-label">Contact</label>
                <input type="number" name="participants[${index}][contact]" class="form-control" value="${data.contact || ''}" />
            </div>
            <div class="col-md-2">
                <label class="form-label">Participated As</label>
                <select name="participants[${index}][role]" class="form-select">
                    ${participantRoles.map(r => `<option value="${r.value}" ${data.role === r.value ? 'selected' : ''}>${r.label}</option>`).join('')}
                </select>
            </div>
            <div class="col-md-1">
                <button type="button" class="btn btn-outline-danger btn-sm remove-participant">×</button>
            </div>
        `;
        participantList.appendChild(row);
        row.querySelector('.remove-participant').addEventListener('click', function() {
            row.remove();
            Array.from(participantList.children).forEach((r, i) => {
                r.querySelectorAll('input, select').forEach(el => {
                    const name = el.getAttribute('name');
                    if (!name) return;
                    const newName = name.replace(/participants\[\d+\]/, `participants[${i}]`);
                    el.setAttribute('name', newName);
                });
            });
        });
    }

    const addParticipantBtn = document.getElementById('addParticipant');
    addParticipantBtn?.addEventListener('click', function() {
        addParticipantRow();
    });

    if (eventTypeSelect) {
        eventTypeSelect.addEventListener('change', function() {
            if (shouldShowParticipants(this.value)) {
                participantsSection.style.display = 'block';
            } else {
                participantsSection.style.display = 'none';
            }
        });
        if (shouldShowParticipants(eventTypeSelect.value)) participantsSection.style.display = 'block';
        else participantsSection.style.display = 'none';
    }

    // auto-calc total participants
    const maleInput = document.getElementById('attendance_male');
    const femaleInput = document.getElementById('attendance_female');
    const totalInput = document.getElementById('total_participants');

    function calcTotal() {
        const male = parseInt(maleInput?.value || 0, 10);
        const female = parseInt(femaleInput?.value || 0, 10);
        if (totalInput) totalInput.value = (isNaN(male) ? 0 : male) + (isNaN(female) ? 0 : female);
    }

    maleInput?.addEventListener('input', calcTotal);
    femaleInput?.addEventListener('input', calcTotal);

    document.querySelectorAll('input[type="date"]').forEach(input => {
        flatpickr(input, { dateFormat: 'Y-m-d', mode: 'single', disableMobile: true, allowInput: true });
    });
    // initialize total
    calcTotal();

    const existingParticipants = @json($engagement->participants ?? []);
    if (Array.isArray(existingParticipants) && existingParticipants.length > 0) {
        existingParticipants.forEach(p => addParticipantRow(p));
    }

    // if district already selected (edit), load tehsils and pre-select
    const preselectedTehsil = tehsilSelect?.dataset?.selected || null;
    if (districtSelect?.value) {
        loadTehsils(districtSelect.value, preselectedTehsil);
    }
});
</script>
@endsection

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">Edit Social Engagement</h4>
                <p class="text-muted mb-0">Update event details and documents.</p>
            </div>
            <a href="{{ route('social-engagement.show', $engagement->id) }}" class="btn btn-outline-secondary">Back to View</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Validation errors:</strong>
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <form method="POST" action="{{ route('social-engagement.update', $engagement->id) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Level <span class="text-danger">*</span></label>
                        <select name="event_level" class="form-select" required>
                            <option value="">Select</option>
                            <option value="District" {{ $engagement->event_level == 'District' ? 'selected' : '' }}>District</option>
                            <option value="Division" {{ $engagement->event_level == 'Division' ? 'selected' : '' }}>Division</option>
                            <option value="Tehsil" {{ $engagement->event_level == 'Tehsil' ? 'selected' : '' }}>Tehsil</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">District <span class="text-danger">*</span></label>
                        @php
                            $user = auth()->user();
                            $userDistrict = null;
                            if ($user->hasAnyRole(['district_staff','dpc']) && $user->district_id) {
                                $userDistrict = \App\Models\Location::find($user->district_id);
                            }
                        @endphp
                        @if($userDistrict)
                            <select id="district_id" class="form-select" disabled>
                                <option value="{{ $userDistrict->id }}" selected>{{ $userDistrict->name }}</option>
                            </select>
                            <input type="hidden" name="district_id" value="{{ $userDistrict->id }}" />
                        @else
                            <select id="district_id" name="district_id" class="form-select" required>
                                <option value="">Select District</option>
                                @foreach($districts as $district)
                                    <option value="{{ $district->id }}" {{ $engagement->district_id == $district->id ? 'selected' : '' }}>{{ $district->name }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Tehsil <span class="text-danger">*</span></label>
                        <select id="tehsil_id" name="tehsil_id" class="form-select" required data-selected="{{ $engagement->tehsil_id }}">
                            <option value="">Select Tehsil</option>
                            @if(optional($engagement->tehsil)->id)
                                <option value="{{ $engagement->tehsil_id }}" selected>{{ optional($engagement->tehsil)->name }}</option>
                            @endif
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Nature of activity <span class="text-danger">*</span></label>
                        <select name="event_type" class="form-select" required>
                            <option value="">Select</option>
                            <option value="Themetic seminar" {{ $engagement->event_type == 'Themetic seminar' ? 'selected' : '' }}>Themetic seminar</option>
                            <option value="Sports Actvity" {{ $engagement->event_type == 'Sports Actvity' ? 'selected' : '' }}>Sports Actvity</option>
                            <option value="JDDC" {{ $engagement->event_type == 'JDDC' ? 'selected' : '' }}>JDDC</option>
                            <option value="District Netowrk Meeting" {{ $engagement->event_type == 'District Netowrk Meeting' ? 'selected' : '' }}>District Netowrk Meeting</option>
                            <option value="Training" {{ $engagement->event_type == 'Training' ? 'selected' : '' }}>Training</option>
                            <option value="Themetic seminar Inception" {{ $engagement->event_type == 'Themetic seminar Inception' ? 'selected' : '' }}>Themetic seminar Inception</option>
                            <option value="Culture event" {{ $engagement->event_type == 'Culture event' ? 'selected' : '' }}>Culture event</option>
                            <option value="Staff Orientation" {{ $engagement->event_type == 'Staff Orientation' ? 'selected' : '' }}>Staff Orientation</option>
                            <option value="Launching" {{ $engagement->event_type == 'Launching' ? 'selected' : '' }}>Launching</option>
                            <option value="Exposure visit" {{ $engagement->event_type == 'Exposure visit' ? 'selected' : '' }}>Exposure visit</option>
                        </select>
                    </div>

                    <div class="col-md-12 mt-3">
                        <label class="form-label">Event Description <span class="text-danger">*</span></label>
                        <textarea name="activity_title" class="form-control" rows="3" required>{{ $engagement->activity_title }}</textarea>
                    </div>

                    <div class="col-md-3 mt-3">
                        <label class="form-label">Event Date <span class="text-danger">*</span></label>
                        <input type="date" name="activity_date" class="form-control" value="{{ optional($engagement->activity_date)->format('Y-m-d') }}" required />
                    </div>

                    <div class="col-md-9 mt-3">
                        <label class="form-label">Held Venue <span class="text-danger">*</span></label>
                        <input type="text" name="venue" class="form-control" value="{{ $engagement->venue }}" required />
                    </div>

                    <div class="col-md-3 mt-3">
                        <label class="form-label">Participants Male <span class="text-danger">*</span></label>
                        <input type="number" id="attendance_male" name="attendance_male" class="form-control" value="{{ $engagement->attendance_male ?? 0 }}" min="0" required />
                    </div>

                    <div class="col-md-3 mt-3">
                        <label class="form-label">Participants Female <span class="text-danger">*</span></label>
                        <input type="number" id="attendance_female" name="attendance_female" class="form-control" value="{{ $engagement->attendance_female ?? 0 }}" min="0" required />
                    </div>

                    <div class="col-md-3 mt-3">
                        <label class="form-label">Total Participants <span class="text-danger">*</span></label>
                        <input type="number" id="total_participants" name="total_participants" class="form-control" value="{{ $engagement->total_participants ?? 0 }}" min="0" required readonly />
                    </div>


                    <div id="participantsSection" class="col-md-12 mt-3" style="display:none;">
                        <label class="form-label">Participants / Guests</label>
                        <div id="participantList"></div>
                        <div class="mt-2">
                            <button type="button" id="addParticipant" class="btn btn-outline-primary btn-sm">Add Participant</button>
                        </div>
                    </div>



                    <div class="col-md-12 mt-3">
                        <label class="form-label">Attendance Report</label>
                        <input type="file" name="attendance_report" class="form-control" accept=".pdf,.jpg,.jpeg,.png" />
                    </div>

                    <div class="col-md-12 mt-2">
                        <label class="form-label">Reports</label>
                        <input type="file" name="stakeholder_info" class="form-control" accept=".pdf,.jpg,.jpeg,.png" />
                    </div>

                    <div class="col-md-4 mt-2">
                        <label class="form-label">Image 1 <span class="text-danger">*</span></label>
                        <input type="file" name="image_1" class="form-control" accept=".jpg,.jpeg,.png" />
                        @php $existingImage1 = $engagement->documents->firstWhere('type', 'image_1'); @endphp
                        @if($existingImage1)
                            @php
                                $path = str_replace('public/', '', $existingImage1->file_path);
                                $fileUrl = '/storage/' . ltrim($path, '/');
                            @endphp
                            <div class="mt-2">
                                <small class="text-muted">Current Image 1:</small>
                                <div class="border rounded mt-1 p-2 text-center">
                                    <a href="{{ $fileUrl }}" target="_blank">
                                        <img src="{{ $fileUrl }}" alt="Image 1" class="img-fluid" style="max-height:120px; width:auto;" />
                                    </a>
                                </div>
                                <small class="text-muted">Leave blank to keep existing image, or choose a new file to replace it.</small>
                            </div>
                        @endif
                    </div>
                    <div class="col-md-4 mt-2">
                        <label class="form-label">Image 2</label>
                        <input type="file" name="image_2" class="form-control" accept=".jpg,.jpeg,.png" />
                        @php $existingImage2 = $engagement->documents->firstWhere('type', 'image_2'); @endphp
                        @if($existingImage2)
                            @php
                                $path = str_replace('public/', '', $existingImage2->file_path);
                                $fileUrl = '/storage/' . ltrim($path, '/');
                            @endphp
                            <div class="mt-2">
                                <small class="text-muted">Current Image 2:</small>
                                <div class="border rounded mt-1 p-2 text-center">
                                    <a href="{{ $fileUrl }}" target="_blank">
                                        <img src="{{ $fileUrl }}" alt="Image 2" class="img-fluid" style="max-height:120px; width:auto;" />
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="col-md-4 mt-2">
                        <label class="form-label">Image 3</label>
                        <input type="file" name="image_3" class="form-control" accept=".jpg,.jpeg,.png" />
                        @php $existingImage3 = $engagement->documents->firstWhere('type', 'image_3'); @endphp
                        @if($existingImage3)
                            @php
                                $path = str_replace('public/', '', $existingImage3->file_path);
                                $fileUrl = '/storage/' . ltrim($path, '/');
                            @endphp
                            <div class="mt-2">
                                <small class="text-muted">Current Image 3:</small>
                                <div class="border rounded mt-1 p-2 text-center">
                                    <a href="{{ $fileUrl }}" target="_blank">
                                        <img src="{{ $fileUrl }}" alt="Image 3" class="img-fluid" style="max-height:120px; width:auto;" />
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="col-md-12 mt-3 d-flex justify-content-end">
                        <a href="{{ route('social-engagement.show', $engagement->id) }}" class="btn btn-outline-secondary me-2">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update Event</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

