@extends('user.layout')

@section('title', 'BHW Dashboard')
@section('page-heading', 'Dashboard')
@section('page-subtitle', ($barangay->barangay_name ?? 'Barangay') . ', ' . ($barangay->municipality ?? 'Placer') . ', ' . ($barangay->province ?? 'Surigao del Norte'))

@push('styles')
<link rel="stylesheet" href="{{ asset('css/user-dashboard.css') }}">
@endpush

@section('content')
<div class="bhw-dash" id="bhwDashboard"
     data-active-families="{{ $activeFamiliesCount }}"
     data-vulnerable-count="{{ $vulnerableCount }}"
     data-active-centers="{{ $activeCentersCount }}">

    <header class="bhw-dash-head">
        <h1>BHW Dashboard</h1>
        <p>Monitor household registration, evacuee movements, and health support needs across barangay evacuation centers.</p>
    </header>

    {{-- TOP KPI ROW --}}
    <section class="bhw-kpi-grid" aria-label="Key barangay statistics">
        <article class="bhw-kpi-card">
            <div class="bhw-kpi-icon is-blue" aria-hidden="true">
                <i class="fa-solid fa-house-chimney"></i>
            </div>
            <div class="bhw-kpi-body">
                <span>TOTAL HOUSEHOLDS</span>
                <strong>{{ number_format($totalHouseholds) }}</strong>
            </div>
        </article>

        <article class="bhw-kpi-card">
            <div class="bhw-kpi-icon is-amber" aria-hidden="true">
                <i class="fa-solid fa-users"></i>
            </div>
            <div class="bhw-kpi-body">
                <span>TOTAL FAMILY MEMBERS</span>
                <strong>{{ number_format($totalFamilyMembers) }}</strong>
            </div>
        </article>

        <article class="bhw-kpi-card">
            <div class="bhw-kpi-icon is-orange" aria-hidden="true">
                <i class="fa-solid fa-file-lines"></i>
            </div>
            <div class="bhw-kpi-body">
                <span>CURRENTLY EVACUATED</span>
                <strong>{{ number_format($currentlyEvacuatedCount) }}</strong>
            </div>
        </article>

        <article class="bhw-kpi-card">
            <div class="bhw-kpi-icon is-rose" aria-hidden="true">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div class="bhw-kpi-body">
                <span>ACTIVE DISASTER</span>
                <strong>{{ number_format($activeDisasterCount) }}</strong>
            </div>
        </article>
    </section>

    {{-- MAIN TWO-COLUMN GRID --}}
    <div class="bhw-main-grid">

        {{-- LEFT COLUMN: ACTIVE DISASTER BANNER + RECENT ACTIVITY TABLE --}}
        <div class="bhw-col-left">

            {{-- ACTIVE DISASTER CARD --}}
            <section class="bhw-card bhw-disaster-card" aria-label="Active disaster status">
                @if($featuredEvent)
                    <div class="bhw-disaster-top">
                        <div class="bhw-disaster-title-wrap">
                            <div class="bhw-disaster-badge-icon" aria-hidden="true">
                                <i class="fa-solid fa-circle-exclamation"></i>
                            </div>
                            <div>
                                <h2>{{ $featuredEvent->event_name }}</h2>
                                <p>
                                    {{ $featuredEvent->alert_level ? 'Active ' . $featuredEvent->alert_level . ' • ' : 'Active Alert • ' }}
                                    {{ $featuredEvent->affected_area ?? ($barangay->municipality ?? 'Placer') . ' Area' }}
                                </p>
                            </div>
                        </div>

                        <span class="bhw-status-pill is-ongoing">
                            {{ strtoupper($featuredEvent->status) }}
                        </span>
                    </div>

                    <div class="bhw-disaster-metrics">
                        <div class="bhw-metric-item">
                            <span>CURRENT EVACUEES</span>
                            <strong>{{ number_format($currentlyEvacuatedCount) }} Individuals</strong>
                        </div>
                        <div class="bhw-metric-item">
                            <span>EVACUATION CENTERS</span>
                            <strong>{{ number_format($activeCentersCount) }} Active Sites</strong>
                        </div>
                        <div class="bhw-metric-item">
                            <span>RESPONSE HOURS</span>
                            <strong class="is-green">{{ $responseHoursLabel }}</strong>
                        </div>
                    </div>

                    <div class="bhw-note-box">
                        <strong>OPERATIONAL NOTES</strong>
                        <p>
                            @if($centerOccupancies->isNotEmpty())
                                {{ $activeCentersCount }} evacuation {{ \Illuminate\Support\Str::plural('center', $activeCentersCount) }} tracked:
                                {{ $centerOccupancies->pluck('name')->join(', ', ' and ') }}.
                            @else
                                No evacuation centers configured yet for {{ $barangay->barangay_name ?? 'this barangay' }}.
                            @endif
                            {{ number_format($vulnerableCount) }} {{ \Illuminate\Support\Str::plural('individual', $vulnerableCount) }} recorded with vulnerability flags across households.
                        </p>
                    </div>
                @else
                    <div class="bhw-disaster-top">
                        <div class="bhw-disaster-title-wrap">
                            <div class="bhw-disaster-badge-icon is-calm" aria-hidden="true">
                                <i class="fa-solid fa-shield-halved"></i>
                            </div>
                            <div>
                                <h2>No Active Disaster Event</h2>
                                <p>{{ $barangay->barangay_name ?? 'Barangay' }} • Normal Monitoring</p>
                            </div>
                        </div>
                        <span class="bhw-status-pill is-standby">STANDBY</span>
                    </div>

                    <div class="bhw-disaster-metrics">
                        <div class="bhw-metric-item">
                            <span>CURRENT EVACUEES</span>
                            <strong>{{ number_format($currentlyEvacuatedCount) }} Individuals</strong>
                        </div>
                        <div class="bhw-metric-item">
                            <span>EVACUATION CENTERS</span>
                            <strong>{{ number_format($activeCentersCount) }} Active Sites</strong>
                        </div>
                        <div class="bhw-metric-item">
                            <span>RESPONSE HOURS</span>
                            <strong class="is-green">{{ $responseHoursLabel }}</strong>
                        </div>
                    </div>

                    <div class="bhw-note-box">
                        <strong>OPERATIONAL NOTES</strong>
                        <p>
                            No active or monitoring disaster events are currently open. {{ number_format($totalHouseholds) }} approved households and {{ number_format($totalFamilyMembers) }} residents are on file.
                        </p>
                    </div>
                @endif
            </section>

            {{-- RECENT EVACUEE ACTIVITY & MOVEMENTS --}}
            <section class="bhw-card bhw-activity-card" aria-label="Recent evacuee activity and movements">
                <div class="bhw-card-header">
                    <h2>
                        <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i>
                        Recent Evacuee Activity &amp; Movements
                    </h2>
                </div>

                <div class="bhw-table-wrap">
                    <table class="bhw-table">
                        <thead>
                            <tr>
                                <th scope="col">Family Head</th>
                                <th scope="col">Evacuation Center</th>
                                <th scope="col">Status</th>
                                <th scope="col">Date</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentMovements as $movement)
                                @php
                                    $rec = $movement->evacuationRecord;
                                    $statusText = $movement->new_status ?? ($rec->status ?? 'Updated');
                                    $isReturned = in_array($statusText, ['Returned Home', 'Released / Returned'], true);
                                    $dt = $movement->movement_at ?? $movement->created_at;
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $rec->household->household_head_name ?? 'Unknown Household' }}</strong>
                                    </td>
                                    <td>{{ $rec->evacuationCenter->center_name ?? '—' }}</td>
                                    <td>
                                        <span class="bhw-row-pill {{ $isReturned ? 'is-returned' : 'is-checked-in' }}">
                                            {{ $statusText }}
                                        </span>
                                    </td>
                                    <td class="bhw-date-col">
                                        {{ $dt ? \Carbon\Carbon::parse($dt)->format('M d, Y h:i A') : '—' }}
                                    </td>
                                    <td>
                                        @if($rec)
                                            <a href="{{ route('user.evacuee.records.show', $rec->id) }}" class="bhw-log-btn">
                                                <i class="fa-solid fa-file-pen" aria-hidden="true"></i>
                                                Log Movement
                                            </a>
                                        @else
                                            <span>—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                @if($recentRecords->isNotEmpty())
                                    @foreach($recentRecords as $rec)
                                        @php
                                            $isReturned = in_array($rec->status, ['Returned Home', 'Released / Returned'], true);
                                            $dt = $rec->evacuated_at ?? $rec->created_at;
                                        @endphp
                                        <tr>
                                            <td>
                                                <strong>{{ $rec->household->household_head_name ?? 'Unknown Household' }}</strong>
                                            </td>
                                            <td>{{ $rec->evacuationCenter->center_name ?? '—' }}</td>
                                            <td>
                                                <span class="bhw-row-pill {{ $isReturned ? 'is-returned' : 'is-checked-in' }}">
                                                    {{ $rec->status }}
                                                </span>
                                            </td>
                                            <td class="bhw-date-col">
                                                {{ $dt ? \Carbon\Carbon::parse($dt)->format('M d, Y h:i A') : '—' }}
                                            </td>
                                            <td>
                                                <a href="{{ route('user.evacuee.records.show', $rec->id) }}" class="bhw-log-btn">
                                                    <i class="fa-solid fa-file-pen" aria-hidden="true"></i>
                                                    Log Movement
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="5" class="bhw-empty-row">
                                            No recent evacuee activity or movement logs recorded yet.
                                        </td>
                                    </tr>
                                @endif
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="bhw-activity-footer-note">
                    <span>RECENT ACTIVITY NOTE</span>
                    <p>
                        {{ number_format($activeFamiliesCount) }} {{ \Illuminate\Support\Str::plural('family', $activeFamiliesCount) }} currently in active evacuation status across {{ number_format($activeCentersCount) }} {{ \Illuminate\Support\Str::plural('center', $activeCentersCount) }}, with {{ number_format($vulnerableCount) }} vulnerable {{ \Illuminate\Support\Str::plural('individual', $vulnerableCount) }} on record.
                    </p>
                </div>
            </section>

        </div>

        {{-- RIGHT COLUMN: QUICK ACTIONS + EVACUATION CENTER OCCUPANCY --}}
        <div class="bhw-col-right">

            {{-- QUICK ACTIONS --}}
            <section class="bhw-card bhw-actions-card" aria-label="Quick actions">
                <h2>Quick Actions</h2>

                <div class="bhw-action-list">
                    <a href="{{ route('user.household.create') }}" class="bhw-action-item">
                        <span class="bhw-action-icon is-blue" aria-hidden="true">
                            <i class="fa-solid fa-house-circle-check"></i>
                        </span>
                        <span class="bhw-action-text">
                            <strong>Register Household</strong>
                            <small>Create household &amp; list family members</small>
                        </span>
                        <i class="fa-solid fa-chevron-down bhw-action-chevron" aria-hidden="true"></i>
                    </a>

                    <a href="{{ route('user.evacuee.monitoring') }}" class="bhw-action-item">
                        <span class="bhw-action-icon is-orange" aria-hidden="true">
                            <i class="fa-solid fa-clipboard-user"></i>
                        </span>
                        <span class="bhw-action-text">
                            <strong>Record Evacuees</strong>
                            <small>Track admissions &amp; transfers in centers</small>
                        </span>
                        <i class="fa-solid fa-chevron-down bhw-action-chevron" aria-hidden="true"></i>
                    </a>

                    <a href="{{ route('user.evacuee.monitoring', ['status' => 'For Monitoring']) }}" class="bhw-action-item">
                        <span class="bhw-action-icon is-green" aria-hidden="true">
                            <i class="fa-solid fa-heart-pulse"></i>
                        </span>
                        <span class="bhw-action-text">
                            <strong>Update Evacuee Status</strong>
                            <small>Process releases or update medical logs</small>
                        </span>
                        <i class="fa-solid fa-chevron-down bhw-action-chevron" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="bhw-mini-note">
                    <strong>QUICK ACTIONS NOTE</strong>
                    <p>
                        Use these actions to register new households, monitor evacuee movements, and update health status within your barangay scope.
                    </p>
                </div>
            </section>

            {{-- EVACUATION CENTER OCCUPANCY --}}
            <section class="bhw-occupancy-card" aria-label="Evacuation center occupancy">
                <h2>Evacuation Center Occupancy</h2>

                @forelse($centerOccupancies as $occ)
                    <div class="bhw-occ-row">
                        <div class="bhw-occ-meta">
                            <span>{{ $occ['name'] }}</span>
                            <strong>
                                {{ $occ['occupied'] }} / {{ $occ['capacity'] > 0 ? $occ['capacity'] . ' Cap' : 'Uncapped' }}
                            </strong>
                        </div>
                        <div class="bhw-occ-track"
                             role="progressbar"
                             aria-label="{{ $occ['name'] }} occupancy"
                             aria-valuenow="{{ $occ['percent'] }}"
                             aria-valuemin="0"
                             aria-valuemax="100">
                            <div class="bhw-occ-fill {{ $occ['percent'] >= 85 ? 'is-high' : ($occ['percent'] >= 50 ? 'is-mid' : 'is-low') }}"
                                 data-width="{{ $occ['percent'] }}"
                                 style="width: {{ $occ['percent'] }}%;"></div>
                        </div>
                    </div>
                @empty
                    <p class="bhw-occ-empty">No evacuation centers recorded yet.</p>
                @endforelse

                <div class="bhw-occ-note">
                    <strong>OPERATIONAL NOTE</strong>
                    <p id="occupancySummaryText">
                        @if($centerOccupancies->isNotEmpty())
                            @php
                                $topTwo = $centerOccupancies->take(2)->values();
                            @endphp
                            @foreach($topTwo as $i => $item)
                                {{ $item['name'] }} is at {{ $item['percent'] }}% occupancy{{ $i < $topTwo->count() - 1 ? ', while ' : '.' }}
                            @endforeach
                        @else
                            Add evacuation centers in the system to track live occupancy rates.
                        @endif
                    </p>
                </div>
            </section>

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/user-dashboard.js') }}" defer></script>
@endpush