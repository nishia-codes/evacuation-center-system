@extends('user.layout')

@section('title', 'Household Details')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/user/household.css') }}">
@endpush

@section('content')
<a href="#main-content" class="skip-link">Skip to main content</a>
<main id="main-content" class="hh-container">
    <header class="hh-header">
        <div>
            <h1 class="hh-title">Household {{ $household->household_code }}</h1>
            <p class="hh-subtitle">Status: <span class="hh-badge hh-badge-{{ $household->status }}">{{ $household->status }}</span></p>
        </div>
        <div class="hh-actions">
            <a href="{{ route('user.household.edit', $household->id) }}" class="hh-btn hh-btn-primary">Edit</a>
            <a href="{{ route('user.household.index') }}" class="hh-btn hh-btn-secondary">Back</a>
        </div>
    </header>

    <section class="hh-card">
        <h2 class="hh-card-title">Household Profile</h2>
        <p><strong>Family Head:</strong> {{ $household->household_head_name }}</p>
        <p><strong>Purok:</strong> {{ $household->purok }}</p>
        <p><strong>Contact Number:</strong> {{ $household->contact_number }}</p>
        <p><strong>Complete Address:</strong> {{ $household->complete_address }}</p>
        <p><strong>Notes:</strong> {{ $household->notes ?? 'None' }}</p>
        @if ($household->return_remarks)
            <div class="hh-alert hh-alert-warning" role="alert">
                <strong>Rejection Reason:</strong> {{ $household->return_remarks }}
            </div>
        @endif
    </section>

    <section class="hh-card">
        <h2 class="hh-card-title">Family Members ({{ $household->members->count() }})</h2>
        <div class="hh-table-wrap">
            <table class="hh-table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Relationship</th>
                        <th scope="col">Sex</th>
                        <th scope="col">Birthdate / Age</th>
                        <th scope="col">Contact &amp; Contact Person</th>
                        <th scope="col">Vulnerabilities</th>
                        <th scope="col">Health Concern</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($household->members as $m)
                        <tr>
                            <td><strong>{{ $m->name }}</strong></td>
                            <td>{{ $m->relationship }}</td>
                            <td>{{ $m->sex }}</td>
                            <td>{{ optional($m->birthdate)->format('Y-m-d') }} ({{ $m->age }} yrs)</td>
                            <td>{{ $m->contact_number ?? '—' }}<br><span class="hh-help">Person: {{ $m->emergency_contact_name ?? $household->household_head_name }}</span></td>
                            <td>{{ $m->vulnerability ?? 'None' }}</td>
                            <td>{{ $m->health_concern ?? 'None' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</main>
@endsection