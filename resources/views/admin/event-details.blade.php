@extends('admin.layout')

@section('title', ($event->event_name ?? 'Event Details') . ' - Disaster / Event Management')
@section('page-heading', 'Disaster / Event Management')
@section('page-subtitle', 'Disaster / Event Management > ' . ($barangay->barangay_name ?? ($barangay->name ?? 'Barangay')) . ' Events')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/disaster-management.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-event-details.css') }}">
@endpush

@section('content')
@php
    $eventTitle = $event->event_name ?? ($event->name ?? 'Disaster Event');
    $eventStatus = $event->status ?? 'Active';
    $isActiveStatus = in_array(strtolower((string) $eventStatus), ['active', 'ongoing', 'monitoring'], true);

    try {
        $formattedDate = \Carbon\Carbon::parse($event->event_date ?? ($event->created_at ?? now()))->format('F d, Y h:i A');
    } catch (\Throwable $e) {
        $formattedDate = (string) ($event->event_date ?? '');
    }

    $brgyName = $barangay->barangay_name ?? ($barangay->name ?? 'Barangay');
    $locationLine = "Brgy. {$brgyName}, " . ($barangay->municipality ?? 'Placer') . ', ' . ($barangay->province ?? 'Surigao del Norte');

    $affectedPuroks = $evacuationRecords
        ->map(fn ($r) => trim((string) ($r->household->purok ?? '')))
        ->filter()
        ->countBy();

    $instructionsList = $event->instructions ?? collect();
    $announcementsList = $event->announcements ?? collect();
    $commCount = $instructionsList->count() + $announcementsList->count();

    $requestedTab = request()->get('tab', 'evacuation-records');
    $validTabs = ['evacuation-records', 'communications'];
    $activeTab = in_array($requestedTab, $validTabs, true) ? $requestedTab : 'evacuation-records';
@endphp

<div class="evd-clean" id="eventDetailsApp" data-active-tab="{{ $activeTab }}">

    @if(session('success') || session('status'))
        <div class="evd-banner is-success" role="status">
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
            <span>{{ session('success') ?? session('status') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="evd-banner is-error" role="alert">
            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- UNIFIED EVENT HEADER CARD --}}
    <section class="evd-top-card">
        <div class="evd-top-row">
            <div>
                <div class="evd-title-row">
                    <h1 class="evd-title">{{ $eventTitle }}</h1>
                    <span class="evd-status-badge {{ $isActiveStatus ? 'is-active' : 'is-inactive' }}">{{ $eventStatus }}</span>
                </div>
                <p class="evd-date">{{ $event->event_type ?? 'Disaster Event' }} &bull; {{ $formattedDate }} &bull; {{ $locationLine }}</p>
                @if(!empty($event->description))
                    <p class="evd-desc">{{ $event->description }}</p>
                @endif
            </div>

            <div class="evd-header-actions">
                <a href="{{ route('admin.disaster-management.events.edit', $event->id) }}" class="evd-btn-secondary">
                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit Event
                </a>
                <a href="{{ route('admin.disaster-management') }}" class="evd-btn-secondary">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Events
                </a>
            </div>
        </div>

        <div class="evd-meta-bar">
            <div>
                <strong>Recorded By:</strong> {{ optional($event->creator)->name ?? 'Barangay Admin' }}
                @if($affectedPuroks->isNotEmpty())
                    &nbsp;&bull;&nbsp;
                    <strong>Affected Puroks:</strong> {{ $affectedPuroks->keys()->implode(', ') }}
                @endif
            </div>

            <form method="POST" action="{{ route('admin.disaster-management.events.status', $event->id) }}" class="evd-status-form">
                @csrf
                @method('PATCH')
                <label for="quickEventStatus">Event Status:</label>
                <select id="quickEventStatus" name="status">
                    @foreach(['Active', 'Monitoring', 'Resolved', 'Closed', 'Scheduled'] as $st)
                        <option value="{{ $st }}" @selected($event->status === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                <input type="text" name="status_remarks" placeholder="Optional status note...">
                <button type="submit" class="evd-btn-primary">Update</button>
            </form>
        </div>
    </section>

    {{-- DISASTER IMPACT METRICS --}}
    <section class="evd-overview-grid" aria-label="Disaster impact metrics">
        <div class="evd-kpi is-blue">
            <small>Affected Households</small>
            <strong>{{ number_format($affectedHouseholds) }}</strong>
            <span>Households logged for this event</span>
        </div>
        <div class="evd-kpi is-red">
            <small>Current Evacuees</small>
            <strong>{{ number_format($currentEvacuees) }}</strong>
            <span>Present in evacuation centers</span>
        </div>
        <div class="evd-kpi is-green">
            <small>Centers Utilized</small>
            <strong>{{ number_format($centersUsed->count()) }}</strong>
            <span>Active shelter locations</span>
        </div>
        <div class="evd-kpi is-amber">
            <small>Severity Level</small>
            <strong>{{ $event->severity ?? 'Moderate' }}</strong>
            <span>{{ $affectedPuroks->isNotEmpty() ? $affectedPuroks->count() . ' puroks affected' : ($event->affected_area ?: $brgyName) }}</span>
        </div>
    </section>

    {{-- 2-TAB PANEL --}}
    <div class="evd-panel-card">
        <div class="evd-tablist" role="tablist">
            <button type="button" role="tab" id="tab-evacuation-records" aria-controls="panel-evacuation-records"
                    aria-selected="{{ $activeTab === 'evacuation-records' ? 'true' : 'false' }}"
                    data-tab="evacuation-records" class="evd-tab {{ $activeTab === 'evacuation-records' ? 'is-selected' : '' }}">
                Evacuation Records <span class="evd-tab-count">{{ $evacuationRecords->count() }}</span>
            </button>
            <button type="button" role="tab" id="tab-communications" aria-controls="panel-communications"
                    aria-selected="{{ $activeTab === 'communications' ? 'true' : 'false' }}"
                    data-tab="communications" class="evd-tab {{ $activeTab === 'communications' ? 'is-selected' : '' }}">
                Instructions &amp; Announcements <span class="evd-tab-count">{{ $commCount }}</span>
            </button>
        </div>

        {{-- TAB 1: EVACUATION RECORDS --}}
        <section id="panel-evacuation-records" role="tabpanel" aria-labelledby="tab-evacuation-records"
                 class="evd-tabpanel {{ $activeTab === 'evacuation-records' ? 'is-active' : '' }}" @if($activeTab !== 'evacuation-records') hidden @endif>

            @if($centersUsed->isNotEmpty() || $affectedPuroks->isNotEmpty())
                <div class="evd-summary-strips">
                    @foreach($centersUsed as $cu)
                        <div class="evd-chip">
                            <i class="fa-solid fa-house-flag is-blue" aria-hidden="true"></i>
                            <strong>{{ $cu['name'] }}:</strong>
                            {{ $cu['households'] }} {{ \Illuminate\Support\Str::plural('household', $cu['households']) }}
                            ({{ $cu['evacuees'] }} {{ \Illuminate\Support\Str::plural('evacuee', $cu['evacuees']) }})
                        </div>
                    @endforeach

                    @foreach($affectedPuroks as $pName => $pCount)
                        <div class="evd-chip">
                            <i class="fa-solid fa-location-dot is-green" aria-hidden="true"></i>
                            <strong>{{ $pName }}:</strong>
                            {{ $pCount }} {{ \Illuminate\Support\Str::plural('household', $pCount) }}
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="evd-table-wrap">
                <table class="evd-table">
                    <thead>
                        <tr>
                            <th scope="col">Household #</th>
                            <th scope="col">Family Head</th>
                            <th scope="col">Purok / Address</th>
                            <th scope="col">Evacuation Center</th>
                            <th scope="col">Members</th>
                            <th scope="col">Evacuated At</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($evacuationRecords as $rec)
                            @php
                                $stLow = strtolower((string) $rec->status);
                                $pillClass = str_contains($stLow, 'return')
                                    ? 'is-returned'
                                    : (str_contains($stLow, 'transfer')
                                        ? 'is-transferred'
                                        : (str_contains($stLow, 'monitor') ? 'is-monitoring' : 'is-evacuated'));
                            @endphp
                            <tr>
                                <td class="evd-nowrap"><strong>{{ $rec->household->household_code ?? '—' }}</strong></td>
                                <td class="evd-nowrap">
                                    {{ $rec->household->household_head_name ?? 'Unknown Household' }}
                                    @if(!$rec->household_head_present && $rec->representative_name)
                                        <br><small class="evd-rep-note">Rep: {{ $rec->representative_name }}</small>
                                    @endif
                                </td>
                                <td>{{ $rec->household->complete_address ?? ($rec->household->purok ?? '—') }}</td>
                                <td class="evd-nowrap">{{ $rec->evacuationCenter->center_name ?? ($rec->evacuationCenter->name ?? '—') }}</td>
                                <td class="evd-nowrap"><strong>{{ $rec->present_members_count }}</strong> / {{ $rec->total_members_count }}</td>
                                <td class="evd-nowrap">{{ optional($rec->evacuated_at)->format('M d, Y h:i A') ?? '—' }}</td>
                                <td class="evd-nowrap"><span class="evd-pill {{ $pillClass }}">{{ $rec->status }}</span></td>
                                <td class="evd-nowrap">
                                    <a href="{{ route('admin.evacuation-records.show', $rec->id) }}" class="evd-btn-record">
                                        View Record
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="evd-empty-cell">
                                    No evacuation records have been logged for <strong>{{ $eventTitle }}</strong> yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- TAB 2: SENT INSTRUCTIONS & ANNOUNCEMENTS LOG --}}
        <section id="panel-communications" role="tabpanel" aria-labelledby="tab-communications"
                 class="evd-tabpanel {{ $activeTab === 'communications' ? 'is-active' : '' }}" @if($activeTab !== 'communications') hidden @endif>

            <div class="evd-comm-header">
                <p>Instructions and announcements issued for this disaster (create new broadcasts from the Dashboard Control Panel).</p>
                <a href="{{ route('admin.dashboard') }}" class="evd-btn-record">Open Dashboard Controls</a>
            </div>

            <div class="evd-comm-grid">
                <div>
                    <h3 class="evd-comm-col-title">
                        <i class="fa-solid fa-list-check" style="color:#3b9c6e;" aria-hidden="true"></i>
                        Instructions ({{ $instructionsList->count() }})
                    </h3>
                    @forelse($instructionsList as $inst)
                        <article class="evd-log-item">
                            <div class="evd-log-top">
                                <strong>{{ $inst->title }}</strong>
                                <span class="evd-pill">{{ $inst->priority ?? 'Normal' }}</span>
                            </div>
                            <p class="evd-log-body">{{ $inst->details }}</p>
                        </article>
                    @empty
                        <p class="evd-muted-note">No instructions issued for this event.</p>
                    @endforelse
                </div>

                <div>
                    <h3 class="evd-comm-col-title">
                        <i class="fa-solid fa-bullhorn" style="color:#e09f3e;" aria-hidden="true"></i>
                        Announcements ({{ $announcementsList->count() }})
                    </h3>
                    @forelse($announcementsList as $ann)
                        <article class="evd-log-item">
                            <div class="evd-log-top">
                                <strong>{{ $ann->title }}</strong>
                                <span class="evd-pill">{{ $ann->priority ?? 'Normal' }}</span>
                            </div>
                            <small class="evd-log-meta">
                                {{ $ann->target_scope ?? 'All Residents' }} &bull; {{ optional($ann->published_at ?? $ann->created_at)->format('M d, Y h:i A') }}
                            </small>
                            <p class="evd-log-body">{{ $ann->details }}</p>
                        </article>
                    @empty
                        <p class="evd-muted-note">No announcements published for this event.</p>
                    @endforelse
                </div>
            </div>
        </section>
    </div>

</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-event-details.js') }}" defer></script>
@endpush