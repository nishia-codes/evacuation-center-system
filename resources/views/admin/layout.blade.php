
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#0d3b66">
    <meta name="description" content="Barangay Disaster Risk Management System">

    <title>@yield('title', 'Admin Dashboard') | Barangay DRMS</title>

    {{-- Shared CSS --}}
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">

    {{-- Font Awesome --}}
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    {{-- Module-specific CSS --}}
    @stack('styles')
</head>

<body>

    {{-- Keyboard accessibility --}}
    <a class="skip-link" href="#main-content">
        Skip to main content
    </a>

    <div class="app">

        {{-- SIDEBAR --}}
        <aside class="sidebar" aria-label="Admin sidebar">

            <div class="brand">

                <div class="brand-icon" aria-hidden="true">
                    <i class="fa-solid fa-house-medical"></i>
                </div>

                <div class="brand-text">
                    <strong>
                        BARANGAY DISASTER<br>
                        EVACUATION SYSTEM
                    </strong>

                    <small>Barangay DRMS</small>
                </div>

            </div>

            <span class="menu-label">MAIN MENU</span>

            <nav class="sidebar-nav" aria-label="Admin navigation">

                <a
                    href="{{ route('admin.dashboard') }}"
                    class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                    @if(request()->routeIs('admin.dashboard'))
                        aria-current="page"
                    @endif
                >
                    <i class="fa-solid fa-grip" aria-hidden="true"></i>
                    <span>Dashboard</span>
                </a>

                <a
                    href="{{ route('admin.user-management') }}"
                    class="{{ request()->is('admin/user-management*') ? 'active' : '' }}"
                    @if(request()->is('admin/user-management*'))
                        aria-current="page"
                    @endif
                >
                    <i class="fa-solid fa-users" aria-hidden="true"></i>
                    <span>User Account Management</span>
                </a>

                <a
                    href="{{ route('admin.disaster-management') }}"
                    class="{{ request()->is('admin/disaster-management*') ? 'active' : '' }}"
                    @if(request()->is('admin/disaster-management*'))
                        aria-current="page"
                    @endif
                >
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>Disaster / Event Management</span>
                </a>

                <a
                    href="{{ route('admin.evacuation-centers.index') }}"
                    class="{{ request()->is('admin/evacuation-centers*') ? 'active' : '' }}"
                    @if(request()->is('admin/evacuation-centers*'))
                        aria-current="page"
                    @endif
                >
                    <i class="fa-solid fa-house-flag" aria-hidden="true"></i>
                    <span>Evacuation Center Management</span>
                </a>

                <a
                    href="{{ route('admin.evacuation-records.index') }}"
                    class="{{ request()->is('admin/evacuation-records*') ? 'active' : '' }}"
                    @if(request()->is('admin/evacuation-records*'))
                        aria-current="page"
                    @endif
                >
                    <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i>
                    <span>Evacuation Records Management</span>
                </a>

                <a
                    href="{{ route('admin.household.index') }}"
                    class="{{ request()->is('admin/household-records*') ? 'active' : '' }}"
                    @if(request()->is('admin/household-records*'))
                        aria-current="page"
                    @endif
                >
                    <i class="fa-solid fa-house-user" aria-hidden="true"></i>
                    <span>Household Records</span>
                </a>

                <a
                    href="{{ route('admin.reports') }}"
                    class="{{ request()->is('admin/reports*') ? 'active' : '' }}"
                    @if(request()->is('admin/reports*'))
                        aria-current="page"
                    @endif
                >
                    <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
                    <span>Reports</span>
                </a>

            </nav>

            {{-- SIDEBAR BOTTOM --}}
            <div class="sidebar-bottom">

                <a
                    href="{{ route('admin.settings') }}"
                    class="{{ request()->is('admin/settings*') ? 'active' : '' }}"
                    @if(request()->is('admin/settings*'))
                        aria-current="page"
                    @endif
                >
                    <i class="fa-solid fa-gear" aria-hidden="true"></i>
                    <span>Settings</span>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button type="submit">
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                        <span>Logout</span>
                    </button>
                </form>

            </div>

        </aside>

        {{-- MAIN APPLICATION --}}
        <main class="main" id="main-content" tabindex="-1">

            {{-- TOPBAR --}}
            <header class="topbar">

                <div class="topbar-heading">

                    <h1>
                        @yield('page-heading', 'Dashboard')
                    </h1>

                    <p>
                        @yield(
                            'page-subtitle',
                            'Barangay Disaster Risk Management System'
                        )
                    </p>

                </div>

                @php
                    $currentUser = request()->user();

                    $adminName = $currentUser?->name ?? 'Administrator';

                    $adminInitials = collect(explode(' ', trim($adminName)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
                        ->implode('');
                @endphp

                <div class="profile">

                    <div class="avatar" aria-hidden="true">
                        {{ $adminInitials ?: 'AD' }}
                    </div>

                    <div class="profile-info">

                        <strong>{{ $adminName }}</strong>

                        <small>
                            {{ $currentUser?->position ?? 'Barangay Admin' }}
                        </small>

                    </div>

                </div>

            </header>

            {{-- MODULE CONTENT --}}
            <div class="page-content">

                @yield('content')

            </div>

        </main>

    </div>

    {{-- Module-specific JavaScript --}}
    @stack('scripts')

</body>
</html>
