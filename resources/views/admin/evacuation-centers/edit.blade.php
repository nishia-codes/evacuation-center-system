@extends('admin.layout')

@section('title', 'Edit Evacuation Center')
@section('page-heading', 'Evacuation Center Management')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/evacuation-centers.css') }}">
@endpush

@section('content')
<div class="ec-page">

    <div class="ec-heading">
        <div>
            <h2>Edit Evacuation Center</h2>
            <p>Update the information of this registered facility.</p>
        </div>

        <a href="{{ route('admin.evacuation-centers.index') }}"
           class="ec-button secondary">Back</a>
    </div>

    @if ($errors->any())
        <div class="ec-alert error" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="register-card">
        <div class="register-card-heading">
            <i class="fa-solid fa-pen" aria-hidden="true"></i>
            <h3>Update Center Information</h3>
        </div>

        <form action="{{ route('admin.evacuation-centers.update', $center->id) }}"
              method="POST">
            @csrf
            @method('PUT')

            <div class="ec-form-grid">

                <div class="form-group">
                    <label for="center_name">Center Name *</label>
                    <input type="text" id="center_name" name="center_name"
                           value="{{ old('center_name', $center->center_name) }}"
                           required maxlength="150">
                </div>

                <div class="form-group">
                    <label for="contact_person">Contact Person</label>
                    <input type="text" id="contact_person" name="contact_person"
                           value="{{ old('contact_person', $center->contact_person) }}"
                           maxlength="150">
                </div>

                <div class="form-group">
                    <label for="purok">Location / Purok *</label>
                    <select id="purok" name="purok" required>
                        @foreach (['Purok 1', 'Purok 2', 'Purok 3'] as $purok)
                            <option value="{{ $purok }}"
                                @selected(old('purok', $center->purok) === $purok)>
                                {{ $purok }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="contact_number">Contact Number</label>
                    <input type="tel" id="contact_number" name="contact_number"
                           value="{{ old('contact_number', $center->contact_number) }}"
                           maxlength="30">
                </div>

                <div class="form-group">
                    <label for="facility_type">Facility Type *</label>
                    <select id="facility_type" name="facility_type" required>
                        @foreach (['Hall', 'School', 'Daycare', 'Office', 'Clinic'] as $type)
                            <option value="{{ $type }}"
                                @selected(old('facility_type', $center->facility_type) === $type)>
                                {{ $type }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="status">Status *</label>
                    <select id="status" name="status" required>
                        @foreach (['Available', 'Full', 'Unavailable', 'Under Maintenance'] as $status)
                            <option value="{{ $status }}"
                                @selected(old('status', $center->status) === $status)>
                                {{ $status }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="capacity">Maximum Capacity *</label>
                    <input type="number" id="capacity" name="capacity"
                           value="{{ old('capacity', $center->capacity) }}"
                           min="1" max="100000" required>
                </div>

                <div class="form-group">
                    <label>Current Occupants</label>
                    <input type="number" value="{{ $center->current_occupants }}"
                           disabled>
                    <small>Automatically calculated from evacuation records.</small>
                </div>

                <div class="form-group full-width">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="4"
                              maxlength="5000">{{ old('notes', $center->notes) }}</textarea>
                </div>

            </div>

            <div class="register-actions">
                <a href="{{ route('admin.evacuation-centers.index') }}"
                   class="ec-button secondary">Cancel</a>

                <button type="submit" class="ec-button primary">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/evacuation-centers.js') }}" defer></script>
@endpush