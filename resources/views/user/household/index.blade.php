@extends('user.layout')

@section('title', 'Households')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/user/household.css') }}">
@endpush

@section('content')
<a href="#main-content" class="skip-link">Skip to main content</a>
<main id="main-content" class="hh-container" tabindex="-1">
    <header class="hh-header">
        <div>
            <h1 class="hh-title">Households — {{ $barangay->name }}</h1>
            <p class="hh-subtitle">Submit households for review, resubmit returned entries, and manage the approved Masterlist.</p>
        </div>
        <a href="{{ route('user.household.create') }}" class="hh-btn hh-btn-primary">+ Register Household</a>
    </header>

    @if (session('status'))
        <div class="hh-alert hh-alert-success" role="status" aria-live="polite">{{ session('status') }}</div>
    @endif

    <section class="hh-stats" aria-label="Household statistics">
        <div class="hh-stat-card">
            <span class="hh-stat-label">Approved Masterlist</span>
            <span class="hh-stat-value">{{ $counts['masterlist'] }}</span>
        </div>
        <div class="hh-stat-card">
            <span class="hh-stat-label">Pending Review</span>
            <span class="hh-stat-value">{{ $counts['pending'] }}</span>
        </div>
        <div class="hh-stat-card">
            <span class="hh-stat-label">Returned</span>
            <span class="hh-stat-value">{{ $counts['returned'] }}</span>
        </div>
    </section>

    <form method="GET" action="{{ route('user.household.index') }}" class="hh-card" role="search" aria-label="Filter households">
        <div class="hh-grid-3">
            <div class="hh-field" style="margin-bottom:0;">
                <label class="hh-label" for="search">Search</label>
                <input type="text" id="search" name="search" class="hh-input" value="{{ $search }}" placeholder="Code, family head, contact...">
            </div>
            <div class="hh-field" style="margin-bottom:0;">
                <label class="hh-label" for="purok">Purok</label>
                <select id="purok" name="purok" class="hh-select">
                    <option value="">All Puroks</option>
                    @foreach ($barangay->getConfiguredPuroks() as $purokOption)
                        <option value="{{ $purokOption }}" @selected($purokFilter === $purokOption)>{{ $purokOption }}</option>
                    @endforeach
                </select>
            </div>
            <div class="hh-actions" style="align-items:flex-end;">
                <button type="submit" class="hh-btn hh-btn-primary">Filter</button>
                <a href="{{ route('user.household.index') }}" class="hh-btn hh-btn-secondary">Reset</a>
            </div>
        </div>
    </form>

    <section class="hh-card" aria-labelledby="submissionsHeading">
        <h2 id="submissionsHeading" class="hh-card-title">Pending &amp; Returned Submissions ({{ $submissions->total() }})</h2>
        <div class="hh-table-wrap">
            <table class="hh-table">
                <thead>
                    <tr>
                        <th scope="col">Household #</th>
                        <th scope="col">Family Head</th>
                        <th scope="col">Complete Address</th>
                        <th scope="col">Members</th>
                        <th scope="col">Status</th>
                        <th scope="col">Rejection Reason</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($submissions as $item)
                        <tr>
                            <td><strong>{{ $item->household_code }}</strong></td>
                            <td>{{ $item->household_head_name }}<br><span class="hh-help">{{ $item->contact_number }}</span></td>
                            <td>{{ $item->complete_address }}</td>
                            <td>{{ $item->members->count() }}</td>
                            <td><span class="hh-badge hh-badge-{{ $item->status }}">{{ $item->status }}</span></td>
                            <td>{{ $item->return_remarks ?? '—' }}</td>
                            <td>
                                <div class="hh-actions">
                                    <a href="{{ route('user.household.show', $item->id) }}" class="hh-btn hh-btn-secondary">View</a>
                                    <a href="{{ route('user.household.edit', $item->id) }}" class="hh-btn hh-btn-primary">
                                        {{ $item->status === 'returned' ? 'Correct & Resubmit' : 'Edit' }}
                                    </a>
                                    <form method="POST" action="{{ route('user.household.destroy', $item->id) }}" onsubmit="return confirm('Delete this submission?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="hh-btn hh-btn-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">No pending or returned submissions.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:1rem;">{{ $submissions->links() }}</div>
    </section>

    <section class="hh-card" aria-labelledby="masterlistHeading">
        <h2 id="masterlistHeading" class="hh-card-title">Approved Masterlist ({{ $masterlist->total() }})</h2>
        <div class="hh-table-wrap">
            <table class="hh-table">
                <thead>
                    <tr>
                        <th scope="col">Household #</th>
                        <th scope="col">Family Head</th>
                        <th scope="col">Complete Address</th>
                        <th scope="col">Contact</th>
                        <th scope="col">Members</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($masterlist as $hh)
                        <tr>
                            <td><strong>{{ $hh->household_code }}</strong></td>
                            <td>{{ $hh->household_head_name }}</td>
                            <td>{{ $hh->complete_address }}</td>
                            <td>{{ $hh->contact_number }}</td>
                            <td>{{ $hh->members->count() }}</td>
                            <td>
                                <div class="hh-actions">
                                    <a href="{{ route('user.household.show', $hh->id) }}" class="hh-btn hh-btn-secondary">View</a>
                                    <a href="{{ route('user.household.edit', $hh->id) }}" class="hh-btn hh-btn-primary">Edit</a>
                                    <form method="POST" action="{{ route('user.household.destroy', $hh->id) }}" onsubmit="return confirm('Delete this household from Masterlist?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="hh-btn hh-btn-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No approved households in Masterlist yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:1rem;">{{ $masterlist->links() }}</div>
    </section>
</main>
@endsection