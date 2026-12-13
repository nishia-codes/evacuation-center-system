@extends('admin.layout')

@section('title', isset($bhw) ? 'Edit BHW Account' : 'Create BHW Account')
@section('page-heading', 'User Account Management')
@section('page-subtitle', 'Dashboard / User Account Management')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/user-management.css') }}">
@endpush

@section('content')

<div class="user-management-page">

    <div class="intro">

        <h1>
            {{ isset($bhw) ? 'Edit BHW Account' : 'Create BHW Account' }}
        </h1>

        <p>
            {{ isset($bhw)
                ? 'Update the information of this Barangay Health Worker.'
                : 'Create a Barangay Health Worker account assigned to your registered barangay.'
            }}
        </p>

    </div>

    {{-- SUCCESS MESSAGE --}}

    @if(session('success'))
        <div class="alert-success" role="status" aria-live="polite">
            {{ session('success') }}
        </div>
    @endif

    {{-- ERRORS --}}

    @if($errors->any())
        <div class="alert-error" role="alert" aria-labelledby="form-error-title">

            <strong id="form-error-title">
                Please correct the following errors:
            </strong>

            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>

        </div>
    @endif

    <section class="create-card">

        <header>

            <b>Account Information</b>

            <small>
                {{ isset($bhw)
                    ? 'Update the BHW account information below.'
                    : 'Enter the details below to create a new BHW user account.'
                }}
            </small>

        </header>

        <form
            id="createForm"
            method="POST"
            action="{{ isset($bhw)
                ? route('admin.bhw.update', $bhw)
                : route('admin.create-bhw.store')
            }}"
        >

            @csrf

            @if(isset($bhw))
                @method('PUT')
            @endif


            {{-- FULL NAME --}}

            <label for="name">
                Full Name <em aria-hidden="true">*</em>

                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name', $bhw->name ?? '') }}"
                    placeholder="Enter full name"
                    maxlength="255"
                    autocomplete="name"
                    required
                    aria-required="true"
                    aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                    @error('name') aria-describedby="name-error" @enderror
                >

                @error('name')
                    <small class="error-msg" id="name-error">
                        {{ $message }}
                    </small>
                @enderror

            </label>


            {{-- CONTACT NUMBER --}}

            <label for="contact_number">
                Contact Number <em aria-hidden="true">*</em>

                <input
                    id="contact_number"
                    type="tel"
                    name="contact_number"
                    value="{{ old('contact_number', $bhw->contact_number ?? '') }}"
                    placeholder="e.g. 0917-123-4567"
                    maxlength="20"
                    autocomplete="tel"
                    required
                    aria-required="true"
                    aria-invalid="{{ $errors->has('contact_number') ? 'true' : 'false' }}"
                >

                @error('contact_number')
                    <small class="error-msg">
                        {{ $message }}
                    </small>
                @enderror

            </label>


            {{-- USERNAME --}}

            <label for="username">
                Username <em aria-hidden="true">*</em>

                <input
                    id="username"
                    type="text"
                    name="username"
                    value="{{ old('username', $bhw->username ?? '') }}"
                    placeholder="Enter username"
                    maxlength="50"
                    autocomplete="username"
                    required
                    aria-required="true"
                    aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}"
                >

                @error('username')
                    <small class="error-msg">
                        {{ $message }}
                    </small>
                @enderror

                <small class="hint">
                    Letters, numbers, hyphens and underscores are allowed.
                </small>

            </label>


            {{-- EMAIL --}}

            <label for="email">
                Email Address (Optional)

                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email', $bhw->email ?? '') }}"
                    placeholder="Enter email address"
                    maxlength="255"
                    autocomplete="email"
                    aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                >

                @error('email')
                    <small class="error-msg">
                        {{ $message }}
                    </small>
                @enderror

            </label>


            {{-- PASSWORD --}}

            @if(!isset($bhw))

                <label for="pw1">
                    Password <em aria-hidden="true">*</em>

                    <div class="pw">

                        <input
                            id="pw1"
                            type="password"
                            name="password"
                            placeholder="Enter password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                            aria-required="true"
                        >

                        <button
                            type="button"
                            data-toggle="pw1"
                            aria-label="Show password"
                            aria-pressed="false"
                        >
                            <i class="fa-regular fa-eye" aria-hidden="true"></i>
                        </button>

                    </div>

                    @error('password')
                        <small class="error-msg">
                            {{ $message }}
                        </small>
                    @enderror

                    <small class="hint">
                        Password must contain at least 8 characters.
                    </small>

                </label>


                {{-- CONFIRM PASSWORD --}}

                <label for="pw2">
                    Confirm Password <em aria-hidden="true">*</em>

                    <div class="pw">

                        <input
                            id="pw2"
                            type="password"
                            name="password_confirmation"
                            placeholder="Re-enter password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                            aria-required="true"
                        >

                        <button
                            type="button"
                            data-toggle="pw2"
                            aria-label="Show confirm password"
                            aria-pressed="false"
                        >
                            <i class="fa-regular fa-eye" aria-hidden="true"></i>
                        </button>

                    </div>

                </label>

            @else

                <div class="password-note">
                    <i class="fa-solid fa-lock" aria-hidden="true"></i>

                    <div>
                        <strong>Password is protected.</strong>

                        <p>
                            To change this user's password, use the
                            Reset Password action on the User Management page.
                        </p>
                    </div>
                </div>

            @endif


            {{-- ACCOUNT STATUS --}}

            <div class="form-field">

                <span class="field-label">Account Status</span>

                <div class="statusbox">
                    <i aria-hidden="true"></i>

                    {{ isset($bhw)
                        ? (($bhw->status === 'active' && $bhw->account_status === 'active')
                            ? 'Active'
                            : 'Disabled')
                        : 'Active'
                    }}

                </div>

                <small class="hint">
                    {{ isset($bhw)
                        ? 'Account status is managed separately through Enable and Disable actions.'
                        : 'The BHW account will be activated immediately after creation.'
                    }}
                </small>

            </div>


            {{-- BARANGAY ASSIGNMENT --}}

            <div class="barangay-notice">

                <i class="fa-solid fa-shield-halved"
                   aria-hidden="true"></i>

                <div>

                    <strong>Automatic Barangay Assignment</strong>

                    <p>
                        This BHW account will automatically be assigned
                        to your registered barangay. Only the administrator
                        of that barangay can manage this account.
                    </p>

                </div>

            </div>


            {{-- FORM BUTTONS --}}

            <footer>

                <a
                    class="light"
                    href="{{ route('admin.user-management') }}"
                >
                    Cancel
                </a>

                <button type="submit" class="btn">

                    <i class="fa-solid {{ isset($bhw) ? 'fa-floppy-disk' : 'fa-user-plus' }}"
                       aria-hidden="true"></i>

                    {{ isset($bhw) ? 'Save Changes' : 'Create Account' }}

                </button>

            </footer>

        </form>

    </section>

</div>

@endsection


@push('scripts')
<script src="{{ asset('js/user-management.js') }}" defer></script>
@endpush