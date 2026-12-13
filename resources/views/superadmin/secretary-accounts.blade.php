@extends('superadmin.layouts.app')

@section('title', 'Secretary Accounts')
@section('page-title', 'Secretary Accounts')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/superadmin-secretary-accounts.css') }}">
@endpush

@section('content')
@php
    $secretaries = $secretaries ?? [];
    $selectedSecretary = $selectedSecretary ?? null;

    $enabledCount = $enabledCount ?? collect($secretaries)
        ->where('account_status', 'active')
        ->count();

    $inactiveCount = $inactiveCount ?? collect($secretaries)
        ->where('account_status', 'inactive')
        ->count();
@endphp

<div class="sa-secretary-page">

    {{-- PAGE HEADER --}}
    <div class="sa-page-heading">
        <div>
            <h1>Barangay Secretary Accounts</h1>
            <p>Manage approved Barangay Secretary and Barangay Treasurer accounts.</p>
        </div>
    </div>

    {{-- SERVER FEEDBACK --}}
    @if(session('success'))
        <div class="sa-server-message sa-success-message" role="alert">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="sa-server-message sa-error-message" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="sa-server-message sa-error-message" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>
                <strong>Please correct the following:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- INFORMATION BANNER --}}
    <div class="sa-info-banner">
        <div class="sa-info-icon">
            <i class="fa-solid fa-circle-info"></i>
        </div>

        <div>
            <strong>Approved Barangay Accounts</strong>
            <p>
                This page manages existing approved Secretary and Treasurer accounts.
                Barangay Health Worker accounts are managed by their respective Barangay Secretary.
                Account application approval and rejection are handled in Admin Verification.
            </p>
        </div>
    </div>

    {{-- SUMMARY CARDS --}}
    <div class="sa-summary-cards">

        <div class="sa-summary-card">
            <div class="sa-summary-icon">
                <i class="fa-solid fa-users"></i>
            </div>

            <div>
                <span>Total Approved Accounts</span>
                <h2>{{ count($secretaries) }}</h2>
            </div>
        </div>

        <div class="sa-summary-card">
            <div class="sa-summary-icon sa-enabled-icon">
                <i class="fa-solid fa-user-check"></i>
            </div>

            <div>
                <span>Active Accounts</span>
                <h2>{{ $enabledCount }}</h2>
            </div>
        </div>

        <div class="sa-summary-card">
            <div class="sa-summary-icon sa-disabled-icon">
                <i class="fa-solid fa-user-slash"></i>
            </div>

            <div>
                <span>Inactive Accounts</span>
                <h2>{{ $inactiveCount }}</h2>
            </div>
        </div>

    </div>

    {{-- ACCOUNT DIRECTORY --}}
    <div class="sa-directory-card">

        <div class="sa-directory-header">
            <div>
                <h2>Account Directory</h2>
                <p>View, edit, activate, deactivate, or delete approved accounts.</p>
            </div>

            <span class="sa-total-count" id="assignedCount">
                {{ count($secretaries) }} Accounts
            </span>
        </div>

        {{-- SEARCH AND FILTER --}}
        <div class="sa-toolbar">

            <div class="sa-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="search"
                    id="secretarySearch"
                    placeholder="Search name, username, or barangay..."
                    aria-label="Search approved accounts"
                >
            </div>

            <select id="statusFilter" aria-label="Filter accounts by status">
                <option value="">All Account Status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>

        </div>

        {{-- TABLE --}}
        <div class="sa-table-wrapper">

            <table class="sa-table" id="secretaryTable">

                <thead>
                    <tr>
                        <th>Account Holder</th>
                        <th>Username</th>
                        <th>Assigned Barangay</th>
                        <th>Position</th>
                        <th>Approval Status</th>
                        <th>Account Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody id="secretaryTableBody">

                    @forelse($secretaries as $secretary)

                        @php
                            $accountStatus = strtolower($secretary['account_status'] ?? 'active');
                            $approvalStatus = strtolower($secretary['status'] ?? 'approved');

                            $isActive = $accountStatus === 'active';
                            $isSelected = $selectedSecretary
                                && ($selectedSecretary['id'] ?? null) == ($secretary['id'] ?? null);
                        @endphp

                        <tr
                            data-id="{{ $secretary['id'] }}"
                            data-name="{{ $secretary['name'] ?? '' }}"
                            data-username="{{ $secretary['username'] ?? '' }}"
                            data-barangay="{{ $secretary['barangay'] ?? '' }}"
                            data-approval="{{ $approvalStatus }}"
                            data-account="{{ $accountStatus }}"
                            class="{{ $isSelected ? 'selected-row' : '' }}"
                        >

                            <td>
                                <div class="sa-account-person">
                                    <div class="sa-avatar">
                                        {{ strtoupper(substr($secretary['name'] ?? 'U', 0, 1)) }}
                                    </div>

                                    <div>
                                        <strong>{{ $secretary['name'] ?? '—' }}</strong>
                                        <small>{{ $secretary['email'] ?? 'No email address' }}</small>
                                    </div>
                                </div>
                            </td>

                            <td>{{ $secretary['username'] ?? '—' }}</td>

                            <td>
                                <div class="sa-barangay-info">
                                    <strong>{{ $secretary['barangay'] ?? '—' }}</strong>
                                    <small>{{ $secretary['barangay_code'] ?? '' }}</small>
                                </div>
                            </td>

                            <td>{{ $secretary['position'] ?? 'Barangay Secretary' }}</td>

                            <td>
                                <span class="sa-approval-badge sa-approved">
                                    <i class="fa-solid fa-circle-check"></i>
                                    Approved
                                </span>
                            </td>

                            <td>
                                <span class="sa-account-badge {{ $isActive ? 'sa-active' : 'sa-inactive' }}">
                                    {{ $isActive ? 'Active' : 'Inactive' }}
                                </span>
                            </td>

                            <td>
                                <div class="sa-action-buttons">

                                    <button
                                        type="button"
                                        class="sa-action-btn sa-view-btn view-secretary"
                                        data-id="{{ $secretary['id'] }}"
                                        aria-label="View {{ $secretary['name'] ?? 'account' }}"
                                        title="View account"
                                    >
                                        <i class="fa-solid fa-eye"></i>
                                    </button>

                                    <button
                                        type="button"
                                        class="sa-action-btn sa-edit-btn edit-secretary"
                                        data-id="{{ $secretary['id'] }}"
                                        aria-label="Edit {{ $secretary['name'] ?? 'account' }}"
                                        title="Edit account"
                                    >
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('superadmin.secretary-accounts.toggle-status', $secretary['id']) }}"
                                        class="sa-inline-form"
                                        onsubmit="return confirm('Are you sure you want to {{ $isActive ? 'deactivate' : 'activate' }} this account?');"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            type="submit"
                                            class="sa-action-btn {{ $isActive ? 'sa-deactivate-btn' : 'sa-activate-btn' }}"
                                            title="{{ $isActive ? 'Deactivate account' : 'Activate account' }}"
                                            aria-label="{{ $isActive ? 'Deactivate' : 'Activate' }} {{ $secretary['name'] ?? 'account' }}"
                                        >
                                            <i class="fa-solid {{ $isActive ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('superadmin.secretary-accounts.destroy', $secretary['id']) }}"
                                        class="sa-inline-form"
                                        onsubmit="return confirm('Are you sure you want to permanently delete this account?');"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="sa-action-btn sa-delete-btn"
                                            title="Delete account"
                                            aria-label="Delete {{ $secretary['name'] ?? 'account' }}"
                                        >
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="sa-empty-row">
                                <i class="fa-solid fa-users"></i>
                                <strong>No approved accounts found</strong>
                                <p>Approved Barangay Secretary and Treasurer accounts will appear here.</p>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>

        </div>

        <div id="secretaryEmpty" class="sa-empty-state" hidden>
            <i class="fa-solid fa-magnifying-glass"></i>
            <p>No accounts match your search.</p>
        </div>

        {{-- PAGINATION --}}
        <div class="sa-pagination-wrapper">
            <span id="secretaryPaginationInfo">
                Showing {{ count($secretaries) }} of {{ count($secretaries) }} accounts
            </span>

            <div class="sa-pagination" id="secretaryPagination"></div>
        </div>

    </div>

    {{-- ACCOUNT DETAILS MODAL --}}
    <div class="sa-modal-overlay" id="accountModal" aria-hidden="true">

        <div class="sa-modal" role="dialog" aria-modal="true" aria-labelledby="accountModalTitle">

            <div class="sa-modal-header">
                <div>
                    <h2 id="accountModalTitle">Account Details</h2>
                    <p>Approved barangay account information</p>
                </div>

                <button type="button" class="sa-modal-close" data-close-modal="accountModal" aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="sa-modal-body">

                <div class="sa-profile-header">
                    <div class="sa-profile-avatar" id="modalAvatar">U</div>

                    <div>
                        <h3 id="modalName">Account Name</h3>
                        <p id="modalPosition">Barangay Secretary</p>
                    </div>
                </div>

                <div class="sa-details-grid">

                    <div class="sa-detail-item">
                        <label>Username</label>
                        <strong id="modalUsername">—</strong>
                    </div>

                    <div class="sa-detail-item">
                        <label>Email Address</label>
                        <strong id="modalEmail">—</strong>
                    </div>

                    <div class="sa-detail-item">
                        <label>Contact Number</label>
                        <strong id="modalContact">—</strong>
                    </div>

                    <div class="sa-detail-item">
                        <label>Assigned Barangay</label>
                        <strong id="modalBarangay">—</strong>
                    </div>

                    <div class="sa-detail-item">
                        <label>Barangay Code</label>
                        <strong id="modalCode">—</strong>
                    </div>

                    <div class="sa-detail-item">
                        <label>Date Submitted</label>
                        <strong id="modalSubmitted">—</strong>
                    </div>

                    <div class="sa-detail-item">
                        <label>Approval Status</label>
                        <strong id="modalApproval" class="sa-approved-text">Approved</strong>
                    </div>

                    <div class="sa-detail-item">
                        <label>Account Status</label>
                        <strong id="modalAccountStatus">—</strong>
                    </div>

                </div>

                <div class="sa-account-notice" id="accountNotice">
                    This account has been approved.
                </div>

            </div>

            <div class="sa-modal-footer">
                <button type="button" class="sa-btn sa-secondary-btn" data-close-modal="accountModal">
                    Close
                </button>
            </div>

        </div>
    </div>

    {{-- EDIT ACCOUNT MODAL --}}
    <div class="sa-modal-overlay" id="editSecretaryModal" aria-hidden="true">

        <div class="sa-modal" role="dialog" aria-modal="true" aria-labelledby="editSecretaryTitle">

            <div class="sa-modal-header">
                <div>
                    <h2 id="editSecretaryTitle">Edit Account</h2>
                    <p>Update the approved account holder's information.</p>
                </div>

                <button
                    type="button"
                    class="sa-modal-close"
                    data-close-modal="editSecretaryModal"
                    aria-label="Close edit form"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="editSecretaryForm" method="POST">

                @csrf
                @method('PUT')

                <div class="sa-modal-body">

                    <div class="sa-form-group">
                        <label for="editSecretaryName">Full Name <span>*</span></label>
                        <input
                            type="text"
                            id="editSecretaryName"
                            name="name"
                            maxlength="255"
                            required
                        >
                    </div>

                    <div class="sa-form-group">
                        <label for="editSecretaryUsername">Username <span>*</span></label>
                        <input
                            type="text"
                            id="editSecretaryUsername"
                            name="username"
                            maxlength="255"
                            required
                        >
                    </div>

                    <div class="sa-form-group">
                        <label for="editSecretaryEmail">Email Address <span>*</span></label>
                        <input
                            type="email"
                            id="editSecretaryEmail"
                            name="email"
                            maxlength="255"
                            required
                        >
                    </div>

                    <div class="sa-form-group">
                        <label for="editSecretaryContact">Contact Number</label>
                        <input
                            type="text"
                            id="editSecretaryContact"
                            name="contact_number"
                            maxlength="30"
                        >
                    </div>

                </div>

                <div class="sa-modal-footer">
                    <button
                        type="button"
                        class="sa-btn sa-secondary-btn"
                        data-close-modal="editSecretaryModal"
                    >
                        Cancel
                    </button>

                    <button type="submit" class="sa-btn sa-primary-btn">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Save Changes
                    </button>
                </div>

            </form>

        </div>
    </div>

    {{-- APPLICATION VERIFICATION LINK --}}
    <div class="sa-verification-link">
        <div>
            <strong>Need to review a new account application?</strong>
            <p>Account application approval and rejection are handled separately.</p>
        </div>

        <a href="{{ route('superadmin.admin-verification') }}" class="sa-btn sa-secondary-btn">
            <i class="fa-solid fa-clipboard-check"></i>
            Go to Admin Verification
        </a>
    </div>

</div>

{{-- DATA FOR THE PAGE JAVASCRIPT --}}
<script>
    window.secretaryAccountsData = @json($secretaries);
    window.selectedSecretaryId = @json($selectedSecretary['id'] ?? null);
</script>
@endsection

@push('scripts')
<script src="{{ asset('js/superadmin-secretary-accounts.js') }}"></script>
@endpush