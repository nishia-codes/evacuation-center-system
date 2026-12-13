<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title') | Barangay Disaster Evacuation</title>

    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>

<body class="dashboard-page">

    <aside class="sidebar">

        <div class="brand-mark">BDE</div>

        <h2>
            Barangay Disaster<br>
            Evacuation
        </h2>

        <p class="sidebar-subtitle">
            Household Registration & Monitoring
        </p>

        <nav>
            <a href="#" class="nav-link active">
                Dashboard
            </a>
        </nav>

        <a href="{{ route('login') }}" class="logout-link">
            ← Back to Login
        </a>

    </aside>

    <main class="dashboard-main">

        <header class="dashboard-topbar">

            <span>Barangay Disaster Evacuation</span>

            <span class="role-chip">
                @yield('role_label')
            </span>

        </header>

        <section class="dashboard-intro">

            <p class="eyebrow">OVERVIEW</p>

            <h1>@yield('dashboard_heading')</h1>

            <p>@yield('dashboard_description')</p>

        </section>

        @yield('dashboard_content')

        <footer class="dashboard-footer">
            Barangay Disaster Evacuation System
        </footer>

    </main>

</body>
</html>