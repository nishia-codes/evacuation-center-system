
@extends('superadmin.layouts.app')

@section('title', 'Register Barangay')

@section('page-title', 'Register Barangay')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/register-barangay.css') }}?v=1">
@endpush

@section('content')

<div class="sa-register-page">

    {{-- PAGE HEADING --}}
    <div class="sa-register-heading">
        <div>
            <h1>Register Barangay</h1>

            <p>
                Create an official barangay record within the municipality's jurisdiction.
            </p>
        </div>
    </div>

    <div class="sa-register-layout">

        {{-- ==========================================
             LEFT SIDE: REGISTRATION FORM
        =========================================== --}}

        <div class="sa-panel sa-register-form-panel">

            <div class="sa-register-panel-heading">

                <div>
                    <h3>Barangay information</h3>

                    <p>
                        Enter the official details as listed in municipal records.
                    </p>
                </div>

                <span class="sa-required-note">
                    * Required fields
                </span>

            </div>

            {{-- SUCCESS MESSAGE --}}
            @if(session('success'))

                <div class="alert-success" role="status" aria-live="polite">

                    <i class="fa-solid fa-circle-check"></i>

                    {{ session('success') }}

                </div>

            @endif

            {{-- VALIDATION ERRORS --}}
            @if($errors->any())

                <div class="alert-error" role="alert">

                    <strong>Please correct the following errors:</strong>

                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>

                </div>

            @endif

            {{-- REGISTRATION FORM --}}
            <form
                id="barangayRegistrationForm"
                method="POST"
                action="{{ route('superadmin.register-barangay.store') }}"
            >

                @csrf

                {{-- BARANGAY INFORMATION GRID --}}
                <div class="sa-form-grid">

                    {{-- BARANGAY CODE --}}
                    <div class="sa-form-group">

                        <label for="code">
                            Barangay Code <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="code"
                            name="code"
                            value="{{ old('code') }}"
                            placeholder="BLGU-1606717006"
                            pattern="BLGU-[0-9]{10}"
                            title="Enter BLGU- followed by the 10-digit PSGC code."
                            maxlength="15"
                            autocomplete="off"
                            aria-describedby="code-help"
                            required
                        >

                        <small id="code-help">
                            Use the official 10-digit Philippine Standard Geographic Code
                            (PSGC), preceded by BLGU-.
                        </small>

                        @error('code')
                            <small class="error-message">{{ $message }}</small>
                        @enderror

                    </div>

                    {{-- BARANGAY NAME --}}
                    <div class="sa-form-group">

                        <label for="name">
                            Barangay Name <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Enter official barangay name"
                            autocomplete="organization"
                            required
                        >

                        @error('name')
                            <small class="error-message">{{ $message }}</small>
                        @enderror

                    </div>

                    {{-- MUNICIPALITY --}}
                    <div class="sa-form-group">

                        <label for="municipality">
                            Municipality <span>*</span>
                        </label>

                        <div class="sa-locked-input">

                            <input
                                type="text"
                                id="municipality"
                                value="Placer"
                                readonly
                                aria-readonly="true"
                            >

                            <i class="fa-solid fa-lock" aria-hidden="true"></i>

                        </div>

                    </div>

                    {{-- PROVINCE --}}
                    <div class="sa-form-group">

                        <label for="province">
                            Province <span>*</span>
                        </label>

                        <div class="sa-locked-input">

                            <input
                                type="text"
                                id="province"
                                value="Surigao del Norte"
                                readonly
                                aria-readonly="true"
                            >

                            <i class="fa-solid fa-lock" aria-hidden="true"></i>

                        </div>

                    </div>

                </div>

                {{-- REGION INFORMATION --}}
                <div class="sa-region-notice">

                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>

                    <span>
                        <strong>Region:</strong> Caraga
                        <span class="sa-region-divider">·</span>
                        Inherited from municipal jurisdiction
                    </span>

                </div>

                {{-- BARANGAY HALL ADDRESS --}}
                <div class="sa-form-group sa-full-field">

                    <label for="address">
                        Barangay Hall Address
                    </label>

                    <textarea
                        id="address"
                        name="address"
                        rows="3"
                        placeholder="Street / purok, barangay, Placer, Surigao del Norte"
                    >{{ old('address') }}</textarea>

                    @error('address')
                        <small class="error-message">{{ $message }}</small>
                    @enderror

                </div>

                {{-- INFORMATION NOTICE --}}
                <div class="sa-information-notice">

                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>

                    <p>
                        Registering a barangay does not automatically create
                        or activate a secretary account. Authority verification
                        and approval are required separately.
                    </p>

                </div>

                {{-- FORM ACTIONS --}}
                <div class="sa-form-actions">

                    <a
                        href="{{ route('superadmin.dashboard') }}"
                        class="sa-btn sa-btn-cancel"
                    >
                        Cancel
                    </a>

                    <button
                        type="submit"
                        class="sa-btn sa-btn-primary"
                    >

                        <i class="fa-solid fa-plus" aria-hidden="true"></i>

                        Register Barangay

                    </button>

                </div>

            </form>

        </div>


        {{-- ==========================================
             RIGHT SIDE: INFORMATION PANELS
        =========================================== --}}

        <aside class="sa-register-sidebar" aria-label="Registration guidance">

            {{-- MUNICIPAL JURISDICTION --}}
            <div class="sa-panel sa-info-panel">

                <div class="sa-info-heading">

                    <div class="sa-info-icon">
                        <i class="fa-solid fa-building" aria-hidden="true"></i>
                    </div>

                    <h3>Municipal jurisdiction</h3>

                </div>

                <div class="sa-jurisdiction-item">

                    <span>Municipality</span>

                    <strong>Placer</strong>

                </div>

                <div class="sa-jurisdiction-item">

                    <span>Province</span>

                    <strong>Surigao del Norte</strong>

                </div>

                <div class="sa-jurisdiction-item">

                    <span>Region</span>

                    <strong>Caraga</strong>

                </div>

            </div>


            {{-- BEFORE YOU REGISTER --}}
            <div class="sa-panel sa-info-panel">

                <div class="sa-info-heading">

                    <div class="sa-info-icon">
                        <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
                    </div>

                    <h3>Before you register</h3>

                </div>

                <div class="sa-checklist-item">

                    <i class="fa-regular fa-circle-check" aria-hidden="true"></i>

                    <span>
                        Confirm that the barangay is within Placer's jurisdiction.
                    </span>

                </div>

                <div class="sa-checklist-item">

                    <i class="fa-regular fa-circle-check" aria-hidden="true"></i>

                    <span>
                        Check for an existing code or barangay name to avoid duplicate records.
                    </span>

                </div>

                <div class="sa-checklist-item">

                    <i class="fa-regular fa-circle-check" aria-hidden="true"></i>

                    <span>
                        Use the official barangay name and PSGC-based barangay code.
                    </span>

                </div>

            </div>


            {{-- NEXT STEP --}}
            <div class="sa-next-step">

                <div class="sa-next-step-icon">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                </div>

                <h3>Next: verify the assigned secretary</h3>

                <p>
                    Review appointment documents and assign the approved secretary
                    to the correct registered barangay.
                </p>

                <a href="{{ route('superadmin.admin-verification') }}"
                   class="sa-next-step-link">

                    Go to Admin Verification

                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>

                </a>

            </div>

        </aside>

    </div>

</div>

@endsection
