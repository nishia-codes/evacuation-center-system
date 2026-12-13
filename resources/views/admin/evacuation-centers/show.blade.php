@extends('admin.layout')

@section('title', 'Evacuation Center Details')
@section('page-heading', 'Evacuation Center Management')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/evacuation-centers.css') }}">
@endpush

@section('content')
<div class="ec-page">

    <div class="ec-heading">
        <div>
            <h2>{{ $center->center_name }}</h2>
            <p>Evacuation center information and capacity.</p>
        </div>

        <div class="ec-heading-actions">
            <a href="{{ route('admin.evacuation-centers.edit', $center->id) }}"
               class="ec-button primary">
                <i class="fa-solid fa-pen" aria-hidden="true"></i>
                Edit Center
            </a>

            <a href="{{ route('admin.evacuation-centers.index') }}"
               class="ec-button secondary">Back</a>
        </div>
    </div>

    <div class="detail-card">
        <div class="detail-heading">
            <i class="fa-solid fa-house-medical" aria-hidden="true"></i>
            <h3>Facility Information</h3>
        </div>

        <div class="detail-grid">
            <div>
                <small>Center Name</small>
                <strong>{{ $center->center_name }}</strong>
            </div>

            <div>
                <small>Location / Purok</small>
                <strong>{{ $center->purok }}</strong>
            </div>

            <div>
                <small>Facility Type</small>
                <strong>{{ $center->facility_type }}</strong>
            </div>

            <div>
                <small>Contact Person</small>
                <strong>{{ $center->contact_person ?: 'Not provided' }}</strong>
            </div>

            <div>
                <small>Contact Number</small>
                <strong>{{ $center->contact_number ?: 'Not provided' }}</strong>
            </div>

            <div>
                <small>Status</small>
                <strong>
                    <span class="status-badge {{ strtolower(str_replace(' ', '-', $center->status)) }}">
                        {{ $center->status }}
                    </span>
                </strong>
            </div>

            <div>
                <small>Maximum Capacity</small>
                <strong>{{ number_format($center->capacity) }} persons</strong>
            </div>

            <div>
                <small>Current Occupants</small>
                <strong>{{ number_format($center->current_occupants) }} persons</strong>
            </div>

            <div>
                <small>Available Slots</small>
                <strong>{{ number_format($center->available_slots) }} persons</strong>
            </div>

            <div>
                <small>Occupancy Rate</small>
                <strong>{{ $center->occupancy_percentage }}%</strong>
            </div>

            <div class="detail-full">
                <small>Additional Notes</small>
                <p>{{ $center->notes ?: 'No additional notes.' }}</p>
            </div>

            <div>
                <small>Registered On</small>
                <strong>{{ $center->created_at->format('F d, Y h:i A') }}</strong>
            </div>

            <div>
                <small>Last Updated</small>
                <strong>{{ $center->updated_at->format('F d, Y h:i A') }}</strong>
            </div>
        </div>

        <div class="detail-progress">
            <div class="occupancy-heading">
                <strong>Center Occupancy</strong>
                <span>{{ $center->occupancy_percentage }}%</span>
            </div>

            <div class="occupancy-track"
                 role="progressbar"
                 aria-label="Center occupancy"
                 aria-valuemin="0"
                 aria-valuemax="100"
                 aria-valuenow="{{ $center->occupancy_percentage }}">
                <div style="width: {{ min(100, $center->occupancy_percentage) }}%"></div>
            </div>
        </div>
    </div>

</div>
@endsection