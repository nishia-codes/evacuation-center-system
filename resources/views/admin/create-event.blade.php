@extends('admin.layout')

@section('title', 'Create Disaster / Event')
@section('page-heading', 'Create Disaster / Event')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/disaster-management.css') }}">
@endpush

@section('content')

<div class="disaster-content">

    <div class="page-heading">
        <h2>Create Disaster / Event</h2>
        <p>Register a new disaster or emergency event for your barangay.</p>
    </div>

    @if($errors->any())
        <div class="alert alert-error" role="alert">
            <strong>Please correct the following errors:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="form-panel">

        <div class="form-title">
            <i class="fa-regular fa-clipboard" aria-hidden="true"></i>
            Event Information
        </div>

        <form method="POST"
              action="{{ route('admin.disaster-management.store') }}"
              class="event-form">

            @csrf

            <div class="form-grid">

                <div class="form-group full-width">
                    <label for="event_name">
                        Event Name <span aria-hidden="true">*</span>
                    </label>

                    <input
                        type="text"
                        id="event_name"
                        name="event_name"
                        value="{{ old('event_name') }}"
                        maxlength="255"
                        required
                        aria-describedby="event_name_error"
                        placeholder="Example: Super Typhoon Odette"
                    >

                    @error('event_name')
                        <small class="field-error" id="event_name_error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="event_type">Event Type <span aria-hidden="true">*</span></label>

                    <select name="event_type" id="event_type" required>
                        <option value="">Select event type</option>

                        @foreach([
                            'Typhoon',
                            'Super Typhoon',
                            'Tropical Depression',
                            'Tropical Storm',
                            'Severe Tropical Storm',
                            'Flood',
                            'Fire',
                            'Earthquake',
                            'Landslide',
                            'Storm Surge',
                            'Other'
                        ] as $type)
                            <option value="{{ $type }}"
                                @selected(old('event_type') === $type)>
                                {{ $type }}
                            </option>
                        @endforeach
                    </select>

                    @error('event_type')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="severity">Severity <span aria-hidden="true">*</span></label>

                    <select name="severity" id="severity" required>
                        <option value="">Select severity</option>

                        @foreach(['Low', 'Moderate', 'High', 'Critical', 'Catastrophic'] as $severity)
                            <option value="{{ $severity }}"
                                @selected(old('severity') === $severity)>
                                {{ $severity }}
                            </option>
                        @endforeach
                    </select>

                    @error('severity')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="status">Initial Status <span aria-hidden="true">*</span></label>

                    <select name="status" id="status" required>
                        @foreach(['Active', 'Monitoring', 'Resolved', 'Closed', 'Scheduled'] as $status)
                            <option value="{{ $status }}"
                                @selected(old('status', 'Active') === $status)>
                                {{ $status }}
                            </option>
                        @endforeach
                    </select>

                    @error('status')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="event_date">Event Date and Time <span aria-hidden="true">*</span></label>

                    <input
                        type="datetime-local"
                        name="event_date"
                        id="event_date"
                        value="{{ old('event_date') }}"
                        required
                    >

                    @error('event_date')
                        <small class="field-error">{{ $message }}</small>
                    @enderror

                    <small>Enter the actual start date or scheduled date of the event.</small>
                </div>

                <div class="form-group full-width">
                    <label for="description">Description</label>

                    <textarea
                        name="description"
                        id="description"
                        rows="5"
                        maxlength="10000"
                        placeholder="Describe the disaster, affected locations, and reported situation."
                    >{{ old('description') }}</textarea>

                    @error('description')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group full-width">
                    <label for="notes">Additional Notes</label>

                    <textarea
                        name="notes"
                        id="notes"
                        rows="4"
                        maxlength="10000"
                        placeholder="Enter additional notes or observations."
                    >{{ old('notes') }}</textarea>

                    @error('notes')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

            </div>

            <div class="form-actions">

                <a href="{{ route('admin.disaster-management') }}"
                   class="btn-light">
                    Cancel
                </a>

                <button type="reset" class="btn-light">
                    Clear Form
                </button>

                <button type="submit" class="btn-primary">
                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                    Create Event
                </button>

            </div>

        </form>

    </div>

</div>

@endsection