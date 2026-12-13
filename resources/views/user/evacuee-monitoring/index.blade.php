@extends('user.layout')

@section('title', 'Evacuee Monitoring')
@section('page-heading', 'Evacuee Monitoring & Movement')
@section('page-subtitle', 'Monitor evacuees and update their current location and status.')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/evacuation-records.css') }}">
@endpush

@section('content')

<div class="evac-page">

    @if(session('success'))
        <div class="alert alert-success" role="status">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning" role="alert">
            <i class="fa-solid fa-triangle-exclamation"></i>
            {{ session('warning') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-error" role="alert">
            <i class="fa-solid fa-circle-xmark"></i>
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-error" role="alert">
            <strong>Please check the following:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- SUMMARY CARDS --}}

    <section class="evac-stats" aria-label="Evacuation statistics">

        <article class="evac-stat-card">
            <div class="evac-stat-icon blue">
                <i class="fa-solid fa-people-group"></i>
            </div>
            <div>
                <span>Total Evacuation Records</span>
                <strong>{{ $totalRecords }}</strong>
            </div>
        </article>

        <article class="evac-stat-card">
            <div class="evac-stat-icon green">
                <i class="fa-solid fa-house-circle-check"></i>
            </div>
            <div>
                <span>Currently Evacuated</span>
                <strong>{{ $currentlyEvacuated }}</strong>
            </div>
        </article>

        <article class="evac-stat-card">
            <div class="evac-stat-icon orange">
                <i class="fa-solid fa-eye"></i>
            </div>
            <div>
                <span>For Monitoring</span>
                <strong>{{ $forMonitoring }}</strong>
            </div>
        </article>

        <article class="evac-stat-card">
            <div class="evac-stat-icon purple">
                <i class="fa-solid fa-right-left"></i>
            </div>
            <div>
                <span>Transferred</span>
                <strong>{{ $transferred }}</strong>
            </div>
        </article>

    </section>

    {{-- RECORD TABLE --}}

    <section class="evac-panel">

        <div class="evac-panel-header">

            <div>
                <h2>Active Evacuees</h2>
                <p>Household evacuation records within your barangay.</p>
            </div>

            <button type="button"
                    class="evac-primary-btn"
                    id="openRecordModal">
                <i class="fa-solid fa-plus"></i>
                Record Evacuation
            </button>

        </div>

        <form method="GET"
              action="{{ route('user.evacuee.monitoring') }}"
              class="evac-filters">

            <label class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Search household or family head">
            </label>

            <select name="center" aria-label="Filter by evacuation center">
                <option value="">All Centers</option>
                @foreach($centers as $center)
                    <option value="{{ $center->id }}"
                        @selected(request('center') == $center->id)>
                        {{ $center->center_name }}
                    </option>
                @endforeach
            </select>

            <select name="status" aria-label="Filter by status">
                <option value="">All Statuses</option>
                @foreach(['Evacuated', 'For Monitoring', 'Transferred', 'Returned Home'] as $status)
                    <option value="{{ $status }}"
                        @selected(request('status') === $status)>
                        {{ $status }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="evac-filter-btn">
                Filter
            </button>

            <a href="{{ route('user.evacuee.monitoring') }}"
               class="evac-reset-btn">
                Reset
            </a>

        </form>

        <div class="evac-table-wrapper">

            <table class="evac-table">

                <thead>
                    <tr>
                        <th>Household / Family Head</th>
                        <th>Members Present</th>
                        <th>Evacuation Center</th>
                        <th>Disaster / Event</th>
                        <th>Status</th>
                        <th>Last Update</th>
                        <th>Recorded By</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($records as $record)

                        @php
                            $presentCount = $record->members->where('is_present', true)->count();
                            $totalCount   = $record->members->count();
                            $lastUpdate   = ($record->updated_at && $record->updated_at->year > 0)
                                ? $record->updated_at
                                : (($record->created_at && $record->created_at->year > 0) ? $record->created_at : null);
                        @endphp

                        <tr>
                            <td>
                                <strong>
                                    {{ $record->household->household_head_name }}
                                </strong>
                                <small>
                                    {{ $record->household->household_code }}
                                </small>
                            </td>

                            <td>
                                <span class="member-count">
                                    {{ $presentCount }} / {{ $totalCount }}
                                </span>
                            </td>

                            <td>
                                {{ $record->evacuationCenter->center_name ?? '—' }}
                            </td>

                            <td>
                                {{ $record->disasterEvent->event_name ?? '—' }}
                            </td>

                            <td>
                                <span class="status-badge
                                    {{ $record->status === 'Evacuated' ? 'status-green' : '' }}
                                    {{ $record->status === 'For Monitoring' ? 'status-orange' : '' }}
                                    {{ $record->status === 'Transferred' ? 'status-blue' : '' }}
                                    {{ $record->status === 'Returned Home' ? 'status-gray' : '' }}">
                                    {{ $record->status }}
                                </span>
                            </td>

                            <td>
                                {{ $lastUpdate ? $lastUpdate->format('M d, Y h:i A') : '—' }}
                            </td>

                            <td>
                                {{ $record->recorder->name ?? 'Unknown' }}
                                @if($record->updater)
                                    <small>Updated by {{ $record->updater->name }}</small>
                                @endif
                            </td>

                            <td>
                                <div class="evac-actions">

                                    <a href="{{ route('user.evacuee.records.show', $record->id) }}"
                                       class="evac-small-btn view">
                                        <i class="fa-solid fa-eye"></i>
                                        View
                                    </a>

                                    <a href="{{ route('user.evacuee.records.show', [$record->id, 'edit' => 1]) }}"
                                       class="evac-small-btn edit">
                                        <i class="fa-solid fa-pen"></i>
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="{{ route('user.evacuee.records.destroy', $record->id) }}"
                                          onsubmit="return confirm('Delete this evacuation record?')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="evac-small-btn danger">
                                            <i class="fa-solid fa-trash"></i>
                                            Delete
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="empty-state">
                                <i class="fa-solid fa-folder-open"></i>
                                <strong>No evacuation records found.</strong>
                                <span>Record an evacuation to get started.</span>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="evac-pagination">
            {{ $records->links() }}
        </div>

    </section>

</div>

{{-- CREATE EVACUATION MODAL --}}

<div class="evac-modal-overlay"
     id="recordModal"
     aria-hidden="true">

    <section class="evac-modal"
             role="dialog"
             aria-modal="true"
             aria-labelledby="recordModalTitle">

        <div class="evac-modal-header">
            <div>
                <h2 id="recordModalTitle">Record Household Evacuation</h2>
                <p>Enter the evacuation details and select the members present.</p>
            </div>

            <button type="button"
                    class="evac-modal-close"
                    data-close-modal
                    aria-label="Close form">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST"
              action="{{ route('user.evacuee.records.store') }}"
              id="evacuationForm">

            @csrf

            <div class="evac-modal-body">

                <div class="evac-form-grid">

                    {{-- HOUSEHOLD --}}

                    <div class="form-group full">
                        <label for="household_id">
                            Household / Family Head <span>*</span>
                        </label>

                        <select name="household_id"
                                id="household_id"
                                required>

                            <option value="">Select registered household</option>

                            @foreach($households as $household)
                                @php
                                    $membersJson = $household->members->map(function ($member) {
                                        return [
                                            'id' => $member->id,
                                            'name' => $member->name,
                                            'relationship' => $member->relationship,
                                            'vulnerability' => $member->vulnerability,
                                            'health_concern' => $member->health_concern,
                                            'is_head' => $member->is_household_head,
                                        ];
                                    })->values()->toJson();
                                @endphp

                                <option value="{{ $household->id }}"
                                        data-members='{{ $membersJson }}'>
                                    {{ $household->household_head_name }}
                                    ({{ $household->household_code }})
                                    - {{ $household->purok }}
                                </option>
                            @endforeach

                        </select>
                    </div>

                    {{-- DISASTER --}}

                    <div class="form-group">
                        <label for="disaster_event_id">
                            Disaster / Event <span>*</span>
                        </label>

                        <select name="disaster_event_id"
                                id="disaster_event_id"
                                required>
                            <option value="">Select active disaster</option>

                            @foreach($events as $event)
                                <option value="{{ $event->id }}">
                                    {{ $event->event_name }}
                                    ({{ $event->status }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- CENTER --}}

                    <div class="form-group">
                        <label for="evacuation_center_id">
                            Evacuation Center <span>*</span>
                        </label>

                        <select name="evacuation_center_id"
                                id="evacuation_center_id"
                                required>
                            <option value="">Select evacuation center</option>

                            @foreach($centers as $center)
                                <option value="{{ $center->id }}">
                                    {{ $center->center_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- DATE --}}

                    <div class="form-group">
                        <label for="evacuated_at">
                            Date and Time Evacuated <span>*</span>
                        </label>

                        <input type="datetime-local"
                               name="evacuated_at"
                               id="evacuated_at"
                               value="{{ now()->format('Y-m-d\TH:i') }}"
                               required>
                    </div>

                    {{-- STATUS --}}

                    <div class="form-group">
                        <label for="status">
                            Evacuation Status <span>*</span>
                        </label>

                        <select name="status" id="status" required>
                            <option value="Evacuated">Evacuated</option>
                            <option value="For Monitoring">For Monitoring</option>
                            <option value="Transferred">Transferred</option>
                            <option value="Returned Home">Returned Home</option>
                        </select>
                    </div>

                    {{-- EMERGENCY CONTACT --}}

                    <div class="form-group">
                        <label for="emergency_contact">
                            Emergency Contact Number
                        </label>

                        <input type="text"
                               name="emergency_contact"
                               id="emergency_contact"
                               maxlength="30"
                               placeholder="Contact number">
                    </div>

                    {{-- HEAD PRESENT --}}

                    <div class="form-group full">
                        <label class="check-label">
                            <input type="hidden"
                                   name="household_head_present"
                                   value="0">

                            <input type="checkbox"
                                   name="household_head_present"
                                   value="1"
                                   id="household_head_present"
                                   checked>

                            Household head is physically present
                        </label>
                    </div>

                    {{-- REPRESENTATIVE --}}

                    <div class="form-group full"
                         id="representativeGroup"
                         hidden>

                        <label for="representative_member_id">
                            Household Representative <span>*</span>
                        </label>

                        <select name="representative_member_id"
                                id="representative_member_id">
                            <option value="">Select present representative</option>
                        </select>
                    </div>

                </div>

                {{-- HOUSEHOLD MEMBERS --}}

                <section class="member-selection">

                    <div class="member-selection-header">
                        <div>
                            <h3>Household Members</h3>
                            <p>Check each person physically present during evacuation.</p>
                        </div>

                        <span id="selectedMemberCount">0 selected</span>
                    </div>

                    <div id="householdMembersList"
                         class="household-members-list"
                         aria-live="polite">

                        <p class="member-placeholder">
                            Select a household first.
                        </p>

                    </div>

                </section>

                {{-- NOTES --}}

                <div class="form-group full">
                    <label for="notes">Additional Notes</label>

                    <textarea name="notes"
                              id="notes"
                              rows="3"
                              maxlength="5000"
                              placeholder="Special circumstances, assistance needed, observations, etc."></textarea>
                </div>

            </div>

            <div class="evac-modal-footer">

                <button type="button"
                        class="evac-secondary-btn"
                        data-close-modal>
                    Cancel
                </button>

                <button type="submit"
                        class="evac-primary-btn">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Save Evacuation Record
                </button>

            </div>

        </form>

    </section>

</div>

@endsection

@push('scripts')
<script src="{{ asset('js/evacuation-records.js') }}" defer></script>
@endpush