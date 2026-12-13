@extends('admin.layout')

@section('title', 'Dashboard')
@section('page-heading', 'Dashboard')
@section('page-subtitle', ($barangay->barangay_name ?? 'Barangay') . ' Barangay')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard-modals.css') }}">
@endpush

@section('content')
@php
    $brgyId = $barangay->id ?? ($user->barangay_id ?? null);
    $selectableEvents = isset($activeEvents) && $activeEvents->isNotEmpty()
        ? $activeEvents
        : ($brgyId
            ? \App\Models\DisasterEvent::where('barangay_id', $brgyId)
                ->whereIn('status', ['Active', 'Monitoring', 'Scheduled'])
                ->orderByDesc('event_date')
                ->get()
            : ($featuredEvent ? collect([$featuredEvent]) : collect()));

    if ($selectableEvents->isEmpty() && $featuredEvent) {
        $selectableEvents = collect([$featuredEvent]);
    }
@endphp

<div class="dashboard-content">

    @if(session('success') || session('status'))
        <div class="dash-alert is-success" role="status">
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
            <span>{{ session('success') ?? session('status') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="dash-alert is-error" role="alert">
            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- WELCOME SECTION --}}
    <section class="welcome-row" aria-label="Welcome summary">
        <div>
            <h1>Welcome, {{ $user->name ?? 'Barangay Admin' }}!</h1>
            <p>
                Barangay Disaster Evacuation System —
                {{ $barangay->barangay_name ?? 'Barangay' }}, {{ $barangay->municipality ?? 'Placer' }}, {{ $barangay->province ?? 'Surigao del Norte' }}
            </p>
        </div>

        <div class="today-pill">
            <i class="fa-regular fa-calendar" aria-hidden="true"></i>
            Today is {{ now()->format('F d, Y') }}
        </div>
    </section>

    {{-- STATISTICS CARDS --}}
    <section class="stats-grid" aria-label="Barangay summary metrics">

        <a href="{{ route('admin.household.index') }}" class="stat-card blue">
            <div class="stat-top">
                <span>HOUSEHOLDS</span>
                <span class="stat-icon" aria-hidden="true">
                    <i class="fa-solid fa-house"></i>
                </span>
            </div>
            <strong>{{ number_format($totalHouseholds) }}</strong>
            <small>Registered households</small>
        </a>

        <a href="{{ route('admin.household.index') }}" class="stat-card purple">
            <div class="stat-top">
                <span>INDIVIDUALS</span>
                <span class="stat-icon" aria-hidden="true">
                    <i class="fa-solid fa-users"></i>
                </span>
            </div>
            <strong>{{ number_format($totalIndividuals) }}</strong>
            <small>Total registered residents</small>
        </a>

        <a href="{{ route('admin.evacuation-centers.index') }}" class="stat-card yellow">
            <div class="stat-top">
                <span>EVAC CENTERS</span>
                <span class="stat-icon" aria-hidden="true">
                    <i class="fa-solid fa-building"></i>
                </span>
            </div>
            <strong>{{ number_format($evacCentersCount) }}</strong>
            <small>Configured centers</small>
        </a>

        <a href="{{ route('admin.disaster-management') }}" class="stat-card red">
            <div class="stat-top">
                <span>ACTIVE DISASTER</span>
                <span class="stat-icon" aria-hidden="true">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </span>
            </div>
            <strong>{{ number_format($activeDisasterCount) }}</strong>
            <small>Ongoing / monitoring event</small>
        </a>

        <a href="{{ route('admin.evacuation-records.index') }}" class="stat-card orange">
            <div class="stat-top">
                <span>HEALTH ALERTS</span>
                <span class="stat-icon" aria-hidden="true">
                    <i class="fa-solid fa-heart-pulse"></i>
                </span>
            </div>
            <strong>{{ number_format($healthAlertsCount) }}</strong>
            <small>Needs attention</small>
        </a>

        <a href="{{ route('admin.evacuation-records.index') }}" class="stat-card green">
            <div class="stat-top">
                <span>TRANSFER TODAY</span>
                <span class="stat-icon" aria-hidden="true">
                    <i class="fa-solid fa-right-left"></i>
                </span>
            </div>
            <strong>{{ number_format($transfersTodayCount) }}</strong>
            <small>Movements today</small>
        </a>

    </section>

    {{-- UPPER DASHBOARD GRID --}}
    <section class="dashboard-grid upper-grid" aria-label="Active disaster and evacuation centers">

        {{-- ACTIVE DISASTER PANEL --}}
        <article class="panel disaster-panel">

            <div class="panel-title">
                <span class="title-dot red-dot" aria-hidden="true"></span>
                <h2>Active Disaster Control Panel</h2>
            </div>

            @if($featuredEvent)
                <div class="event-heading">
                    {{ $featuredEvent->event_name }}
                </div>

                <div class="event-subtitle">
                    {{ $barangay->barangay_name ?? 'Barangay' }}, {{ $barangay->municipality ?? 'Placer' }}, {{ $barangay->province ?? 'Surigao del Norte' }}
                </div>

                <div class="event-meta">
                    <span class="status-dot" aria-hidden="true"></span>
                    {{ strtoupper($featuredEvent->status) }}
                    @if(!empty($featuredEvent->event_date))
                        <span class="meta-separator" aria-hidden="true">|</span>
                        {{ \Carbon\Carbon::parse($featuredEvent->event_date)->format('M d, Y') }}
                    @endif
                    @if($eventDayNumber)
                        <span class="meta-separator" aria-hidden="true">|</span>
                        Day {{ $eventDayNumber }}
                    @endif
                </div>
            @else
                <div class="event-heading">
                    No Active Disaster Event
                </div>

                <div class="event-subtitle">
                    {{ $barangay->barangay_name ?? 'Barangay' }}, {{ $barangay->municipality ?? 'Placer' }}, {{ $barangay->province ?? 'Surigao del Norte' }}
                </div>

                <div class="event-meta">
                    STANDBY
                </div>
            @endif

            <div class="event-counts">

                <div class="count-box households-count">
                    <strong>{{ number_format($panelHouseholdsCount) }}</strong>
                    <span>Households</span>
                </div>

                <div class="count-box evacuees-count">
                    <strong>{{ number_format($panelEvacueesCount) }}</strong>
                    <span>Evacuees</span>
                </div>

                <div class="count-box centers-count">
                    <strong>{{ number_format($evacCentersCount) }}</strong>
                    <span>Centers</span>
                </div>

            </div>

            <div class="event-actions">
                <a href="{{ route('admin.disaster-management') }}" class="action-btn btn-red">
                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
                    Update Event
                </a>

                @if($selectableEvents->isNotEmpty())
                    <button type="button" class="action-btn btn-orange" data-open-modal="announcementModal">
                        <i class="fa-solid fa-bullhorn" aria-hidden="true"></i>
                        Send Announcement
                    </button>

                    <button type="button" class="action-btn btn-green" data-open-modal="instructionModal">
                        <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                        Add Instruction
                    </button>
                @else
                    <a href="{{ route('admin.disaster-management') }}" class="action-btn btn-orange">
                        <i class="fa-solid fa-bullhorn" aria-hidden="true"></i>
                        Send Announcement
                    </a>

                    <a href="{{ route('admin.disaster-management') }}" class="action-btn btn-green">
                        <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                        Add Instruction
                    </a>
                @endif

                <a href="{{ route('admin.disaster-management') }}" class="action-btn btn-navy">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    Add Event
                </a>
            </div>

        </article>

        {{-- EVACUATION CENTER STATUS --}}
        <article class="panel centers-panel">

            <div class="panel-heading">

                <div class="panel-title">
                    <i class="fa-solid fa-house-flag blue-text" aria-hidden="true"></i>
                    <h2>Evacuation Center Status</h2>
                </div>

                <a href="{{ route('admin.evacuation-centers.index') }}" class="view-all">
                    View all
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>

            </div>

            <div class="table-wrap">

                <table>
                    <thead>
                        <tr>
                            <th scope="col">Center Name</th>
                            <th scope="col">Cap.</th>
                            <th scope="col">Occup.</th>
                            <th scope="col">Available</th>
                            <th scope="col">Occupancy</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($centerRows as $center)
                            @php
                                $statusLower = strtolower((string) $center['status']);
                                $isMaint = str_contains($statusLower, 'maintenance') || str_contains($statusLower, 'unavailable');
                                $isFull = str_contains($statusLower, 'full') || $center['percent'] >= 100;
                                $fillClass = $center['percent'] >= 85 ? 'red-fill' : ($center['percent'] >= 50 ? 'orange-fill' : 'green-fill');
                            @endphp
                            <tr>
                                <td><strong>{{ \Illuminate\Support\Str::title($center['name']) }}</strong></td>
                                <td>{{ $center['capacity'] > 0 ? $center['capacity'] : '—' }}</td>
                                <td>{{ $center['occupied'] }}</td>
                                <td>{{ $center['capacity'] > 0 ? $center['available'] : '—' }}</td>
                                <td>
                                    <span class="occupancy"
                                          role="progressbar"
                                          aria-label="{{ $center['name'] }} occupancy"
                                          aria-valuenow="{{ $center['percent'] }}"
                                          aria-valuemin="0"
                                          aria-valuemax="100">
                                        <i class="{{ $fillClass }}" style="width: {{ $center['percent'] }}%;"></i>
                                    </span>
                                </td>
                                <td>
                                    <span class="table-badge {{ $isMaint ? 'unavailable' : ($isFull ? 'full' : 'available') }}">
                                        {{ $center['status'] }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('admin.evacuation-centers.show', $center['id']) }}"
                                       class="manage-btn">Manage</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty-cell">No evacuation centers recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

            </div>

        </article>

    </section>

    {{-- LOWER DASHBOARD GRID --}}
    <section class="dashboard-grid lower-grid" aria-label="Health alerts and movement tracking">

        {{-- HEALTH ALERTS --}}
        <article class="panel health-panel">

            <div class="panel-heading">

                <div class="panel-title">
                    <i class="fa-solid fa-heart-pulse red-text" aria-hidden="true"></i>
                    <h2>Health Alerts</h2>
                </div>

                <span class="active-alerts">{{ $healthAlertsCount }} Active</span>

            </div>

            <div class="alert-list dash-scroll-list">
                @forelse($healthAlerts as $alert)
                    @php
                        $cardClass = $alert['badge_class'] === 'is-urgent' ? 'urgent' : ($alert['badge_class'] === 'is-monitor' ? 'monitor' : 'stable');
                        $tagClass = $alert['badge_class'] === 'is-urgent' ? 'red-tag' : ($alert['badge_class'] === 'is-monitor' ? 'orange-tag' : 'green-tag');
                    @endphp
                    <div class="health-alert {{ $cardClass }}">
                        <div>
                            <strong>{{ $alert['name'] }}</strong>
                            <small>
                                {{ $alert['concern'] }}
                                <span class="mini-tag {{ $tagClass }}">{{ $alert['severity'] }}</span>
                            </small>
                        </div>

                        <div class="alert-actions">
                            @if($alert['record_id'])
                                <a href="{{ route('admin.evacuation-records.show', $alert['record_id']) }}" class="alert-link-btn">View</a>
                                <a href="{{ route('admin.evacuation-records.show', $alert['record_id']) }}" class="alert-link-btn resolve">Resolve</a>
                            @else
                                <a href="{{ route('admin.household.index') }}" class="alert-link-btn">View</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="empty-cell">No active health or vulnerability alerts recorded.</p>
                @endforelse
            </div>

        </article>

        {{-- MOVEMENT TRACKING --}}
        <article class="panel movement-panel">

            <div class="panel-heading">

                <div class="panel-title">
                    <i class="fa-solid fa-arrows-left-right blue-text" aria-hidden="true"></i>
                    <h2>Movement Tracking Summary</h2>
                </div>

                <a href="{{ route('admin.evacuation-records.index') }}" class="view-all">
                    View all
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>

            </div>

            <div class="table-wrap">

                <table>
                    <thead>
                        <tr>
                            <th scope="col">Household</th>
                            <th scope="col">From</th>
                            <th scope="col">To</th>
                            <th scope="col">Status</th>
                            <th scope="col">Date</th>
                            <th scope="col">Time</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($recentMovements as $mv)
                            @php
                                $badgeClass = $mv['badge_class'] === 'is-return' ? 'return-badge' : ($mv['badge_class'] === 'is-normal' ? 'normal-badge' : 'transfer-badge');
                            @endphp
                            <tr>
                                <td><strong>{{ $mv['household_name'] }}</strong></td>
                                <td><span class="location-tag">{{ $mv['from_label'] }}</span></td>
                                <td><span class="location-tag destination">{{ $mv['to_label'] }}</span></td>
                                <td><span class="{{ $badgeClass }}">{{ $mv['status_label'] }}</span></td>
                                <td>{{ $mv['date_label'] }}</td>
                                <td>{{ $mv['time_label'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-cell">No evacuee movements logged yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

            </div>

        </article>

    </section>

</div>

@if($selectableEvents->isNotEmpty())
    @php
        $defaultEvent = $featuredEvent ?? $selectableEvents->first();
        $annActionTemplate = route('admin.disaster-management.events.announcements.store', ['eventId' => '__EVENT_ID__']);
        $instActionTemplate = route('admin.disaster-management.events.instructions.store', ['eventId' => '__EVENT_ID__']);
    @endphp

    {{-- SEND ANNOUNCEMENT MODAL --}}
    <div id="announcementModal" class="dash-modal" role="dialog" aria-modal="true" aria-labelledby="announcementModalTitle" hidden>
        <div class="dash-modal-backdrop" data-close-modal="announcementModal"></div>
        <div class="dash-modal-dialog">
            <div class="dash-modal-header">
                <div>
                    <h2 id="announcementModalTitle">Send Announcement</h2>
                    <p>Issued announcements are linked directly to the selected disaster event.</p>
                </div>
                <button type="button" class="dash-modal-close" data-close-modal="announcementModal" aria-label="Close modal">&times;</button>
            </div>

            <form method="POST"
                  id="dashAnnouncementForm"
                  data-action-template="{{ $annActionTemplate }}"
                  action="{{ str_replace('__EVENT_ID__', (string) $defaultEvent->id, $annActionTemplate) }}">
                @csrf
                <div class="dash-modal-body">
                    <div class="dash-field">
                        <label for="dashAnnEvent">Target Disaster Event <span class="dash-req">*</span></label>
                        <select id="dashAnnEvent" class="js-event-selector" data-form-id="dashAnnouncementForm" required>
                            @foreach($selectableEvents as $ev)
                                <option value="{{ $ev->id }}" @selected($ev->id === $defaultEvent->id)>
                                    {{ $ev->event_name }} ({{ $ev->status }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="dash-field">
                        <label for="dashAnnTitle">Subject <span class="dash-req">*</span></label>
                        <input type="text" id="dashAnnTitle" name="title" value="{{ old('title') }}" placeholder="e.g., Mandatory Pre-Emptive Evacuation Notice" required>
                    </div>

                    <div class="dash-grid-2">
                        <div class="dash-field">
                            <label for="dashAnnScope">Target Audience <span class="dash-req">*</span></label>
                            <input type="text" id="dashAnnScope" name="target_scope" value="{{ old('target_scope', 'All Residents & Responders') }}" required>
                        </div>

                        <div class="dash-field">
                            <label for="dashAnnPriority">Priority <span class="dash-req">*</span></label>
                            <select id="dashAnnPriority" name="priority" required>
                                <option value="Normal" @selected(old('priority', 'Normal') === 'Normal')>Normal</option>
                                <option value="High" @selected(old('priority') === 'High')>High</option>
                                <option value="Urgent" @selected(old('priority') === 'Urgent')>Urgent</option>
                            </select>
                        </div>
                    </div>

                    <div class="dash-field">
                        <label for="dashAnnDetails">Announcement Message <span class="dash-req">*</span></label>
                        <textarea id="dashAnnDetails" name="details" rows="4" placeholder="Write the official advisory or announcement..." required>{{ old('details') }}</textarea>
                    </div>
                </div>

                <div class="dash-modal-footer">
                    <button type="button" class="dash-btn-cancel" data-close-modal="announcementModal">Cancel</button>
                    <button type="submit" class="dash-btn-submit is-orange">
                        <i class="fa-solid fa-bullhorn" aria-hidden="true"></i>
                        Publish Announcement
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ADD INSTRUCTION MODAL --}}
    <div id="instructionModal" class="dash-modal" role="dialog" aria-modal="true" aria-labelledby="instructionModalTitle" hidden>
        <div class="dash-modal-backdrop" data-close-modal="instructionModal"></div>
        <div class="dash-modal-dialog">
            <div class="dash-modal-header">
                <div>
                    <h2 id="instructionModalTitle">Add Response Instruction</h2>
                    <p>Instructions are assigned directly to the selected disaster event.</p>
                </div>
                <button type="button" class="dash-modal-close" data-close-modal="instructionModal" aria-label="Close modal">&times;</button>
            </div>

            <form method="POST"
                  id="dashInstructionForm"
                  data-action-template="{{ $instActionTemplate }}"
                  action="{{ str_replace('__EVENT_ID__', (string) $defaultEvent->id, $instActionTemplate) }}">
                @csrf
                <div class="dash-modal-body">
                    <div class="dash-field">
                        <label for="dashInstEvent">Target Disaster Event <span class="dash-req">*</span></label>
                        <select id="dashInstEvent" class="js-event-selector" data-form-id="dashInstructionForm" required>
                            @foreach($selectableEvents as $ev)
                                <option value="{{ $ev->id }}" @selected($ev->id === $defaultEvent->id)>
                                    {{ $ev->event_name }} ({{ $ev->status }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="dash-grid-2">
                        <div class="dash-field">
                            <label for="dashInstTitle">Instruction Title <span class="dash-req">*</span></label>
                            <input type="text" id="dashInstTitle" name="title" value="{{ old('title') }}" placeholder="e.g., BHW Purok Sweep Protocol" required>
                        </div>

                        <div class="dash-field">
                            <label for="dashInstPriority">Priority <span class="dash-req">*</span></label>
                            <select id="dashInstPriority" name="priority" required>
                                <option value="Normal" @selected(old('priority', 'Normal') === 'Normal')>Normal</option>
                                <option value="High" @selected(old('priority') === 'High')>High</option>
                                <option value="Urgent" @selected(old('priority') === 'Urgent')>Urgent</option>
                            </select>
                        </div>
                    </div>

                    <div class="dash-field">
                        <label for="dashInstDetails">Instruction Details <span class="dash-req">*</span></label>
                        <textarea id="dashInstDetails" name="details" rows="4" placeholder="Provide clear step-by-step instructions for BHWs and responders..." required>{{ old('details') }}</textarea>
                    </div>
                </div>

                <div class="dash-modal-footer">
                    <button type="button" class="dash-btn-cancel" data-close-modal="instructionModal">Cancel</button>
                    <button type="submit" class="dash-btn-submit is-green">
                        <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                        Save Instruction
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

@endsection

@push('scripts')
    <script src="{{ asset('js/admin-dashboard-modals.js') }}" defer></script>
@endpush