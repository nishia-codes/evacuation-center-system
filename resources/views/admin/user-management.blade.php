@extends('admin.layout')

@section('title', 'User Account Management')
@section('page-heading', 'User Account Management')
@section('page-subtitle', 'Dashboard / User Account Management')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/user-management.css') }}">
@endpush

@section('content')

<div class="user-management-page">

    <div class="intro">
        <h1>User Account Management</h1>
        <p>
            Create and manage BHW user accounts for
            {{ $barangay->name ?? 'your registered barangay' }}.
        </p>
    </div>

    {{-- SUCCESS MESSAGE --}}

    @if(session('success'))
        <div class="alert-success" role="status" aria-live="polite">
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
            {{ session('success') }}
        </div>
    @endif

    {{-- VALIDATION ERRORS --}}

    @if($errors->any())
        <div class="alert-error" role="alert" aria-labelledby="error-title">
            <strong id="error-title">Please correct the following errors:</strong>

            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- STATISTICS --}}

    <div class="stats">

        <div class="stat">
            <i class="fa-solid fa-users" aria-hidden="true"></i>
            <span>
                TOTAL USERS
                <strong>{{ $totalUsers }}</strong>
                <small>Registered BHW users</small>
            </span>
        </div>

        <div class="stat green">
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
            <span>
                ACTIVE ACCOUNTS
                <strong>{{ $activeAccounts }}</strong>
                <small>Accounts are active</small>
            </span>
        </div>

        <div class="stat amber">
            <i class="fa-regular fa-clock" aria-hidden="true"></i>
            <span>
                PENDING ACCOUNTS
                <strong>{{ $pendingAccounts }}</strong>
                <small>Awaiting activation</small>
            </span>
        </div>

        <div class="stat red">
            <i class="fa-solid fa-ban" aria-hidden="true"></i>
            <span>
                DISABLED ACCOUNTS
                <strong>{{ $disabledAccounts }}</strong>
                <small>Access not allowed</small>
            </span>
        </div>

    </div>

    {{-- SEARCH AND FILTER --}}

    <form method="GET"
          action="{{ route('admin.user-management') }}"
          class="tools"
          role="search">

        <label class="search">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>

            <span class="sr-only">Search BHW accounts</span>

            <input
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Search by name, username or email..."
            >
        </label>

        <div>

            <label for="accountFilter" class="sr-only">
                Filter accounts by status
            </label>

            <select
                id="accountFilter"
                name="status"
                onchange="this.form.submit()"
            >
                <option value="">All account statuses</option>
                <option value="active"
                    {{ request('status') === 'active' ? 'selected' : '' }}>
                    Active
                </option>
                <option value="pending"
                    {{ request('status') === 'pending' ? 'selected' : '' }}>
                    Pending
                </option>
                <option value="disabled"
                    {{ request('status') === 'disabled' ? 'selected' : '' }}>
                    Disabled
                </option>
            </select>

            <button type="submit" class="btn">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                Search
            </button>

            <a class="btn"
               href="{{ route('admin.create-bhw') }}">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                Create BHW Account
            </a>

        </div>
    </form>

    {{-- BHW TABLE --}}

    <section class="tablebox" aria-labelledby="bhw-table-title">

        <h2 id="bhw-table-title">
            <i class="fa-solid fa-users" aria-hidden="true"></i>
            BHW User Accounts
        </h2>

        <div class="scroll">

            <table>

                <caption class="sr-only">
                    Registered Barangay Health Worker accounts
                </caption>

                <thead>
                    <tr>
                        <th scope="col">Full Name</th>
                        <th scope="col">Username</th>
                        <th scope="col">Contact Number</th>
                        <th scope="col">Email Address</th>
                        <th scope="col">Status</th>
                        <th scope="col">Date Created</th>
                        <th scope="col">Last Login</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($bhws as $bhw)

                        @php
                            $isDisabled =
                                $bhw->status !== 'active' ||
                                $bhw->account_status !== 'active';

                            $statusLabel = $isDisabled
                                ? 'Disabled'
                                : 'Active';
                        @endphp

                        <tr>

                            <td>{{ $bhw->name }}</td>

                            <td>{{ $bhw->username }}</td>

                            <td>{{ $bhw->contact_number ?: '—' }}</td>

                            <td>{{ $bhw->email ?: '—' }}</td>

                            <td>
                                <span class="pill {{ $isDisabled ? 'disabled' : 'active' }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>

                            <td>
                                {{ $bhw->created_at?->format('M d, Y') ?? '—' }}
                            </td>

                            <td>
                                {{ $bhw->last_login_at?->format('M d, Y h:i A') ?? '—' }}
                            </td>

                            <td>

                                <div class="actions">

                                    <a href="{{ route('admin.bhw.edit', $bhw) }}"
                                       class="action-link">
                                        Edit
                                    </a>

                                    <button
                                        type="button"
                                        class="action-button"
                                        data-open-reset
                                        data-id="{{ $bhw->id }}"
                                        data-name="{{ $bhw->name }}"
                                        data-username="{{ $bhw->username }}"
                                        data-url="{{ route('admin.bhw.reset-password', $bhw) }}"
                                    >
                                        Reset PW
                                    </button>

                                    @if($isDisabled)

                                        <form method="POST"
                                              action="{{ route('admin.bhw.enable', $bhw) }}"
                                              data-confirm="Enable this BHW account?">

                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="action-button enable">
                                                Enable
                                            </button>

                                        </form>

                                    @else

                                        <form method="POST"
                                              action="{{ route('admin.bhw.disable', $bhw) }}"
                                              data-confirm="Disable this BHW account? The user will no longer be able to log in.">

                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="action-button disable">
                                                Disable
                                            </button>

                                        </form>

                                    @endif

                                    <a href="{{ route('admin.bhw.activity', $bhw) }}"
                                       class="action-link">
                                        Activity
                                    </a>

                                    <form method="POST"
                                          action="{{ route('admin.bhw.destroy', $bhw) }}"
                                          data-confirm="Permanently delete {{ $bhw->name }}'s account? This action cannot be undone.">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="action-button delete">
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="empty-state">
                                <i class="fa-solid fa-users" aria-hidden="true"></i>

                                <strong>No BHW accounts found.</strong>

                                <p>
                                    Create your first Barangay Health Worker account.
                                </p>

                                <a href="{{ route('admin.create-bhw') }}"
                                   class="btn">
                                    Create BHW Account
                                </a>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <footer>
            <span>
                Showing {{ $bhws->firstItem() ?? 0 }}
                to {{ $bhws->lastItem() ?? 0 }}
                of {{ $bhws->total() }} BHW accounts
            </span>

            <span>Live database records</span>
        </footer>

        <div class="pagination">
            {{ $bhws->links() }}
        </div>

    </section>

    {{-- RECENT ACCOUNT ACTIVITY --}}

    <section class="recent" aria-labelledby="activity-heading">

        <h3 id="activity-heading">
            Recent Account Activity
        </h3>

        <div class="feed">

            @forelse($activities as $activity)

                <article>

                    <i class="fa-solid fa-clock info"
                       aria-hidden="true"></i>

                    <div>

                        <b>
                            {{ ucwords(str_replace('_', ' ', $activity->action)) }}
                        </b>

                        <p>{{ $activity->description }}</p>

                        <small>
                            {{ $activity->created_at->format('M d, Y · h:i A') }}
                        </small>

                    </div>

                </article>

            @empty

                <p class="empty-activity">
                    No account activity recorded yet.
                </p>

            @endforelse

        </div>

    </section>

</div>


{{-- RESET PASSWORD MODAL --}}

<div class="backdrop"
     id="resetModal"
     aria-hidden="true">

    <section class="modal small"
             role="dialog"
             aria-modal="true"
             aria-labelledby="resetTitle">

        <header>
            <span id="resetTitle">Reset BHW Password</span>

            <button type="button"
                    data-close-reset
                    aria-label="Close password reset dialog">
                &times;
            </button>
        </header>

        <form id="resetForm" method="POST">

            @csrf
            @method('PUT')

            <div class="summary">

                <span>User</span>
                <b id="resetName"></b>

                <span>Username</span>
                <b id="resetUsername"></b>

            </div>

            <label for="resetPassword">
                New Password

                <input
                    id="resetPassword"
                    type="password"
                    name="password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
            </label>

            <label for="resetPasswordConfirmation">
                Confirm New Password

                <input
                    id="resetPasswordConfirmation"
                    type="password"
                    name="password_confirmation"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
            </label>

            <footer>
                <button type="button"
                        class="light"
                        data-close-reset>
                    Cancel
                </button>

                <button type="submit" class="btn">
                    Reset Password
                </button>
            </footer>

        </form>

    </section>

</div>

@endsection


@push('scripts')
<script src="{{ asset('js/user-management.js') }}" defer></script>
@endpush