
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Barangay Disaster Evacuation</title>

    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body class="login-page">

    <main class="login-card">

        <header class="login-heading">
            <h1>BARANGAY DISASTER EVACUATION</h1>
            <p>Household Registration &amp; Monitoring</p>
        </header>

        @if ($errors->any())
            <div class="form-alert">
                @foreach ($errors->all() as $error)
                    <span>{{ $error }}</span>
                @endforeach
            </div>
        @endif

        @if (session('success'))
            <div class="form-success">
                {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.redirect') }}">
            @csrf

            <div class="form-group">
                <label for="username">Username</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Enter username"
                    value="{{ old('username') }}"
                    autocomplete="username"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <div class="password-wrap">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        id="togglePassword"
                        aria-label="Show password"
                    >
                        <svg viewBox="0 0 24 24">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                            <path class="eye-slash" d="M3 3l18 18"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="login-button">
                LOGIN
            </button>

        </form>

        <div class="setup-area">
            <p>New Barangay Administrator?</p>

            <a href="{{ route('register.barangay-admin') }}"
               class="setup-link">
                Register Barangay Admin Account
            </a>
        </div>

    </main>

    <script src="{{ asset('js/auth.js') }}"></script>

</body>
</html>
