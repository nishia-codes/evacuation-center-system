@extends('admin.layout')

@section('title', 'Register Evacuation Center')
@section('page-heading', 'Evacuation Center Management')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/evacuation-centers.css') }}">
@endpush

@section('content')
<div class="ec-page">

    <div class="ec-heading">
        <div>
            <h2>Register Evacuation Center</h2>
            <p>Register a facility belonging to your assigned barangay.</p>
        </div>
        <a href="{{ route('admin.evacuation-centers.index') }}"
           class="ec-button secondary">Back to Centers</a>
    </div>

    @if ($errors->any())
        <div class="ec-alert error" role="alert">
            <strong>Please correct the following errors:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="register-card">
        <div class="register-card-heading">
            <i class="fa-solid fa-house-medical" aria-hidden="true"></i>
            <h3>Center Information</h3>
        </div>

        <form action="{{ route('admin.evacuation-centers.store') }}"
              method="POST"
              id="registerCenterForm">
            @csrf

            <div class="ec-form-grid">

                <div class="form-group">
                    <label for="center_name">Center Name <span>*</span></label>
                    <input type="text" id="center_name" name="center_name"
                           value="{{ old('center_name') }}"
                           maxlength="150" required
                           placeholder="Enter center name">
                </div>

                <div class="form-group">
                    <label for="contact_person">Contact Person</label>
                    <input type="text" id="contact_person" name="contact_person"
                           value="{{ old('contact_person') }}"
                           maxlength="150"
                           placeholder="Enter contact person">
                </div>

                <div class="form-group">
                    <label for="purok">Location / Purok <span>*</span></label>
                    <select id="purok" name="purok" required>
                        <option value="">Select location / purok</option>
                        @foreach (['Purok 1', 'Purok 2', 'Purok 3'] as $purok)
                            <option value="{{ $purok }}"
                                @selected(old('purok') === $purok)>
                                {{ $purok }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="contact_number">Contact Number</label>
                    <input type="tel" id="contact_number"
                           name="contact_number"
                           value="{{ old('contact_number') }}"
                           maxlength="30"
                           placeholder="Enter contact number">
                </div>

                <div class="form-group">
                    <label for="facility_type">Type of Facility <span>*</span></label>
                    <select id="facility_type" name="facility_type" required>
                        <option value="">Select facility type</option>
                        @foreach (['Hall', 'School', 'Daycare', 'Office', 'Clinic'] as $type)
                            <option value="{{ $type }}"
                                @selected(old('facility_type') === $type)>
                                {{ $type }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="status">Initial Status <span>*</span></label>
                    <select id="status" name="status" required>
                        @foreach ([
                            'Available',
                            'Full',
                            'Unavailable',
                            'Under Maintenance'
                        ] as $status)
                            <option value="{{ $status }}"
                                @selected(old('status', 'Available') === $status)>
                                {{ $status }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="capacity">Maximum Capacity <span>*</span></label>
                    <input type="number" id="capacity" name="capacity"
                           value="{{ old('capacity') }}"
                           min="1" max="100000" required
                           placeholder="Enter maximum capacity">
                    <small>Maximum number of people the facility can accommodate.</small>
                </div>

                <div class="form-group">
                    <label>Current Occupants</label>
                    <input type="number" value="0" disabled>
                    <small>Calculated from evacuation records when that module is connected.</small>
                </div>

                <div class="form-group full-width">
                    <label for="notes">Additional Notes</label>
                    <textarea id="notes" name="notes" rows="4"
                              maxlength="5000"
                              placeholder="Enter additional information">{{ old('notes') }}</textarea>
                </div>

            </div>

            <div class="register-actions">
                <a href="{{ route('admin.evacuation-centers.index') }}"
                   class="ec-button secondary">Cancel</a>

                <button type="reset" class="ec-button secondary">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    Clear Form
                </button>

                <button type="submit" class="ec-button primary">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    Register Center
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/evacuation-centers.js') }}" defer></script>
@endpush