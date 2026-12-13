@extends('admin.layout')

@section('title', 'Disaster / Event Management')
@section('page-heading', 'Disaster / Event Management')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/disaster-management.css') }}">
@endpush

@section('content')

<div class="disaster-content">

    <div class="page-heading">
        <h2>Disaster / Event Management</h2>
        <p>Create and manage disaster and emergency events for your barangay.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success" role="status" aria-live="polite">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-error" role="alert">
            <strong>Please correct the following:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="stats-grid">

        <div class="stat-card">
            <div class="stat-icon blue-bg">
                <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
            </div>
            <div>
                <small>TOTAL EVENTS</small>
                <h2>{{ $stats['total'] }}</h2>
            </div>
        </div>

        <div class="stat-card red-border">
            <div class="stat-icon red-bg">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
            </div>
            <div>
                <small>ONGOING</small>
                <h2>{{ $stats['ongoing'] }}</h2>
            </div>
        </div>

        <div class="stat-card green-border">
            <div class="stat-icon green-bg">
                <i class="fa-regular fa-circle-check" aria-hidden="true"></i>
            </div>
            <div>
                <small>RESOLVED</small>
                <h2>{{ $stats['resolved'] }}</h2>
            </div>
        </div>

        <div class="stat-card orange-border">
            <div class="stat-icon orange-bg">
                <i class="fa-regular fa-clock" aria-hidden="true"></i>
            </div>
            <div>
                <small>SCHEDULED</small>
                <h2>{{ $stats['scheduled'] }}</h2>
            </div>
        </div>

    </div>

    <form method="GET"
          action="{{ route('admin.disaster-management') }}"
          class="toolbar"
          role="search">

        <div class="search-field">
            <label for="eventSearch">Search events</label>
            <input
                type="search"
                id="eventSearch"
                name="search"
                value="{{ request('search') }}"
                placeholder="Search by event name..."
            >
        </div>

        <div class="filter-group">

            <div>
                <label for="typeFilter">Event type</label>
                <select name="type" id="typeFilter">
                    <option value="">All Types</option>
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
                        <option value="{{ $type }}" @selected(request('type') === $type)>
                            {{ $type }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="statusFilter">Status</label>
                <select name="status" id="statusFilter">
                    <option value="">All Statuses</option>
                    @foreach(['Active', 'Monitoring', 'Resolved', 'Closed', 'Scheduled'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>
                            {{ $status }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="severityFilter">Severity</label>
                <select name="severity" id="severityFilter">
                    <option value="">All Severities</option>
                    @foreach(['Low', 'Moderate', 'High', 'Critical', 'Catastrophic'] as $severity)
                        <option value="{{ $severity }}" @selected(request('severity') === $severity)>
                            {{ $severity }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn-primary">Apply Filters</button>

            <a href="{{ route('admin.disaster-management') }}" class="btn-light">
                Clear
            </a>

        </div>
    </form>

    <div class="panel">

        <div class="panel-header">
            <strong>
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                Disaster / Event List
            </strong>

            <a href="{{ route('admin.disaster-management.create') }}" class="btn-primary">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                Create Event
            </a>
        </div>

        <div class="table-container">

            <table id="eventTable">
                <caption class="sr-only">
                    Disaster events for your barangay
                </caption>

                <thead>
                    <tr>
                        <th scope="col">Event Name</th>
                        <th scope="col">Event Type</th>
                        <th scope="col">Date and Time</th>
                        <th scope="col">Severity</th>
                        <th scope="col">Status</th>
                        <th scope="col">Affected Households</th>
                        <th scope="col">Current Evacuees</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($events as $event)
                        <tr>
                            <td>
                                <strong>{{ $event->event_name }}</strong>
                            </td>

                            <td>{{ $event->event_type }}</td>

                            <td>
                                {{ optional($event->event_date)->format('M d, Y h:i A') ?? $event->event_date }}
                            </td>

                            <td>
                                <span class="badge {{ strtolower($event->severity) }}">
                                    {{ $event->severity }}
                                </span>
                            </td>

                            <td>
                                <span class="badge {{ strtolower($event->status) }}">
                                    {{ $event->status }}
                                </span>
                            </td>

                            <td>
                                <strong>{{ $event->affected_households_count ?? 0 }}</strong>
                            </td>

                            <td>
                                <strong>{{ $event->current_evacuees_count ?? 0 }}</strong>
                            </td>

                            <td class="action-buttons">
                                <a href="{{ route('admin.disaster-management.events.show', $event->id) }}"
                                   class="btn-view">
                                    View
                                </a>

                                <a href="{{ route('admin.disaster-management.events.edit', $event->id) }}"
                                   class="btn-edit">
                                    Edit
                                </a>

                                <form method="POST"
                                      action="{{ route('admin.disaster-management.events.destroy', $event->id) }}"
                                      class="inline-form delete-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty-state">
                                No disaster events found.
                                <a href="{{ route('admin.disaster-management.create') }}">
                                    Create your first event.
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        <div class="pagination-container">
            {{ $events->links() }}
        </div>

    </div>

</div>

@endsection

@push('scripts')
<script src="{{ asset('js/disaster-management.js') }}" defer></script>
@endpush