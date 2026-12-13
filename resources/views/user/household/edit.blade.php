@extends('user.layout')

@section('title', 'Edit Household')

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
            <h1 class="hh-title">
                {{ $household->status === 'returned' ? 'Correct & Resubmit Household' : 'Edit Household' }}
            </h1>
            <p class="hh-subtitle">Code: <strong>{{ $household->household_code }}</strong> — Status: <span class="hh-badge hh-badge-{{ $household->status }}">{{ $household->status }}</span></p>
        </div>
        <a href="{{ route('user.household.index') }}" class="hh-btn hh-btn-secondary">Back</a>
    </header>

    @if ($household->status === 'returned' && $household->return_remarks)
        <div class="hh-alert hh-alert-warning" role="alert">
            <strong>Rejection Reason:</strong> {{ $household->return_remarks }}
        </div>
    @endif

    @include('user.household._form', [
        'formAction' => route('user.household.update', $household->id),
        'cancelUrl' => route('user.household.index'),
        'submitLabel' => $household->status === 'returned' ? 'Resubmit Corrected Registration' : 'Save Changes',
    ])
</main>
@endsection