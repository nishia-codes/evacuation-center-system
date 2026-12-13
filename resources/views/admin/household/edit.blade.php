@extends('admin.layout')

@section('title', 'Edit Household')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin/household.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/user/household.js') }}" defer></script>
@endpush

@section('content')
<a href="#main-content" class="skip-link">Skip to main content</a>
<main id="main-content" class="hh-container">
    <header class="hh-header">
        <div>
            <h1 class="hh-title">Edit Household — {{ $household->household_code }}</h1>
            <p class="hh-subtitle">Barangay {{ $barangay->name }}</p>
        </div>
        <a href="{{ route('admin.household.index') }}" class="hh-btn hh-btn-secondary">Back</a>
    </header>

    @include('user.household._form', [
        'formAction' => route('admin.household.update', $household->id),
        'cancelUrl' => route('admin.household.index'),
        'submitLabel' => 'Update Household Record',
    ])
</main>
@endsection