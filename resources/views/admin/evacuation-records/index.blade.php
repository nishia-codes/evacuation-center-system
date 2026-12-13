@extends('admin.layout')

@section('title', 'Evacuation Records Management')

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

    <div class="evac-page-heading">
        <h2>Evacuation Records Management</h2>
        <p>Monitor and manage household evacuation records submitted by Barangay Health Workers.</p>
    </div>

    {{-- STATISTICS --}}
    <section class="evac-stats">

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
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div>
                <span>Currently Evacuated</span>
                <strong>{{ $currentlyEvacuated }}</strong>
            </div>
        </article>

        <article class="evac-stat-card">
            <div class="evac-stat-icon orange">
                <i class="fa-solid fa-right-left"></i>
            </div>
            <div>
                <span>Transferred</span>
                <strong>{{ $transferred }}</strong>
            </div>
        </article>

        <article class="evac-stat-card">
            <div class="evac-stat-icon purple">
                <i class="fa-solid fa-house"></i>
            </div>
            <div>
                <span>Returned Home</span>
                <strong>{{ $returnedHome }}</strong>
            </div>
        </article>

    </section>

    {{-- FILTERS & TABLE --}}
    <section class="evac-panel">

        <div class="evac-panel-header">
            <div>
                <h2>Evacuation Records</h2>
                <p>Records submitted by authorized BHW accounts in your barangay (Admin oversight).</p>
            </div>
        </div>

        <form method="GET"
              action="{{ route('admin.evacuation-records.index') }}"
              class="evac-filters">

            <label class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input type="search"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Search household / family head">
            </label>

            <select name="center" aria-label="Filter by center">
                <option value="">All Centers</option>
                @foreach($centers as $center)
                    <option value="{{ $center->id }}"
                        @selected(request('center') == $center->id)>
                        {{ $center->center_name }}
                    </option>
                @endforeach
            </select>

            <select name="event" aria-label="Filter by disaster">
                <option value="">All Events</option>
                @foreach($events as $event)
                    <option value="{{ $event->id }}"
                        @selected(request('event') == $event->id)>
                        {{ $event->event_name }}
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

            <a href="{{ route('admin.evacuation-records.index') }}"
               class="evac-reset-btn">
                Reset
            </a>

        </form>

        {{-- TABLE --}}
        <div class="evac-table-wrapper">

            <table class="evac-table">

                <thead>
                    <tr>
                        <th>Household / Family Head</th>
                        <th>Family Members</th>
                        <th>Purok</th>
                        <th>Evacuation Center</th>
                        <th>Disaster / Event</th>
                        <th>Date and Time</th>
                        <th>Status</th>
                        <th>Recorded By</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($records as $record)

                        @php
                            $presentCount = $record->members->where('is_present', true)->count();
                            $totalCount   = $record->members->count();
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
                                {{ $record->household->purok }}
                            </td>

                            <td>
                                {{ $record->evacuationCenter->center_name ?? '—' }}
                            </td>

                            <td>
                                {{ $record->disasterEvent->event_name ?? '—' }}
                            </td>

                            <td>
                                @if($record->evacuated_at && $record->evacuated_at->year > 0)
                                    {{ $record->evacuated_at->format('M d, Y') }}
                                    <small>
                                        {{ $record->evacuated_at->format('h:i A') }}
                                    </small>
                                @else
                                    <span>—</span>
                                @endif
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
                                {{ $record->recorder->name ?? 'Unknown' }}

                                <small>
                                    {{ $record->recorder->position ?? 'BHW' }}
                                </small>

                                @if($record->updater)
                                    <small>
                                        Last updated by {{ $record->updater->name }}
                                    </small>
                                @endif
                            </td>

                            <td>
                                <div class="evac-actions">

                                    <a href="{{ route('admin.evacuation-records.show', $record->id) }}"
                                       class="evac-small-btn view">
                                        <i class="fa-solid fa-eye"></i>
                                        View
                                    </a>

                                    <a href="{{ route('admin.evacuation-records.show', [$record->id, 'edit' => 1]) }}"
                                       class="evac-small-btn edit">
                                        <i class="fa-solid fa-pen"></i>
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="{{ route('admin.evacuation-records.destroy', $record->id) }}"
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
                            <td colspan="9" class="empty-state">
                                <i class="fa-solid fa-folder-open"></i>
                                <strong>No evacuation records available.</strong>
                                <span>Records submitted by your barangay's BHW accounts will appear here.</span>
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

@endsection

@push('scripts')
<script src="{{ asset('js/evacuation-records.js') }}" defer></script>
@endpush