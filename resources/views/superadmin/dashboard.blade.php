@extends('superadmin.layouts.app')

@section('title', 'Super Admin Dashboard')

@section('page-title', 'Dashboard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@section('content')

<!-- PAGE HEADING -->
<div class="sa-page-heading">

    <div>
        <h1>Super Admin Dashboard</h1>

        <p>
            Municipal overview · Placer, Surigao del Norte · Caraga
        </p>
    </div>

    <div class="sa-heading-actions">

        <a href="{{ route('superadmin.admin-verification') }}"
           class="sa-btn sa-btn-outline">

            Review Applications

        </a>

        <a href="{{ route('superadmin.register-barangay') }}"
           class="sa-btn sa-btn-primary">

            <i class="fa-solid fa-plus"></i>
            Register Barangay

        </a>

    </div>

</div>


<!-- ==========================================
     DATABASE STATISTICS
========================================== -->

<div class="sa-stats-grid">

    <!-- TOTAL BARANGAYS -->
    <div class="sa-stat-card">

        <div class="sa-stat-top">
            <span>Total Barangays</span>
            <i class="fa-solid fa-building"></i>
        </div>

        <h2>{{ $totalBarangays }}</h2>

        <small>Registered in Placer</small>

    </div>


    <!-- ACTIVE BARANGAYS -->
    <div class="sa-stat-card">

        <div class="sa-stat-top">
            <span>Active Barangays</span>
            <i class="fa-regular fa-circle-check"></i>
        </div>

        <h2>{{ $activeBarangays }}</h2>

        <small>Barangay records marked active</small>

    </div>


    <!-- PENDING ADMIN APPROVALS -->
    <div class="sa-stat-card">

        <div class="sa-stat-top">
            <span>Pending Admin Approvals</span>
            <i class="fa-solid fa-shield-halved"></i>
        </div>

        <h2>{{ $pendingAdminApprovals }}</h2>

        <small>Secretary / Treasurer applications awaiting review</small>

    </div>


    <!-- TOTAL USERS -->
    <div class="sa-stat-card">

        <div class="sa-stat-top">
            <span>Total Users</span>
            <i class="fa-solid fa-users"></i>
        </div>

        <h2>{{ $totalUsers }}</h2>

        <small>Excluding Super Admin</small>

    </div>

</div>


<!-- ==========================================
     BARANGAY OVERVIEW
========================================== -->

<div class="sa-panel sa-barangay-panel"
     id="barangay-overview">

    <div class="sa-panel-header">

        <div>
            <h3>Barangay overview</h3>

            <p class="sa-muted">
                Registered barangays within the municipality
            </p>
        </div>

        <a href="{{ route('superadmin.barangay-management') }}"
           class="sa-manage-link">

            Manage barangays
            <i class="fa-solid fa-arrow-right"></i>

        </a>

    </div>


    <div class="sa-table-container">

        <table class="sa-table">

            <thead>
                <tr>
                    <th>Barangay Code</th>
                    <th>Barangay Name</th>
                    <th>Assigned Position</th>
                    <th>Registration Date</th>
                    <th>Account Status</th>
                    <th>Municipal Jurisdiction</th>
                </tr>
            </thead>


            <tbody>

                @forelse($barangays as $barangay)

                    <tr>

                        <!-- BARANGAY CODE -->
                        <td>
                            {{ $barangay->code }}
                        </td>


                        <!-- BARANGAY NAME -->
                        <td>
                            <strong>
                                {{ $barangay->name }}
                            </strong>
                        </td>


                        <!-- ASSIGNED POSITION (SECRETARY OR TREASURER) -->
                        <td>

                            @if($barangay->secretary_name)

                                {{ $barangay->secretary_name }}

                            @else

                                <span class="sa-muted">
                                    Not assigned
                                </span>

                            @endif

                        </td>


                        <!-- REGISTRATION DATE -->
                        <td>

                            {{ $barangay->created_at
                                ? \Carbon\Carbon::parse($barangay->created_at)->format('M d, Y')
                                : 'N/A'
                            }}

                        </td>


                        <!-- ACCOUNT STATUS -->
                        <td>

                            @if(!$barangay->secretary_name)

                                <span class="sa-status pending">
                                    Unassigned
                                </span>

                            @elseif(
                                $barangay->secretary_status === 'approved' &&
                                $barangay->secretary_account_status === 'active'
                            )

                                <span class="sa-status active">
                                    Active
                                </span>

                            @elseif($barangay->secretary_status === 'pending')

                                <span class="sa-status pending">
                                    Pending approval
                                </span>

                            @else

                                <span class="sa-status pending">
                                    {{ ucfirst($barangay->secretary_account_status ?? 'Inactive') }}
                                </span>

                            @endif

                        </td>


                        <!-- MUNICIPAL JURISDICTION -->
                        <td>
                            Placer · Surigao del Norte
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="6" class="sa-empty-state">

                            No barangay records found.

                            <a href="{{ route('superadmin.register-barangay') }}">
                                Register the first barangay
                            </a>

                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>


    <!-- TABLE FOOTER -->
    <div class="sa-table-footer">

        <span>
            Showing {{ $barangays->count() }}
            of {{ $totalBarangays }} registered barangays
        </span>

    </div>

</div>


<!-- ==========================================
     BOTTOM DASHBOARD
========================================== -->

<div class="sa-bottom-grid">


    <!-- LATEST BARANGAY REGISTRATIONS -->
    <div class="sa-panel">

        <div class="sa-panel-header">

            <h3>Latest barangay registrations</h3>

            <span class="sa-muted">
                Latest database records
            </span>

        </div>


        <div class="sa-activity-list">

            @forelse($latestBarangays as $barangay)

                <div class="sa-activity-item">

                    <i class="fa-solid fa-building"></i>

                    <div>

                        <strong>
                            {{ $barangay->name }}
                        </strong>

                        <small>
                            {{ $barangay->code }}
                        </small>

                    </div>

                    <span>
                        {{ $barangay->created_at
                            ? \Carbon\Carbon::parse($barangay->created_at)->format('M d, Y')
                            : 'N/A'
                        }}
                    </span>

                </div>

            @empty

                <p class="sa-muted">
                    No barangay registrations available.
                </p>

            @endforelse

        </div>

    </div>


    <!-- ACCOUNT STATUS SUMMARY -->
    <div class="sa-panel sa-account-panel">

        <div class="sa-panel-header">

            <h3>Account status summary</h3>

        </div>


        <div class="sa-account-row">

            <span>Enabled users</span>

            <strong class="sa-count green">
                {{ $enabledUsers }}
            </strong>

        </div>


        <div class="sa-account-row">

            <span>Pending / disabled users</span>

            <strong class="sa-count yellow">
                {{ $pendingOrDisabledUsers }}
            </strong>

        </div>


        <div class="sa-account-row">

            <span>Approved secretaries / treasurers</span>

            <strong class="sa-count blue">
                {{ $approvedSecretaries }} of {{ $totalSecretaries }}
            </strong>

        </div>


        <div class="sa-account-row">

            <span>BHW accounts</span>

            <strong>
                {{ $totalBhw }}
            </strong>

        </div>


        <p class="sa-account-note">

            Account information is retrieved directly from
            the registered system users.

        </p>

    </div>

</div>

@endsection