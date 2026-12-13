@extends('admin.layout')

@section('title', 'Evacuation Center Management')
@section('page-heading', 'Evacuation Center Management')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/evacuation-centers.css') }}">
@endpush

@section('content')
<div class="ec-page">

    <div class="ec-heading">
        <div>
            <h2>Evacuation Center Management</h2>
            <p>Manage evacuation facilities assigned to your barangay.</p>
        </div>

        <a href="{{ route('admin.evacuation-centers.create') }}"
           class="ec-button primary">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            Register Center
        </a>
    </div>

    @if (session('success'))
        <div class="ec-alert success" role="status">
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="ec-alert error" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="ec-toolbar">
        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" id="centerSearch"
                   placeholder="Search center name or location..."
                   aria-label="Search evacuation centers">
        </div>

        <select id="statusFilter" aria-label="Filter by status">
            <option value="All">All Statuses</option>
            <option value="Available">Available</option>
            <option value="Full">Full</option>
            <option value="Unavailable">Unavailable</option>
            <option value="Under Maintenance">Under Maintenance</option>
        </select>

        <select id="sortFilter" aria-label="Sort evacuation centers">
            <option value="name">Sort: Center Name</option>
            <option value="occupancy">Sort: Occupancy</option>
            <option value="capacity">Sort: Capacity</option>
        </select>

        <button type="button" class="ec-button secondary" id="refreshCenters">
            <i class="fa-solid fa-rotate" aria-hidden="true"></i>
            Reset Filters
        </button>
    </div>

    <div class="ec-stats">

        <div class="ec-stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-house" aria-hidden="true"></i>
            </div>
            <div>
                <small>Total Centers</small>
                <h2>{{ $totalCenters }}</h2>
            </div>
        </div>

        <div class="ec-stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-users" aria-hidden="true"></i>
            </div>
            <div>
                <small>Total Capacity</small>
                <h2>{{ number_format($totalCapacity) }}</h2>
            </div>
        </div>

        <div class="ec-stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-user-group" aria-hidden="true"></i>
            </div>
            <div>
                <small>Total Occupants</small>
                <h2>{{ number_format($totalOccupants) }}</h2>
            </div>
        </div>

        <div class="ec-stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
            </div>
            <div>
                <small>Available Slots</small>
                <h2>{{ number_format($availableSlots) }}</h2>
            </div>
        </div>

    </div>

    <div class="occupancy-card">
        <div class="occupancy-heading">
            <div>
                <h4>Overall Occupancy</h4>
                <small>
                    {{ $totalOccupants }} occupants across
                    {{ $totalCenters }} centers
                </small>
            </div>

            <strong>{{ $occupancyPercentage ?? 0 }}% Occupied</strong>
        </div>

        <div class="occupancy-track"
             role="progressbar"
             aria-label="Overall occupancy"
             aria-valuemin="0"
             aria-valuemax="100"
             aria-valuenow="{{ $occupancyPercentage ?? 0 }}">
            <div style="width: {{ min(100, $occupancyPercentage ?? 0) }}%"></div>
        </div>
    </div>

    <div class="ec-table-card">

        <div class="ec-table-heading">
            <div>
                <h3>Evacuation Center List</h3>
                <p>Facilities registered under your barangay.</p>
            </div>

            <span class="ec-count">
                {{ $centers->total() }} registered
            </span>
        </div>

        <div class="table-responsive">
            <table class="ec-table" id="centerTable">
                <thead>
                    <tr>
                        <th scope="col">Center Name</th>
                        <th scope="col">Location</th>
                        <th scope="col">Facility Type</th>
                        <th scope="col">Capacity</th>
                        <th scope="col">Occupants</th>
                        <th scope="col">Available</th>
                        <th scope="col">Occupancy</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>

                <tbody id="centerTableBody">

                    @forelse ($centers as $center)
                        @php
                            $occPct = (int) ($center->occupancy_percentage ?? ($center->capacity > 0 ? round(($center->current_occupants / $center->capacity) * 100) : 0));
                        @endphp
                        <tr
                            data-name="{{ strtolower($center->center_name) }}"
                            data-location="{{ strtolower($center->purok) }}"
                            data-status="{{ $center->status }}"
                            data-capacity="{{ $center->capacity }}"
                            data-occupancy="{{ $occPct }}"
                        >
                            <td>
                                <strong>{{ \Illuminate\Support\Str::title($center->center_name) }}</strong>
                                <small class="table-subtitle">
                                    {{ $center->contact_person ?: 'No contact person' }}
                                </small>
                            </td>

                            <td>{{ $center->purok }}</td>

                            <td>{{ $center->facility_type }}</td>

                            <td>{{ number_format($center->capacity) }}</td>

                            <td>{{ number_format($center->current_occupants) }}</td>

                            <td>{{ number_format($center->available_slots) }}</td>

                            <td>
                                <div class="table-occupancy">
                                    <span>{{ $occPct }}%</span>
                                    <div class="mini-track">
                                        <div style="width: {{ min(100, $occPct) }}%"></div>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="status-badge
                                    {{ strtolower(str_replace(' ', '-', $center->status)) }}">
                                    {{ $center->status }}
                                </span>
                            </td>

                            <td>
                                <div class="ec-actions">

                                    <a href="{{ route('admin.evacuation-centers.show', $center->id) }}"
                                       class="action-button view">
                                        View
                                    </a>

                                    <a href="{{ route('admin.evacuation-centers.edit', $center->id) }}"
                                       class="action-button edit">
                                        Edit
                                    </a>

                                    <form action="{{ route('admin.evacuation-centers.destroy', $center->id) }}"
                                          method="POST"
                                          class="delete-center-form">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="action-button delete"
                                                data-center-name="{{ $center->center_name }}">
                                            Delete
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="server-empty-row">
                            <td colspan="9" class="empty-message">
                                No evacuation centers have been registered
                                for your barangay yet.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        <p id="emptyCenters" class="empty-message" hidden>
            No matching evacuation centers found.
        </p>

        <div class="ec-pagination">
            {{ $centers->links() }}
        </div>

    </div>

</div>
@endsection

@push('scripts')
<script src="{{ asset('js/evacuation-centers.js') }}" defer></script>
@endpush