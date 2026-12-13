@extends('user.layout')

@section('title', 'Register Household')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/user/household.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/user/household.js') }}" defer></script>
@endpush

@section('content')
<a href="#main-content" class="skip-link">Skip to main content</a>
<main id="main-content" class="hh-container">
    <header class="hh-header">
        <div>
            <h1 class="hh-title">Register Household — {{ $barangay->name }}</h1>
            <p class="hh-subtitle">New registrations are submitted as <strong>Pending</strong> for Barangay Admin review.</p>
        </div>
        <a href="{{ route('user.household.index') }}" class="hh-btn hh-btn-secondary">Back</a>
    </header>

    @include('user.household._form', [
        'formAction' => route('user.household.store'),
        'cancelUrl' => route('user.household.index'),
        'submitLabel' => 'Submit Registration (Pending)',
    ])
</main>
@endsection