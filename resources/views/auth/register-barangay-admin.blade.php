
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Barangay Administrator account application">

    <title>Register Barangay Administrator</title>

    <link rel="stylesheet"
          href="{{ asset('css/register-barangay-admin.css') }}">
</head>

<body>

<div class="auth-page">

    <main class="auth-card">

        <aside class="auth-sidebar">

            <div class="brand-badge">
                <div class="brand-mark" aria-hidden="true">BD</div>

                <h1 class="brand-title">
                    BARANGAY DISASTER EVACUATION
                </h1>

                <p class="brand-subtitle">
                    HOUSEHOLD REGISTRATION &amp; MONITORING
                </p>
            </div>

            <div class="info-card">

                <div class="info-card-header">
                    <span class="shield-icon" aria-hidden="true">✓</span>
                    <h2>Verified Administrator Access</h2>
                </div>

                <p>
                    All Barangay Administrator applications undergo
                    official credential verification by the Municipal
                    Super Administrator.
                </p>

            </div>

            <div class="sidebar-footer">

                <h2>ADMINISTRATOR REGISTRATION</h2>

                <p>
                    Register as the authorized Barangay Secretary
                    or Barangay Treasurer responsible for your
                    assigned barangay.
                </p>

            </div>

        </aside>

        <section class="auth-main">

            <header class="form-header">

                <span class="eyebrow">ACCOUNT APPLICATION</span>

                <h2>Create Barangay Administrator Account</h2>

                <p>
                    Complete the information below and submit
                    your supporting documents for verification.
                </p>

                <p class="required-note">
                    Fields marked with <span aria-hidden="true">*</span>
                    are required.
                </p>

            </header>

            {{-- Validation summary --}}
            @if($errors->any())

                <div class="alert-error"
                     role="alert"
                     aria-labelledby="error-heading">

                    <h3 id="error-heading">
                        Please correct the following errors
                    </h3>

                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>

                </div>

            @endif

            <form
                action="{{ route('register.barangay-admin.store') }}"
                method="POST"
                enctype="multipart/form-data"
                id="adminRegisterForm"
            >

                @csrf

                <fieldset class="form-section">

                    <legend>Personal Information</legend>

                    <div class="form-grid">

                        <div class="form-group">

                            <label for="full_name">
                                Full Name <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="full_name"
                                name="full_name"
                                value="{{ old('full_name') }}"
                                autocomplete="name"
                                maxlength="255"
                                required
                                aria-invalid="{{ $errors->has('full_name') ? 'true' : 'false' }}"
                                @if($errors->has('full_name'))
                                    aria-describedby="full_name_error"
                                @endif
                            >

                            @error('full_name')
                                <span class="error-msg" id="full_name_error">
                                    {{ $message }}
                                </span>
                            @enderror

                        </div>

                        <div class="form-group">

                            <label for="position">
                                Official Position <span>*</span>
                            </label>

                            <select
                                id="position"
                                name="position"
                                required
                                aria-invalid="{{ $errors->has('position') ? 'true' : 'false' }}"
                            >

                                <option value="">Select your position</option>

                                <option value="Barangay Secretary"
                                    {{ old('position') === 'Barangay Secretary' ? 'selected' : '' }}>
                                    Barangay Secretary
                                </option>

                                <option value="Barangay Treasurer"
                                    {{ old('position') === 'Barangay Treasurer' ? 'selected' : '' }}>
                                    Barangay Treasurer
                                </option>

                            </select>

                            @error('position')
                                <span class="error-msg">{{ $message }}</span>
                            @enderror

                        </div>

                    </div>

                    <div class="form-group">

                        <label for="email">
                            Email Address <span>*</span>
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="example@email.com"
                            autocomplete="email"
                            maxlength="255"
                            required
                            aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                            @if($errors->has('email'))
                                aria-describedby="email_error"
                            @endif
                        >

                        @error('email')
                            <span class="error-msg" id="email_error">
                                {{ $message }}
                            </span>
                        @enderror

                        <small>
                            Use an active email address for future
                            account-related communication.
                        </small>

                    </div>

                </fieldset>

                <fieldset class="form-section">

                    <legend>Barangay Assignment &amp; Contact</legend>

                    <div class="form-grid">

                        <div class="form-group">

                            <label for="barangay_id">
                                Registered Barangay <span>*</span>
                            </label>

                            <select
                                id="barangay_id"
                                name="barangay_id"
                                required
                                aria-invalid="{{ $errors->has('barangay_id') ? 'true' : 'false' }}"
                            >

                                <option value="">
                                    Select your barangay
                                </option>

                                @forelse($barangays as $brgy)

                                    <option
                                        value="{{ $brgy->id }}"
                                        {{ old('barangay_id') == $brgy->id ? 'selected' : '' }}
                                    >
                                        {{ $brgy->name }}
                                    </option>

                                @empty

                                    <option value="" disabled>
                                        No registered barangays available
                                    </option>

                                @endforelse

                            </select>

                            @error('barangay_id')
                                <span class="error-msg">{{ $message }}</span>
                            @enderror

                        </div>

                        <div class="form-group">

                            <label for="contact_number">
                                Contact Number <span>*</span>
                            </label>

                            <input
                                type="tel"
                                id="contact_number"
                                name="contact_number"
                                value="{{ old('contact_number') }}"
                                placeholder="09XX XXX XXXX"
                                autocomplete="tel"
                                maxlength="20"
                                required
                            >

                            @error('contact_number')
                                <span class="error-msg">{{ $message }}</span>
                            @enderror

                        </div>

                    </div>

                </fieldset>

                <fieldset class="form-section">

                    <legend>Account Credentials</legend>

                    <div class="form-group">

                        <label for="username">
                            Username <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="{{ old('username') }}"
                            autocomplete="username"
                            maxlength="50"
                            required
                        >

                        @error('username')
                            <span class="error-msg">{{ $message }}</span>
                        @enderror

                    </div>

                    <div class="form-grid">

                        <div class="form-group">

                            <label for="password">
                                Password <span>*</span>
                            </label>

                            <div class="password-wrapper">

                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    autocomplete="new-password"
                                    minlength="8"
                                    required
                                >

                                <button
                                    type="button"
                                    class="toggle-password"
                                    data-target="password"
                                    aria-label="Show password"
                                    aria-pressed="false"
                                >
                                    Show
                                </button>

                            </div>

                            @error('password')
                                <span class="error-msg">{{ $message }}</span>
                            @enderror

                            <small>Minimum of 8 characters.</small>

                        </div>

                        <div class="form-group">

                            <label for="password_confirmation">
                                Confirm Password <span>*</span>
                            </label>

                            <div class="password-wrapper">

                                <input
                                    type="password"
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    autocomplete="new-password"
                                    required
                                >

                                <button
                                    type="button"
                                    class="toggle-password"
                                    data-target="password_confirmation"
                                    aria-label="Show confirmation password"
                                    aria-pressed="false"
                                >
                                    Show
                                </button>

                            </div>

                        </div>

                    </div>

                </fieldset>

                <fieldset class="form-section">

                    <legend>Supporting Verification Documents</legend>

                    <p class="section-description">
                        Upload the official documents required
                        for Super Admin verification.
                    </p>

                    <div class="upload-list">

                        <div class="upload-row">

                            <div class="doc-info">
                                <span class="doc-number">01</span>

                                <div>
                                    <strong>Appointment Letter *</strong>
                                    <small>PDF, JPG or PNG · Maximum 5 MB</small>
                                </div>
                            </div>

                            <label class="btn-file">
                                <span>Select file</span>

                                <input
                                    type="file"
                                    name="appointment_letter"
                                    accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                    required
                                    data-file-name="appointment-name"
                                >
                            </label>

                            <span id="appointment-name"
                                  class="file-name"
                                  aria-live="polite">
                                No file selected
                            </span>

                            @error('appointment_letter')
                                <span class="error-msg">{{ $message }}</span>
                            @enderror

                        </div>

                        <div class="upload-row">

                            <div class="doc-info">
                                <span class="doc-number">02</span>

                                <div>
                                    <strong>Government-issued ID *</strong>
                                    <small>PDF, JPG or PNG · Maximum 5 MB</small>
                                </div>
                            </div>

                            <label class="btn-file">
                                <span>Select file</span>

                                <input
                                    type="file"
                                    name="government_id"
                                    accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                    required
                                    data-file-name="government-id-name"
                                >
                            </label>

                            <span id="government-id-name"
                                  class="file-name"
                                  aria-live="polite">
                                No file selected
                            </span>

                            @error('government_id')
                                <span class="error-msg">{{ $message }}</span>
                            @enderror

                        </div>

                        <div class="upload-row">

                            <div class="doc-info">
                                <span class="doc-number">03</span>

                                <div>
                                    <strong>Barangay Authorization *</strong>
                                    <small>
                                        Signed authorization from the
                                        Barangay Captain
                                    </small>
                                </div>
                            </div>

                            <label class="btn-file">
                                <span>Select file</span>

                                <input
                                    type="file"
                                    name="barangay_authorization"
                                    accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                    required
                                    data-file-name="authorization-name"
                                >
                            </label>

                            <span id="authorization-name"
                                  class="file-name"
                                  aria-live="polite">
                                No file selected
                            </span>

                            @error('barangay_authorization')
                                <span class="error-msg">{{ $message }}</span>
                            @enderror

                        </div>

                    </div>

                </fieldset>

                <fieldset class="declaration-section">

                    <legend>Declaration &amp; Authorization</legend>

                    <label class="checkbox-container">

                        <input
                            type="checkbox"
                            name="declaration"
                            value="1"
                            {{ old('declaration') ? 'checked' : '' }}
                            required
                        >

                        <span>
                            I certify that I am the authorized Barangay
                            Secretary or Treasurer of the selected barangay
                            and that the information and supporting documents
                            submitted are genuine and accurate.
                        </span>

                    </label>

                    @error('declaration')
                        <span class="error-msg">{{ $message }}</span>
                    @enderror

                </fieldset>

                <button type="submit" class="btn-submit" id="submitButton">
                    Submit Application for Approval
                </button>

                <div class="auth-links">

                    <p>
                        Already have an account?
                        <a href="{{ route('login') }}">Back to Login</a>
                    </p>

                </div>

                <div class="notice-box">

                    <strong>What happens next?</strong>

                    <p>
                        Your application will remain pending until the
                        Super Admin reviews your information and verifies
                        your supporting documents. You cannot log in as
                        Barangay Admin until your application is approved.
                    </p>

                </div>

            </form>

        </section>

    </main>

</div>

<script src="{{ asset('js/register-barangay-admin.js') }}"></script>

</body>
</html>
