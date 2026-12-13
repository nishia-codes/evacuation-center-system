<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Super Admin Dashboard')</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Main Super Admin Dashboard CSS -->
    <link rel="stylesheet" href="{{ asset('css/superadmin.css') }}">

    <!-- Page-specific CSS -->
    @stack('styles')
</head>

<body class="superadmin-body">

    <div class="sa-wrapper">

        <aside class="sa-sidebar">

            <div class="sa-brand">
                <div class="sa-brand-icon">
                    <i class="fa-solid fa-house"></i>
                </div>

                <div>
                    <h3>Barangay Disaster Evacuation System</h3>
                    <span>Municipality of Placer</span>
                </div>
            </div>

            <div class="sa-menu-label">MENU</div>

            <nav class="sa-navigation">

                <a href="{{ route('superadmin.dashboard') }}"
                    class="sa-menu-item {{ request()->routeIs('superadmin.dashboard') ? 'active' : '' }}">
                    <i class="fa-solid fa-border-all"></i>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('superadmin.barangay-management') }}"
                    class="sa-menu-item {{ request()->routeIs('superadmin.barangay-management') ? 'active' : '' }}">
                    <i class="fa-solid fa-building"></i>
                    <span>Barangay Management</span>
                </a>

                <a href="{{ route('superadmin.register-barangay') }}"
                    class="sa-menu-item {{ request()->routeIs('superadmin.register-barangay') ? 'active' : '' }}">
                    <i class="fa-solid fa-circle-plus"></i>
                    <span>Register Barangay</span>
                </a>

                <a href="{{ route('superadmin.admin-verification') }}"
                    class="sa-menu-item {{ request()->routeIs('superadmin.admin-verification') ? 'active' : '' }}">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>Admin Verification &amp; Approval</span>
                </a>

                <!-- BARANGAY SECRETARY ACCOUNTS -->
                <a href="{{ route('superadmin.secretary-accounts') }}"
                    class="sa-menu-item {{ request()->routeIs('superadmin.secretary-accounts') ? 'active' : '' }}">
                    <i class="fa-solid fa-users"></i>
                    <span>Barangay Secretary Accounts</span>
                </a>

            </nav>

            <div class="sa-sidebar-bottom">

                <div class="sa-location">
                    Surigao del Norte - Caraga<br>
                    Municipal administration workspace
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button type="submit">
                        Logout
                    </button>
                </form>

            </div>

        </aside>

        <main class="sa-main">

            <header class="sa-header">

                <div class="sa-header-title">
                    @yield('page-title', 'Dashboard')
                    <small>Super Admin / Municipal administration</small>
                </div>

                <div class="sa-header-right">

                    <div class="sa-date">
                        <i class="fa-regular fa-calendar"></i>
                        {{ now()->format('F d, Y') }}
                    </div>

                    <button class="sa-notification" type="button">
                        <i class="fa-regular fa-bell"></i>
                    </button>

                    <div class="sa-avatar">SA</div>

                    <div class="sa-admin-info">
                        <strong>Municipal Administrator</strong>
                        <small>Super Admin</small>
                    </div>

                    <i class="fa-solid fa-chevron-down sa-chevron"></i>

                </div>

            </header>

            <section class="sa-content">
                @yield('content')
            </section>

            <footer class="sa-footer">
                <span>Barangay Disaster Evacuation System - Municipality of Placer</span>
                <span>Authorized municipal access only</span>
            </footer>

        </main>

    </div>

    <!-- Main Super Admin Dashboard JavaScript -->
    <script src="{{ asset('js/superadmin.js') }}"></script>

    <!-- Page-specific JavaScript -->
    @stack('scripts')

</body>

</html>
