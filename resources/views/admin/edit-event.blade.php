@extends('admin.layout')

@section('title', 'Edit Disaster / Event')
@section('page-heading', 'Edit Disaster / Event')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/disaster-management.css') }}">
@endpush

@section('content')

<div class="disaster-content">

    <div class="page-heading">
        <h2>Edit Disaster / Event</h2>
        <p>Update the information for {{ $event->event_name }}.</p>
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
            <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
            Edit Event Information
        </div>

        <form method="POST"
              action="{{ route('admin.disaster-management.events.update', $event->id) }}"
              class="event-form">

            @csrf
            @method('PUT')

            <div class="form-grid">

                <div class="form-group full-width">
                    <label for="event_name">Event Name <span aria-hidden="true">*</span></label>

                    <input
                        type="text"
                        id="event_name"
                        name="event_name"
                        value="{{ old('event_name', $event->event_name) }}"
                        required
                        maxlength="255"
                    >

                    @error('event_name')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="event_type">Event Type <span aria-hidden="true">*</span></label>

                    <select name="event_type" id="event_type" required>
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
                                @selected(old('event_type', $event->event_type) === $type)>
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
                        @foreach(['Low', 'Moderate', 'High', 'Critical', 'Catastrophic'] as $severity)
                            <option value="{{ $severity }}"
                                @selected(old('severity', $event->severity) === $severity)>
                                {{ $severity }}
                            </option>
                        @endforeach
                    </select>

                    @error('severity')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="status">Status <span aria-hidden="true">*</span></label>

                    <select name="status" id="status" required>
                        @foreach(['Active', 'Monitoring', 'Resolved', 'Closed', 'Scheduled'] as $status)
                            <option value="{{ $status }}"
                                @selected(old('status', $event->status) === $status)>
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
                        value="{{ old('event_date', optional($event->event_date)->format('Y-m-d\TH:i') ?? $event->event_date) }}"
                        required
                    >

                    @error('event_date')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group full-width">
                    <label for="description">Description</label>

                    <textarea
                        name="description"
                        id="description"
                        rows="5"
                    >{{ old('description', $event->description) }}</textarea>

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
                    >{{ old('notes', $event->notes) }}</textarea>

                    @error('notes')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

            </div>

            <div class="form-actions">

                <a href="{{ route('admin.disaster-management.events.show', $event->id) }}"
                   class="btn-light">
                    Cancel
                </a>

                <button type="submit" class="btn-primary">
                    Save Changes
                </button>

            </div>

        </form>

    </div>

</div>

@endsection