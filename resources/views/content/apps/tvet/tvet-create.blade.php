@extends('layouts/layoutMaster')

@section('title', 'Create TVET Entry')

@section('vendor-style')
@vite([
  'resources/assets/vendor/libs/flatpickr/flatpickr.scss'
])
@endsection

@section('vendor-script')
@vite([
  'resources/assets/vendor/libs/flatpickr/flatpickr.js'
])
@endsection

@section('page-script')
@vite(['resources/assets/js/tvet.js'])
@endsection

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">Create TVET Entry</h4>
                <p class="text-muted mb-0">Enter new TVET records and upload required documents.</p>
            </div>
            <a href="{{ route('tvet-index') }}" class="btn btn-outline-secondary">Back to TVET List</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div id="tvet-form-alerts">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>There were validation problems:</strong>
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
            </div>

            <form id="tvetForm" method="POST" action="{{ route('tvet.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="row">
                    <div class="col-xl-12">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">A. Identification Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label" for="full_name">Name</label>
                                        <input id="full_name" name="full_name" class="form-control" type="text" value="{{ old('full_name') }}" required />
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label" for="sex">Gender</label>
                                        <select id="sex" name="sex" class="form-select" required>
                                            <option value="">Select</option>
                                            <option value="male" {{ old('sex') == 'male' ? 'selected' : '' }}>Male</option>
                                            <option value="female" {{ old('sex') == 'female' ? 'selected' : '' }}>Female</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label" for="age">Age</label>
                                        <input id="age" name="age" class="form-control" type="number" min="1" max="120" value="{{ old('age') }}" required />
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label" for="cnic">CNIC No</label>
                                        <input id="cnic" name="cnic" class="form-control" type="text" value="{{ old('cnic') }}" placeholder="xxxxx-xxxxxxx-x" required />
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label" for="disability">Disability</label>
                                        <select id="disability" name="disability" class="form-select" required>
                                            <option value="">Select</option>
                                            <option value="1" {{ old('disability') == '1' ? 'selected' : '' }}>Yes</option>
                                            <option value="0" {{ old('disability') == '0' ? 'selected' : '' }}>No</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row g-3 mt-3">
                                    <div class="col-md-4">
                                        <label class="form-label" for="education_level">Education Level</label>
                                        <input id="education_level" name="education_level" class="form-control" type="text" value="{{ old('education_level') }}" required />
                                    </div>
                                    


<div class="col-md-4">
    <label class="form-label" for="training_trade">Training Trade</label>
    <select id="training_trade" name="training_trade" class="form-select" required>
        <option value="">Select Trade</option>
        @foreach($trades as $trade)
            <option value="{{ $trade->name }}" {{ old('training_trade') == $trade->name ? 'selected' : '' }}>{{ $trade->name }}</option>
        @endforeach
    </select>
</div>


                                    <div class="col-md-4">
                                        <label class="form-label" for="contact_no">Contact No</label>
                                        <input id="contact_no" name="contact_no" class="form-control" type="text" value="{{ old('contact_no') }}" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Location</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label" for="district_id">District</label>
                                        <select id="district_id" name="district_id" class="form-select" required>
                                            <option value="">Select District</option>
                                            @foreach($districts as $district)
                                                <option value="{{ $district->id }}" {{ old('district_id') == $district->id ? 'selected' : '' }}>{{ $district->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label" for="tehsil_id">Tehsil</label>
                                        <select id="tehsil_id" name="tehsil_id" class="form-select" required>
                                            <option value="">Select Tehsil</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label" for="uc_id">UC</label>
                                        <select id="uc_id" name="uc_id" class="form-select" required>
                                            <option value="">Select UC</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label" for="village_id">Village</label>
                                        <select id="village_id" name="village_id" class="form-select" required>
                                            <option value="">Select Village</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">B. Training and Post-Training Plan</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label" for="current_working_status">Current working status</label>
                                        <select id="current_working_status" name="current_working_status" class="form-select" required>
                                            <option value="">Select</option>
                                            <option value="employed" {{ old('current_working_status') == 'employed' ? 'selected' : '' }}>Employed</option>
                                            <option value="self_employed" {{ old('current_working_status') == 'self_employed' ? 'selected' : '' }}>Self-employed</option>
                                            <option value="unemployed" {{ old('current_working_status') == 'unemployed' ? 'selected' : '' }}>Unemployed</option>
                                        </select>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label" for="nature_of_work">Nature of work</label>
                                        <input id="nature_of_work" name="nature_of_work" class="form-control" type="text" value="{{ old('nature_of_work') }}" />
                                    </div>
                                </div>
                                <div class="row g-3 mt-3">
                                    <div class="col-md-4">
                                        <label class="form-label" for="current_monthly_income">Current Monthly Income (PKR)</label>
                                        <input id="current_monthly_income" name="current_monthly_income" class="form-control" type="number" step="0.01" value="{{ old('current_monthly_income') }}" />
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="post_training_plan">Post-training plan</label>
                                        <select id="post_training_plan" name="post_training_plan" class="form-select" required>
                                            <option value="">Select</option>
                                            <option value="employment" {{ old('post_training_plan') == 'employment' ? 'selected' : '' }}>Employment</option>
                                            <option value="self_employment" {{ old('post_training_plan') == 'self_employment' ? 'selected' : '' }}>Self-employment</option>
                                            <option value="business" {{ old('post_training_plan') == 'business' ? 'selected' : '' }}>Business</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="expected_monthly_income">Expected monthly income (PKR)</label>
                                        <input id="expected_monthly_income" name="expected_monthly_income" class="form-control" type="number" step="0.01" value="{{ old('expected_monthly_income') }}" />
                                    </div>
                                </div>

                                <div class="row g-3 mt-3 plan-dependent employment-only d-none">
                                    <div class="col-md-12">
                                        <label class="form-label" for="potential_employers">If employment, name of potential employers</label>
                                        <textarea id="potential_employers" name="potential_employers" class="form-control">{{ old('potential_employers') }}</textarea>
                                    </div>
                                </div>


                               



                                <div class="row g-3 mt-3 plan-dependent self-employment-only d-none">
                                    <div class="col-md-6">
                                        <label class="form-label" for="self_employment_supporter">If self-employment: name supporter in establishing start-up initiative</label>
                                        <input id="self_employment_supporter" name="self_employment_supporter" class="form-control" type="text" value="{{ old('self_employment_supporter') }}" />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="self_employment_location">Proposed place/location of start-up initiative</label>
                                        <input id="self_employment_location" name="self_employment_location" class="form-control" type="text" value="{{ old('self_employment_location') }}" />
                                    </div>
                                </div>

                                <div class="row g-3 mt-3 plan-dependent business-only d-none">
                                    <div class="col-md-12">
                                        <label class="form-label" for="business_name">If business, name of business</label>
                                        <input id="business_name" name="business_name" class="form-control" type="text" value="{{ old('business_name') }}" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">C. Livelihood Team Assessment and Recommendations</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-12">
                                        <label class="form-label">1. Does the nominated member completed TVET course from any other organization?</label>
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="radio" name="completed_tvet_course" id="completed_tvet_course_yes" value="1" {{ old('completed_tvet_course') == '1' ? 'checked' : '' }} required>
                                            <label class="form-check-label" for="completed_tvet_course_yes">Yes</label>
                                        </div>
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="radio" name="completed_tvet_course" id="completed_tvet_course_no" value="0" {{ old('completed_tvet_course') == '0' ? 'checked' : '' }} required>
                                            <label class="form-check-label" for="completed_tvet_course_no">No</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="row g-3 mt-3 course-organization d-none">
                                    <div class="col-md-12">
                                        <label class="form-label" for="completed_tvet_organization">Mention the name of the organization</label>
                                        <input id="completed_tvet_organization" name="completed_tvet_organization" class="form-control" type="text" value="{{ old('completed_tvet_organization') }}" />
                                    </div>
                                </div>
                                <div class="row g-3 mt-3">
                                    <div class="col-md-6">
                                        <label class="form-label">2. Is the age of nominated trainee between 18-35 years?</label>
                                        <select name="age_between_18_35" class="form-select" required>
                                            <option value="">Select</option>
                                            <option value="1" {{ old('age_between_18_35') == '1' ? 'selected' : '' }}>Yes</option>
                                            <option value="0" {{ old('age_between_18_35') == '0' ? 'selected' : '' }}>No</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">3. Is the nominated trainee mentally and physically fit for the proposed training?</label>
                                        <select name="fitness" class="form-select" required>
                                            <option value="">Select</option>
                                            <option value="1" {{ old('fitness') == '1' ? 'selected' : '' }}>Yes</option>
                                            <option value="0" {{ old('fitness') == '0' ? 'selected' : '' }}>No</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row g-3 mt-3">
                                    <div class="col-md-6">
                                        <label class="form-label">4. Is the market situation/opportunity suitable for the proposed trade?</label>
                                        <select name="market_suitable" class="form-select" required>
                                            <option value="">Select</option>
                                            <option value="1" {{ old('market_suitable') == '1' ? 'selected' : '' }}>Yes</option>
                                            <option value="0" {{ old('market_suitable') == '0' ? 'selected' : '' }}>No</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">5. Is the nominee willing and able to attend the training course for the full intended duration?</label>
                                        <select name="attend_full_duration" class="form-select" required>
                                            <option value="">Select</option>
                                            <option value="1" {{ old('attend_full_duration') == '1' ? 'selected' : '' }}>Yes</option>
                                            <option value="0" {{ old('attend_full_duration') == '0' ? 'selected' : '' }}>No</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row g-3 mt-3">
                                    <div class="col-md-6">
                                        <label class="form-label">6. Is the nominee willing and able to travel from the village to training institute out of province or city?</label>
                                        <select name="travel_training" class="form-select" required>
                                            <option value="">Select</option>
                                            <option value="1" {{ old('travel_training') == '1' ? 'selected' : '' }}>Yes</option>
                                            <option value="0" {{ old('travel_training') == '0' ? 'selected' : '' }}>No</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="livelihood_remarks">Remarks by the Livelihood Team</label>
                                        <textarea id="livelihood_remarks" name="livelihood_remarks" class="form-control">{{ old('livelihood_remarks') }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Documents</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="cnic_front">CNIC Front</label>
                                        <input id="cnic_front" name="cnic_front" class="form-control" type="file" accept="image/*,.pdf" required />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="cnic_back">CNIC Back</label>
                                        <input id="cnic_back" name="cnic_back" class="form-control" type="file" accept="image/*,.pdf" required />
                                    </div>
                                </div>
                                <div class="row g-3 mt-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="father_cnic_front">Father CNIC Front</label>
                                        <input id="father_cnic_front" name="father_cnic_front" class="form-control" type="file" accept="image/*,.pdf" required />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="father_cnic_back">Father CNIC Back</label>
                                        <input id="father_cnic_back" name="father_cnic_back" class="form-control" type="file" accept="image/*,.pdf" required />
                                    </div>
                                </div>
                                <div class="row g-3 mt-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="domicile_certificate">Local / Domicile Certificate</label>
                                        <input id="domicile_certificate" name="domicile_certificate" class="form-control" type="file" accept="image/*,.pdf" required />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="passport_photo">Passport Size Photo</label>
                                        <input id="passport_photo" name="passport_photo" class="form-control" type="file" accept="image/*" required />
                                    </div>
                                </div>
                                <div class="row g-3 mt-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="academic_certificates">Academic Certificates (multiple)</label>
                                        <input id="academic_certificates" name="academic_certificates[]" class="form-control" type="file" accept="image/*,.pdf" multiple required />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="police_verification_certificate">Police Verification Certificate</label>
                                        <input id="police_verification_certificate" name="police_verification_certificate" class="form-control" type="file" accept="image/*,.pdf" required />
                                    </div>
                                </div>
                                <div class="row g-3 mt-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="stamp_paper">Stamp Paper</label>
                                        <input id="stamp_paper" name="stamp_paper" class="form-control" type="file" accept="image/*,.pdf" required />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <button type="submit" class="btn btn-primary">Create TVET Entry</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
