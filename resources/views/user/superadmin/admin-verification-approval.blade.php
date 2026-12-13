
@extends('superadmin.layouts.app')

@section('title', 'Admin Verification & Approval')
@section('page-title', 'Admin Verification & Approval')

@push('styles')
<link rel="stylesheet"
      href="{{ asset('css/admin-verification-approval.css') }}">
@endpush

@section('content')

@php
    $totalApplications = $applications->count();

    $documents = $activeApp ? [
        [
            'type' => 'appointment',
            'name' => 'Appointment Letter',
            'path' => $activeApp->appointment_letter_path,
        ],
        [
            'type' => 'government-id',
            'name' => 'Government-issued ID',
            'path' => $activeApp->government_id_path,
        ],
        [
            'type' => 'authorization',
            'name' => 'Barangay Authorization',
            'path' => $activeApp->barangay_authorization_path,
        ],
    ] : [];
@endphp

<div class="av-page">

    {{-- PAGE HEADER --}}
    <header class="av-heading">

        <div>
            <span class="av-eyebrow">MUNICIPAL ADMINISTRATION</span>

            <h1>Admin Verification &amp; Approval</h1>

            <p>
                Review applicant credentials and verify official
                authority before granting barangay-level access.
            </p>
        </div>

        <div class="av-heading-meta">
            <span class="av-meta-icon" aria-hidden="true">✓</span>

            <div>
                <strong>Account Verification</strong>
                <small>Barangay Administrator Applications</small>
            </div>
        </div>

    </header>

    {{-- NOTIFICATIONS --}}
    @if(session('success'))

        <div class="av-alert av-alert-success"
             role="status"
             aria-live="polite">

            <span class="av-alert-icon" aria-hidden="true">✓</span>

            <div>
                <strong>Action completed</strong>
                <p>{{ session('success') }}</p>
            </div>

        </div>

    @endif

    @if(session('error'))

        <div class="av-alert av-alert-error" role="alert">

            <strong>Unable to complete the action</strong>

            <p>{{ session('error') }}</p>

        </div>

    @endif

    @if($errors->any())

        <div class="av-alert av-alert-error" role="alert">

            <strong>Please correct the following:</strong>

            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>

        </div>

    @endif

    {{-- SUMMARY CARDS --}}
    <section class="av-summary" aria-label="Application statistics">

        <article class="av-stat-card">

            <div class="av-stat-icon av-icon-total" aria-hidden="true">
                ≡
            </div>

            <div>
                <span>Total Applications</span>
                <strong>{{ $totalApplications }}</strong>
                <small>All submitted applications</small>
            </div>

        </article>

        <article class="av-stat-card">

            <div class="av-stat-icon av-icon-pending" aria-hidden="true">
                ◷
            </div>

            <div>
                <span>Pending Review</span>
                <strong>{{ $pendingCount }}</strong>
                <small>Awaiting a decision</small>
            </div>

        </article>

        <article class="av-stat-card">

            <div class="av-stat-icon av-icon-approved" aria-hidden="true">
                ✓
            </div>

            <div>
                <span>Approved</span>
                <strong>{{ $approvedCount }}</strong>
                <small>Eligible for login</small>
            </div>

        </article>

        <article class="av-stat-card">

            <div class="av-stat-icon av-icon-rejected" aria-hidden="true">
                ×
            </div>

            <div>
                <span>Rejected</span>
                <strong>{{ $rejectedCount }}</strong>
                <small>Applications declined</small>
            </div>

        </article>

    </section>

    {{-- APPLICATION TABLE --}}
    <section class="av-card">

        <div class="av-card-header">

            <div>
                <h2>Secretary Applications</h2>

                <p>
                    Review and manage Barangay Secretary and Treasurer
                    registration applications.
                </p>
            </div>

        </div>

        <div class="av-toolbar">

            <div class="av-tabs"
                 role="group"
                 aria-label="Filter applications">

                <button type="button"
                        class="av-tab active"
                        data-filter="all"
                        aria-pressed="true">

                    All
                    <span>{{ $totalApplications }}</span>

                </button>

                <button type="button"
                        class="av-tab"
                        data-filter="pending"
                        aria-pressed="false">

                    Pending
                    <span>{{ $pendingCount }}</span>

                </button>

                <button type="button"
                        class="av-tab"
                        data-filter="approved"
                        aria-pressed="false">

                    Approved
                    <span>{{ $approvedCount }}</span>

                </button>

                <button type="button"
                        class="av-tab"
                        data-filter="rejected"
                        aria-pressed="false">

                    Rejected
                    <span>{{ $rejectedCount }}</span>

                </button>

            </div>

            <label class="av-search">

                <span class="sr-only">Search applications</span>

                <span aria-hidden="true">⌕</span>

                <input type="search"
                       id="avSearch"
                       placeholder="Search applicant or barangay">

            </label>

        </div>

        <div class="av-table-container">

            <table class="av-table" id="avTable">

                <caption class="sr-only">
                    Barangay Administrator applications and verification status.
                </caption>

                <thead>

                    <tr>
                        <th scope="col">Applicant</th>
                        <th scope="col">Username</th>
                        <th scope="col">Position</th>
                        <th scope="col">Barangay</th>
                        <th scope="col">Contact</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse($applications as $application)

                        @php
                            $status = strtolower($application->status);
                        @endphp

                        <tr
                            data-status="{{ $status }}"
                            data-search="{{ strtolower(
                                $application->name . ' ' .
                                $application->username . ' ' .
                                $application->email . ' ' .
                                $application->position . ' ' .
                                ($application->barangay->name ?? '')
                            ) }}"
                        >

                            <td>
                                <div class="av-applicant-cell">

                                    <span class="av-avatar" aria-hidden="true">
                                        {{ strtoupper(substr($application->name, 0, 1)) }}
                                    </span>

                                    <div>
                                        <strong>{{ $application->name }}</strong>

                                        <small>
                                            {{ $application->email ?: 'No email provided' }}
                                        </small>
                                    </div>

                                </div>
                            </td>

                            <td>
                                {{ $application->username }}
                            </td>

                            <td>
                                {{ $application->position }}
                            </td>

                            <td>
                                {{ $application->barangay->name ?? 'N/A' }}
                            </td>

                            <td>
                                {{ $application->contact_number }}
                            </td>

                            <td>

                                <span class="av-status av-status-{{ $status }}">

                                    <span class="av-status-dot"
                                          aria-hidden="true"></span>

                                    {{ ucfirst($status) }}

                                </span>

                            </td>

                            <td>

                                <a class="av-review-link"
                                   href="{{ route('superadmin.admin-verification', ['application' => $application->id]) }}">

                                    Review
                                    <span aria-hidden="true">→</span>

                                </a>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="av-no-data">
                                No Barangay Admin applications have been submitted yet.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

            <div id="avEmpty" class="av-empty" hidden>
                No applications match your search or selected filter.
            </div>

        </div>

        <div class="av-table-footer">

            <span id="avResultCount" aria-live="polite">
                Showing {{ $totalApplications }} applications
            </span>

        </div>

    </section>

    {{-- APPLICATION DETAILS --}}
    @if($activeApp)

        <section class="av-card av-review-card"
                 aria-labelledby="avReviewHeading">

            <div class="av-card-header">

                <div>
                    <span class="av-eyebrow">APPLICATION DETAILS</span>

                    <h2 id="avReviewHeading">
                        Review: {{ $activeApp->name }}
                    </h2>

                    <p>
                        Submitted on
                        {{ $activeApp->created_at->format('F d, Y h:i A') }}
                    </p>
                </div>

                <span class="av-status av-status-{{ $activeApp->status }}">
                    <span class="av-status-dot" aria-hidden="true"></span>
                    {{ ucfirst($activeApp->status) }}
                </span>

            </div>

            <div class="av-detail-layout">

                {{-- PERSONAL INFORMATION --}}
                <div class="av-detail-column">

                    <section class="av-detail-section">

                        <h3>Applicant Information</h3>

                        <div class="av-info-grid">

                            <div class="av-info-item">
                                <span>Full Name</span>
                                <strong>{{ $activeApp->name }}</strong>
                            </div>

                            <div class="av-info-item">
                                <span>Email Address</span>
                                <strong>
                                    {{ $activeApp->email ?: 'Not provided' }}
                                </strong>
                            </div>

                            <div class="av-info-item">
                                <span>Username</span>
                                <strong>{{ $activeApp->username }}</strong>
                            </div>

                            <div class="av-info-item">
                                <span>Contact Number</span>
                                <strong>{{ $activeApp->contact_number }}</strong>
                            </div>

                            <div class="av-info-item">
                                <span>Official Position</span>
                                <strong>{{ $activeApp->position }}</strong>
                            </div>

                        </div>

                    </section>

                    {{-- BARANGAY ASSIGNMENT --}}
                    <section class="av-detail-section">

                        <h3>Barangay Assignment</h3>

                        <div class="av-barangay-box">

                            <span class="av-barangay-label">
                                REGISTERED BARANGAY
                            </span>

                            <strong>
                                {{ $activeApp->barangay->name ?? 'N/A' }}
                            </strong>

                            <p>
                                Barangay Code:
                                {{ $activeApp->barangay->code ?? 'N/A' }}
                            </p>

                            <span class="av-confirm">
                                ✓ Registered barangay record found
                            </span>

                        </div>

                    </section>

                    {{-- REJECTION HISTORY --}}
                    @if($activeApp->status === 'rejected')

                        <section class="av-rejection-history">

                            <h3>Recorded Rejection Reason</h3>

                            <p>
                                {{ $activeApp->rejection_reason ?: 'No reason recorded.' }}
                            </p>

                        </section>

                    @endif

                </div>

                {{-- DOCUMENTS --}}
                <div class="av-detail-column">

                    <section class="av-detail-section">

                        <h3>Supporting Verification Documents</h3>

                        <p class="av-section-description">
                            Review the documents provided by the applicant
                            before making an approval decision.
                        </p>

                        <div class="av-documents">

                            @foreach($documents as $document)

                                <article class="av-document">

                                    <span class="av-document-icon"
                                          aria-hidden="true">
                                        PDF
                                    </span>

                                    <div class="av-document-info">

                                        <strong>{{ $document['name'] }}</strong>

                                        @if($document['path'])
                                            <small>Uploaded document available for review</small>
                                        @else
                                            <small class="av-missing">
                                                Document path not recorded
                                            </small>
                                        @endif

                                    </div>

                                    @if($document['path'])

                                        <a
                                            href="{{ route('superadmin.admin-verification.document', [
                                                'id' => $activeApp->id,
                                                'type' => $document['type']
                                            ]) }}"
                                            class="av-document-button"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            aria-label="View {{ $document['name'] }} for {{ $activeApp->name }}"
                                        >
                                            View
                                        </a>

                                    @else

                                        <span class="av-document-missing">
                                            Missing
                                        </span>

                                    @endif

                                </article>

                            @endforeach

                        </div>

                    </section>

                    {{-- REVIEW GUIDANCE --}}
                    <div class="av-review-notice">

                        <strong>Verification reminder</strong>

                        <p>
                            Confirm that the applicant's appointment,
                            government identification, and barangay
                            authorization are valid and consistent
                            with the selected barangay.
                        </p>

                    </div>

                </div>

            </div>

            {{-- DECISION ACTIONS --}}
            @if($activeApp->status === 'pending')

                <div class="av-decision-footer">

                    <div>
                        <strong>Application Decision</strong>

                        <p>
                            Approve only after verifying the applicant's
                            official authority and supporting documents.
                        </p>
                    </div>

                    <div class="av-actions">

                        <button
                            type="button"
                            class="av-button av-button-reject"
                            id="openRejectModal"
                            data-reject-url="{{ route('superadmin.admin-verification.reject', $activeApp->id) }}"
                        >
                            Reject Application
                        </button>

                        <form
                            method="POST"
                            action="{{ route('superadmin.admin-verification.approve', $activeApp->id) }}"
                            class="av-approve-form"
                        >

                            @csrf

                            <button type="submit"
                                    class="av-button av-button-approve"
                                    onclick="return confirm('Are you sure you want to approve this Barangay Admin application?');">

                                Approve Application

                            </button>

                        </form>

                    </div>

                </div>

            @else

                <div class="av-decision-complete">

                    This application has already received a decision.
                    No further approval or rejection action is available.

                </div>

            @endif

        </section>

    @else

        <section class="av-card av-no-selection">

            <div class="av-no-selection-icon" aria-hidden="true">✓</div>

            <h2>No applications to review</h2>

            <p>
                Barangay Admin applications will appear here after
                applicants complete their registration.
            </p>

        </section>

    @endif

</div>

{{-- REJECTION MODAL --}}
<div class="av-modal"
     id="rejectModal"
     aria-hidden="true">

    <div class="av-modal-backdrop" data-close-modal></div>

    <section class="av-modal-dialog"
             role="dialog"
             aria-modal="true"
             aria-labelledby="rejectModalTitle"
             aria-describedby="rejectModalDescription"
             tabindex="-1">

        <div class="av-modal-header">

            <div>
                <span class="av-eyebrow">APPLICATION DECISION</span>

                <h2 id="rejectModalTitle">
                    Reject Application
                </h2>
            </div>

            <button type="button"
                    class="av-modal-close"
                    data-close-modal
                    aria-label="Close rejection dialog">
                ×
            </button>

        </div>

        <form id="rejectForm" method="POST">

            @csrf

            <div class="av-modal-body">

                <div class="av-modal-warning">

                    <strong>Before you reject this application</strong>

                    <p id="rejectModalDescription">
                        Provide a clear reason explaining why the
                        application does not meet the verification
                        requirements. The reason will be recorded.
                    </p>

                </div>

                <label for="rejection_reason">
                    Reason for Rejection <span aria-hidden="true">*</span>
                </label>

                <textarea
                    id="rejection_reason"
                    name="rejection_reason"
                    rows="5"
                    minlength="10"
                    maxlength="1000"
                    required
                    placeholder="Explain the reason for rejecting this application..."
                >{{ old('rejection_reason') }}</textarea>

                <div class="av-character-count">
                    Maximum 1000 characters.
                </div>

                @error('rejection_reason')
                    <span class="av-field-error">{{ $message }}</span>
                @enderror

            </div>

            <div class="av-modal-footer">

                <button type="button"
                        class="av-button av-button-cancel"
                        data-close-modal>
                    Cancel
                </button>

                <button type="submit"
                        class="av-button av-button-reject">
                    Confirm Rejection
                </button>

            </div>

        </form>

    </section>

</div>

@endsection

@push('scripts')
<script src="{{ asset('js/admin-verification-approval.js') }}"></script>
@endpush
