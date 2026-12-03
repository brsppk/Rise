@extends('layouts/layoutMaster')

@section('title', 'Create Social Engagement')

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

    districtSelect?.addEventListener('change', function() {
        tehsilSelect.innerHTML = '<option value="">Select Tehsil</option>';
        if (this.value) {
            fetch(`/get-igg-tehsils/${this.value}`).then(res => res.json()).then(data => {
                data.forEach(item => {
                    const option = document.createElement('option');
                    option.value = item.id;
                    option.textContent = item.name;
                    tehsilSelect.appendChild(option);
                });
            });
        }
    });

    // if a district is already selected (e.g., district user), load tehsils on page load
    if (districtSelect?.value) {
        const event = new Event('change');
        districtSelect.dispatchEvent(event);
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

    // toggle participants section based on event type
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
            // reindex names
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
        // initial visibility
        if (shouldShowParticipants(eventTypeSelect.value)) participantsSection.style.display = 'block';
        else participantsSection.style.display = 'none';
    }
});
</script>
@endsection

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">Create New Social Engagement Event</h4>
                
            </div>
            <a href="{{ route('social-engagement.index') }}" class="btn btn-outline-secondary">Back to List</a>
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

            <form method="POST" action="{{ route('social-engagement.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Level <span class="text-danger">*</span></label>
                        <select name="event_level" class="form-select" required>
                            <option value="">Select</option>
                            <option value="Division">Provisional</option>
                            <option value="Division">Division</option>
                            <option value="District">District</option>
                            <option value="Tehsil">Tehsil</option>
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
                                    <option value="{{ $district->id }}">{{ $district->name }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Tehsil <span class="text-danger">*</span></label>
                        <select id="tehsil_id" name="tehsil_id" class="form-select" required>
                            <option value="">Select Tehsil</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Nature of activity <span class="text-danger">*</span></label>
                        <select name="event_type" class="form-select" required>
                            <option value="">Select</option>
                            <option value="Themetic seminar">Themetic seminar</option>
                            <option value="Sports Actvity">Sports Actvity</option>
                            <option value="JDDC">JDDC</option>
                            <option value="District Netowrk Meeting">District Netowrk Meeting</option>
                            <option value="Training">Training</option>
                            <option value="Themetic seminar Inception">Themetic seminar Inception</option>
                            <option value="Culture event">Culture event</option>
                            <option value="Staff Orientation">Staff Orientation</option>
                            <option value="Launching">Launching</option>
                            <option value="Exposure visit">Exposure visit</option>
                        </select>
                    </div>

                    <div class="col-md-12 mt-3">
                        <label class="form-label">Event Description <span class="text-danger">*</span></label>
                        <textarea name="activity_title" class="form-control" rows="3" required>{{ old('activity_title') }}</textarea>
                    </div>

                    <div class="col-md-3 mt-3">
                        <label class="form-label">Event Date <span class="text-danger">*</span></label>
                        <input type="date" name="activity_date" class="form-control" value="{{ old('activity_date') }}" required />
                    </div>

                    <div class="col-md-9 mt-3">
                        <label class="form-label">Held Venue <span class="text-danger">*</span></label>
                        <input type="text" name="venue" class="form-control" value="{{ old('venue') }}" required />
                    </div>

                    <div class="col-md-3 mt-3">
                        <label class="form-label">Participants Male <span class="text-danger">*</span></label>
                        <input type="number" id="attendance_male" name="attendance_male" class="form-control" value="{{ old('attendance_male', 0) }}" min="0" required />
                    </div>

                    <div class="col-md-3 mt-3">
                        <label class="form-label">Participants Female <span class="text-danger">*</span></label>
                        <input type="number" id="attendance_female" name="attendance_female" class="form-control" value="{{ old('attendance_female', 0) }}" min="0" required />
                    </div>

                    <div class="col-md-3 mt-3">
                        <label class="form-label">Total Participants <span class="text-danger">*</span></label>
                        <input type="number" id="total_participants" name="total_participants" class="form-control" value="{{ old('total_participants', 0) }}" min="0" required readonly />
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

                    <div id="participantsSection" class="col-md-12 mt-3" style="display:none;">
                        <label class="form-label">Participants / Guests</label>
                        <div id="participantList"></div>
                        <div class="mt-2">
                            <button type="button" id="addParticipant" class="btn btn-outline-primary btn-sm">Add Participant</button>
                        </div>
                    </div>

                    <div class="col-md-4 mt-2">
                        <label class="form-label">Image 1<span class="text-danger">*</span></label>
                        <input type="file" name="image_1" class="form-control" accept=".jpg,.jpeg,.png" required  />
                    </div>
                    <div class="col-md-4 mt-2">
                        <label class="form-label">Image 2</label>
                        <input type="file" name="image_2" class="form-control" accept=".jpg,.jpeg,.png" />
                    </div>
                    <div class="col-md-4 mt-2">
                        <label class="form-label">Image 3</label>
                        <input type="file" name="image_3" class="form-control" accept=".jpg,.jpeg,.png" />
                    </div>

                    <div class="col-md-12 mt-3 d-flex justify-content-end">
                        <a href="{{ route('social-engagement.index') }}" class="btn btn-outline-secondary me-2">Cancel</a>
                        <button type="submit" class="btn btn-primary">Create Event</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

