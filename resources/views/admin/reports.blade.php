@extends('admin.layout')

@section('title', 'Reports')
@section('page-heading', 'Reports')
@section('page-subtitle', ($barangay->barangay_name ?? 'Barangay') . ', ' . ($barangay->municipality ?? 'Placer') . ', ' . ($barangay->province ?? 'Surigao del Norte'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-reports.css') }}">
@endpush

@section('content')
<div class="rep-panel" id="adminReportsPanel">

    <header class="rep-head">
        <h1>Reports Panel</h1>
        <p>View important barangay disaster and evacuation information. Generated records, counts, and critical timelines.</p>
    </header>

    {{-- TOP 4 KPI CARDS --}}
    <section class="rep-kpi-grid" aria-label="Key report metrics">
        <article class="rep-kpi-card">
            <span class="rep-kpi-icon is-blue" aria-hidden="true">
                <i class="fa-solid fa-house-chimney"></i>
            </span>
            <div>
                <span>{{ $hasEvacFilter ? 'EVACUATED HOUSEHOLDS' : 'TOTAL HOUSEHOLDS' }}</span>
                <strong>{{ number_format($totalHouseholds) }}</strong>
            </div>
        </article>

        <article class="rep-kpi-card">
            <span class="rep-kpi-icon is-purple" aria-hidden="true">
                <i class="fa-solid fa-file-lines"></i>
            </span>
            <div>
                <span>TOTAL EVACUEES</span>
                <strong>{{ number_format($totalEvacuees) }}</strong>
            </div>
        </article>

        <article class="rep-kpi-card">
            <span class="rep-kpi-icon is-green" aria-hidden="true">
                <i class="fa-solid fa-house-flag"></i>
            </span>
            <div>
                <span>EVACUATION CENTERS</span>
                <strong>{{ number_format($evacuationCentersCount) }}</strong>
            </div>
        </article>

        <article class="rep-kpi-card">
            <span class="rep-kpi-icon is-amber" aria-hidden="true">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </span>
            <div>
                <span>ACTIVE DISASTER</span>
                <strong>{{ number_format($activeDisasterCount) }}</strong>
            </div>
        </article>
    </section>

    {{-- FILTER BAR --}}
    <form method="GET" action="{{ route('admin.reports') }}" class="rep-filter-bar" id="reportsFilterForm">
        <div class="rep-filter-field">
            <label for="repRange">Date Range</label>
            <select id="repRange" name="range">
                <option value="all" @selected($range === 'all')>All Records</option>
                <option value="7d" @selected($range === '7d')>Last 7 Days</option>
                <option value="30d" @selected($range === '30d')>Last 30 Days</option>
                <option value="90d" @selected($range === '90d')>Last 90 Days</option>
                <option value="year" @selected($range === 'year')>This Year ({{ now()->year }})</option>
            </select>
        </div>

        <div class="rep-filter-field">
            <label for="repEvent">Disaster/Event</label>
            <select id="repEvent" name="event_id">
                <option value="">All Disasters</option>
                @foreach($events as $ev)
                    <option value="{{ $ev->id }}" @selected((string) $eventId === (string) $ev->id)>
                        {{ $ev->event_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="rep-filter-field">
            <label for="repCenter">Evacuation Center</label>
            <select id="repCenter" name="center_id">
                <option value="">All Centers ({{ $centers->count() }} Centers)</option>
                @foreach($centers as $c)
                    <option value="{{ $c->id }}" @selected((string) $centerId === (string) $c->id)>
                        {{ $c->{$centerNameCol} ?? 'Center #' . $c->id }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="rep-filter-field">
            <label for="repType">Report Type</label>
            <select id="repType" name="report_type">
                <option value="comprehensive" @selected($reportType === 'comprehensive')>Comprehensive Overview</option>
                <option value="purok" @selected($reportType === 'purok')>Household Summary by Purok</option>
                <option value="centers" @selected($reportType === 'centers')>Center Capacity &amp; Status</option>
                <option value="incidents" @selected($reportType === 'incidents')>Disaster / Incident Log</option>
            </select>
        </div>

        <div class="rep-filter-actions">
            <button type="submit" class="rep-btn-primary">
                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                View Report
            </button>
            <button type="button" class="rep-btn-outline" id="printReportBtn">
                <i class="fa-solid fa-print" aria-hidden="true"></i>
                Print
            </button>
            <a href="{{ route('admin.reports') }}" class="rep-btn-clear">Clear</a>
        </div>
    </form>

    {{-- MAIN REPORT GRID --}}
    <div class="rep-grid" @if($reportType !== 'comprehensive') style="grid-template-columns: 1fr;" @endif>

        {{-- 1. HOUSEHOLD SUMMARY (BY PUROK) --}}
        @if($reportType === 'comprehensive' || $reportType === 'purok')
            <section class="rep-section" aria-label="Household summary by purok">
                <div class="rep-section-banner">
                    <i class="fa-solid fa-house-chimney" aria-hidden="true"></i>
                    <h2>Household Summary (By Purok)</h2>
                </div>

                <div class="rep-section-body">
                    <div class="rep-legend" aria-hidden="true">
                        <span><i class="dot-hh"></i> Households</span>
                        <span><i class="dot-mem"></i> Total Members</span>
                        <span><i class="dot-vul"></i> Vulnerable</span>
                    </div>

                    @if($purokSummary->isNotEmpty())
                        <div class="rep-purok-bars">
                            @foreach($purokSummary as $row)
                                @php
                                    $hhPct = (int) round(($row['households'] / $maxPurokMetric) * 100);
                                    $memPct = (int) round(($row['members'] / $maxPurokMetric) * 100);
                                    $vulPct = (int) round(($row['vulnerable'] / $maxPurokMetric) * 100);
                                @endphp
                                <div class="rep-purok-col">
                                    <div class="rep-bar-group">
                                        <div class="rep-bar is-hh" style="height: {{ max(4, $hhPct) }}%;" title="Households: {{ $row['households'] }}"></div>
                                        <div class="rep-bar is-mem" style="height: {{ max(4, $memPct) }}%;" title="Total Members: {{ $row['members'] }}"></div>
                                        <div class="rep-bar is-vul" style="height: {{ max(4, $vulPct) }}%;" title="Vulnerable: {{ $row['vulnerable'] }}"></div>
                                    </div>
                                    <strong>{{ $row['purok'] }}</strong>
                                    <small>{{ $row['households'] }} - {{ $row['members'] }} - {{ $row['vulnerable'] }}</small>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="rep-empty">No household records available for the selected filters.</p>
                    @endif
                </div>
            </section>
        @endif

        {{-- 2. EVACUATION CENTER CAPACITY & STATUS --}}
        @if($reportType === 'comprehensive' || $reportType === 'centers')
            <section class="rep-section" aria-label="Evacuation center capacity and status">
                <div class="rep-section-banner">
                    <i class="fa-solid fa-house-flag" aria-hidden="true"></i>
                    <h2>Evacuation Center Capacity &amp; Status</h2>
                </div>

                <div class="rep-section-body">
                    @forelse($centerCapacityRows as $cRow)
                        @php
                            $stLower = strtolower((string) $cRow['status']);
                            $tagClass = str_contains($stLower, 'full') ? 'is-full' : (str_contains($stLower, 'standby') || str_contains($stLower, 'maintenance') || str_contains($stLower, 'unavailable') ? 'is-standby' : 'is-open');
                            $barClass = $cRow['percent'] >= 85 ? 'is-high' : ($cRow['percent'] >= 50 ? 'is-mid' : 'is-low');
                        @endphp
                        <div class="rep-cap-item">
                            <div class="rep-cap-top">
                                <strong>{{ $cRow['name'] }}</strong>
                                <span class="rep-cap-badge {{ $tagClass }}">{{ $cRow['status'] }}</span>
                            </div>
                            <div class="rep-cap-sub">
                                <span>{{ $cRow['percent'] }}%</span>
                                <span>{{ $cRow['occupied'] }} / {{ $cRow['capacity'] > 0 ? $cRow['capacity'] : '—' }}</span>
                            </div>
                            <div class="rep-cap-track"
                                 role="progressbar"
                                 aria-label="{{ $cRow['name'] }} capacity"
                                 aria-valuenow="{{ $cRow['percent'] }}"
                                 aria-valuemin="0"
                                 aria-valuemax="100">
                                <div class="rep-cap-fill {{ $barClass }}"
                                     data-width="{{ $cRow['percent'] }}"
                                     style="width: {{ $cRow['percent'] }}%;"></div>
                            </div>
                        </div>
                    @empty
                        <p class="rep-empty">No evacuation centers found for the selected filter.</p>
                    @endforelse
                </div>
            </section>
        @endif

        {{-- 3. EVACUATION SUMMARY STATISTICS --}}
        @if($reportType === 'comprehensive')
            <section class="rep-section" aria-label="Evacuation summary statistics">
                <div class="rep-section-banner">
                    <i class="fa-solid fa-chart-pie" aria-hidden="true"></i>
                    <h2>Evacuation Summary Statistics</h2>
                </div>

                <div class="rep-section-body rep-stats-split">
                    <div class="rep-vuln-box">
                        <span>VULNERABLE INDIVIDUALS</span>
                        <strong>{{ number_format($vulnerableTotal) }} Total</strong>
                        <small>Elderly, minors &amp; vulnerable individuals</small>

                        <ul class="rep-vuln-legend">
                            <li><i class="lg-amber"></i> Senior Citizens {{ $seniorCount }}</li>
                            <li><i class="lg-red"></i> Minors / Children {{ $minorCount }}</li>
                            <li><i class="lg-blue"></i> Other Vulnerable Members {{ $otherVulnCount }}</li>
                        </ul>
                    </div>

                    @php
                        $evacPct = (int) round(($statusCounts['Evacuated'] / $donutTotal) * 100);
                        $monPct = (int) round((($statusCounts['For Monitoring'] + $statusCounts['Transferred']) / $donutTotal) * 100);
                        $retPct = max(0, 100 - min(100, $evacPct + $monPct));
                        $stop1 = $evacPct;
                        $stop2 = min(100, $evacPct + $monPct);
                    @endphp

                    <div class="rep-donut-wrap">
                        <div class="rep-donut"
                             style="background: conic-gradient(#dc2626 0% {{ $stop1 }}%, #f59e0b {{ $stop1 }}% {{ $stop2 }}%, #1d4ed8 {{ $stop2 }}% 100%);">
                            <div class="rep-donut-hole">
                                <strong>{{ number_format($donutCenterValue) }}</strong>
                                <span>Total Evacuees</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- 4. DISASTER / INCIDENT RECORDS --}}
        @if($reportType === 'comprehensive' || $reportType === 'incidents')
            <section class="rep-section" aria-label="Disaster and incident records">
                <div class="rep-section-banner">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <h2>Disaster / Incident Records</h2>
                </div>

                <div class="rep-section-body">
                    @forelse($incidentRecords as $inc)
                        <div class="rep-inc-row">
                            <div class="rep-inc-date">
                                <strong>{{ $inc['date_label'] }}</strong>
                                <span>{{ $inc['category'] }}</span>
                            </div>
                            <div class="rep-inc-title">
                                <span class="rep-inc-dot {{ $inc['is_active'] ? 'is-red' : 'is-green' }}" aria-hidden="true"></span>
                                <span>{{ $inc['title'] }}</span>
                            </div>
                            <span class="rep-inc-status {{ $inc['is_active'] ? 'is-active' : 'is-resolved' }}">
                                {{ $inc['status'] }}
                            </span>
                        </div>
                    @empty
                        <p class="rep-empty">No disaster or incident records found for the selected filters.</p>
                    @endforelse
                </div>
            </section>
        @endif

    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-reports.js') }}" defer></script>
@endpush