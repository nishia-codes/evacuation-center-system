@extends('admin.layout')

@section('title', 'Review Household Application')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin/household.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin/household.js') }}" defer></script>
@endpush

@section('content')
<a href="#main-content" class="skip-link">Skip to main content</a>
<main id="main-content" class="hh-container">
    <header class="hh-header">
        <div>
            <h1 class="hh-title">Review Application: {{ $household->household_code }}</h1>
            <p class="hh-subtitle">Barangay {{ $barangay->name }} — Status: <span class="hh-badge hh-badge-{{ $household->status }}">{{ $household->status }}</span></p>
        </div>
        <a href="{{ route('admin.household.index') }}" class="hh-btn hh-btn-secondary">Back</a>
    </header>

    @if ($errors->any())
        <div class="hh-alert hh-alert-danger" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <section class="hh-card">
        <h2 class="hh-card-title">Household Submission</h2>
        <p><strong>Household Number:</strong> {{ $household->household_code }}</p>
        <p><strong>Family Head:</strong> {{ $household->household_head_name }}</p>
        <p><strong>Purok:</strong> {{ $household->purok }}</p>
        <p><strong>Contact Number:</strong> {{ $household->contact_number }}</p>
        <p><strong>Complete Address:</strong> {{ $household->complete_address }}</p>
        <p><strong>Additional Notes:</strong> {{ $household->notes ?? 'None' }}</p>
        <p><strong>Submitted By:</strong> {{ optional($household->registeredBy)->name ?? 'BHW' }}</p>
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
                        <th scope="col">Birthdate</th>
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
                            <td>{{ optional($m->birthdate)->format('Y-m-d') }}</td>
                            <td>{{ $m->contact_number ?? '—' }}<br><span class="hh-help">Person: {{ $m->emergency_contact_name ?? $household->household_head_name }}</span></td>
                            <td>{{ $m->vulnerability ?? 'None' }}</td>
                            <td>{{ $m->health_concern ?? 'None' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="hh-grid-2">
        <section class="hh-card">
            <h2 class="hh-card-title">Approve &amp; Save to Masterlist</h2>
            <form method="POST" action="{{ route('admin.household.approve', $household->id) }}">
                @csrf
                <div class="hh-field">
                    <label class="hh-label" for="approve_remarks">Remarks (Optional)</label>
                    <textarea id="approve_remarks" name="remarks" rows="3" class="hh-textarea"></textarea>
                </div>
                <button type="submit" class="hh-btn hh-btn-success">Approve &amp; Save to Masterlist</button>
            </form>
        </section>

        <section class="hh-card">
            <h2 class="hh-card-title">Reject &amp; Return to BHW</h2>
            <form id="rejectHouseholdForm" method="POST" action="{{ route('admin.household.return', $household->id) }}">
                @csrf
                <div class="hh-field">
                    <label class="hh-label" for="return_remarks">Rejection Reason <span class="hh-required">*</span></label>
                    <textarea id="return_remarks" name="return_remarks" rows="3" class="hh-textarea" required placeholder="State what the BHW must correct..."></textarea>
                </div>
                <button type="submit" class="hh-btn hh-btn-danger">Reject &amp; Return to BHW</button>
            </form>
        </section>
    </div>
</main>
@endsection