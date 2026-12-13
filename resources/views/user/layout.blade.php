
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#0d2f50">

    <title>@yield('title', 'BHW Dashboard') | Barangay DRMS</title>

    {{-- BHW Layout CSS --}}
    <link rel="stylesheet" href="{{ asset('css/user/layout.css') }}">

    {{-- Font Awesome --}}
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    {{-- Page-specific CSS --}}
    @stack('styles')
</head>

<body>

    <a class="skip-link" href="#main-content">
        Skip to main content
    </a>

    <div class="app-container" id="appContainer">

        {{-- SIDEBAR --}}
        <aside class="sidebar" id="userSidebar"
               aria-label="Main navigation">

            {{-- BRAND --}}
            <div class="brand">

                <div class="brand-icon" aria-hidden="true">
                    <i class="fa-solid fa-house-medical"></i>
                </div>

                <div class="brand-text">
                    <strong>
                        BARANGAY DISASTER
                        <br>
                        EVACUATION SYSTEM
                    </strong>

                    <small>Barangay DRMS</small>
                </div>

            </div>

            {{-- NAVIGATION --}}
            <div class="sidebar-menu">

                <p class="menu-label">MAIN MENU</p>

                <nav aria-label="BHW navigation">

                    <a href="{{ route('user.dashboard') }}"
                       class="menu-item {{ request()->routeIs('user.dashboard') ? 'active' : '' }}"
                       @if(request()->routeIs('user.dashboard')) aria-current="page" @endif>

                        <i class="fa-solid fa-grip" aria-hidden="true"></i>
                        <span>Dashboard</span>

                    </a>

                    <a href="{{ route('user.household.index') }}"
                       class="menu-item {{ request()->routeIs('user.household.*') ? 'active' : '' }}"
                       @if(request()->routeIs('user.household.*')) aria-current="page" @endif>

                        <i class="fa-solid fa-house-user" aria-hidden="true"></i>
                        <span>Household Registration</span>

                    </a>

                    <a href="{{ route('user.evacuee.monitoring') }}"
                       class="menu-item {{ request()->routeIs('user.evacuee.monitoring') ? 'active' : '' }}"
                       @if(request()->routeIs('user.evacuee.monitoring')) aria-current="page" @endif>

                        <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i>
                        <span>Evacuation Monitoring</span>

                    </a>

                </nav>

            </div>

            {{-- SIDEBAR FOOTER --}}
            <div class="sidebar-bottom">

                <div class="sidebar-divider"></div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button type="submit" class="logout-btn">

                        <i class="fa-solid fa-right-from-bracket"
                           aria-hidden="true"></i>

                        <span>Logout</span>

                    </button>

                </form>

            </div>

        </aside>

        {{-- MAIN WRAPPER --}}
        <div class="main-wrapper">

            {{-- TOP HEADER --}}
            <header class="top-header">

                <div class="top-header-left">

                    <button type="button"
                            class="sidebar-toggle"
                            id="sidebarToggle"
                            aria-label="Toggle navigation sidebar"
                            aria-controls="userSidebar"
                            aria-expanded="true">

                        <i class="fa-solid fa-bars" aria-hidden="true"></i>

                    </button>

                    <div class="page-heading">

                        <h1>
                            @yield('page-heading', 'Dashboard')
                        </h1>

                        <p>
                            @yield('page-subtitle', 'Barangay Disaster Risk Management System')
                        </p>

                    </div>

                </div>

                @php
                    $currentUser = request()->user();

                    $userName = $currentUser?->name ?? 'BHW User';

                    $userInitials = collect(explode(' ', trim($userName)))
                        ->filter()
                        ->take(2)
                        ->map(fn($part) => strtoupper(substr($part, 0, 1)))
                        ->implode('');
                @endphp

                {{-- USER PROFILE --}}
                <div class="profile">

                    <div class="avatar" aria-hidden="true">
                        {{ $userInitials ?: 'BH' }}
                    </div>

                    <div class="profile-info">

                        <strong>{{ $userName }}</strong>

                        <small>
                            {{ $currentUser?->position ?? 'Barangay Health Worker' }}
                        </small>

                    </div>

                </div>

            </header>

            {{-- PAGE CONTENT --}}
            <main class="main-content"
                  id="main-content"
                  tabindex="-1">

                @yield('content')

            </main>

            {{-- FOOTER --}}
            <footer class="main-footer">

                <p>
                    &copy; {{ date('Y') }} Barangay DRMS.
                    Disaster Risk Management System.
                </p>

            </footer>

        </div>

    </div>

    {{-- LAYOUT JAVASCRIPT --}}
    <script src="{{ asset('js/user/layout.js') }}" defer></script>

    {{-- PAGE JAVASCRIPT --}}
    @stack('scripts')

</body>
</html>
