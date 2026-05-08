<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'School Service Monitoring System') }}</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        .admin-topbar {
            background: linear-gradient(90deg, #17472d, #1f5f3b);
            box-shadow: 0 .5rem 1.25rem rgba(23, 71, 45, 0.18);
        }

        .admin-topbar .navbar-brand {
            letter-spacing: .01em;
        }

        .admin-account-pill {
            background-color: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.20);
            border-radius: 999px;
            color: #ffffff;
            padding: .35rem .75rem;
        }

        .admin-nav-btn {
            border-radius: 999px;
            padding-left: .95rem;
            padding-right: .95rem;
        }

        .parent-topbar {
            background: linear-gradient(90deg, #14532d, #1f6b43);
            box-shadow: 0 .5rem 1.25rem rgba(20, 83, 45, 0.16);
        }

        .parent-brand-subtitle {
            color: rgba(255, 255, 255, 0.74);
            font-size: .78rem;
            line-height: 1;
        }

        .parent-account-pill {
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }

        .parent-account-pill {
            background-color: rgba(255, 255, 255, 0.12);
            padding: .35rem .75rem;
        }

        .parent-nav-btn {
            border-radius: 999px;
            padding-left: .95rem;
            padding-right: .95rem;
        }
    </style>
</head>
<body class="bg-light">
    @php
        $isAdminTopbar = auth()->check()
            && auth()->user()->role === 'admin'
            && request()->routeIs('admin.*');
        $isParentTopbar = auth()->check()
            && auth()->user()->role === 'parent'
            && request()->routeIs('parent.*');
        $displayUserName = auth()->check()
            ? ucwords(strtolower(auth()->user()->name))
            : null;
    @endphp

    <nav class="navbar navbar-expand-lg navbar-dark {{ $isAdminTopbar ? 'admin-topbar' : '' }} {{ $isParentTopbar ? 'parent-topbar' : '' }}" @if (! $isAdminTopbar && ! $isParentTopbar) style="background-color: #2f4f4f;" @endif>
        <div class="container">
            @if ($isParentTopbar)
                <a class="navbar-brand fw-semibold d-flex flex-column" href="{{ route('parent.dashboard') }}">
                    <span>School Service Monitoring</span>
                    <span class="parent-brand-subtitle">Parent Dashboard</span>
                </a>
            @else
                <a class="navbar-brand fw-semibold" href="{{ route('dashboard') }}">
                    School Service Monitoring
                </a>
            @endif

            <div class="ms-auto d-flex align-items-center gap-2 flex-wrap justify-content-end">
                @auth
                    @if ($isAdminTopbar)
                        <span class="admin-account-pill small d-none d-sm-inline-flex align-items-center gap-2">
                            <span class="fw-semibold">{{ auth()->user()->name }}</span>
                            <span class="opacity-75">
                                {{ auth()->user()->barangay?->barangay_name ?? 'Barangay Admin' }}
                            </span>
                        </span>

                        <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-light admin-nav-btn">
                            Profile
                        </a>

                        <form method="POST" action="{{ route('logout') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-light admin-nav-btn">
                                Logout
                            </button>
                        </form>
                    @elseif ($isParentTopbar)
                        <span class="parent-account-pill small d-inline-flex align-items-center gap-2">
                            <span class="fw-semibold">{{ $displayUserName }}</span>
                            <span class="opacity-75">Parent</span>
                        </span>

                        <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-light parent-nav-btn">
                            Profile
                        </a>

                        <form method="POST" action="{{ route('logout') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-light parent-nav-btn">
                                Logout
                            </button>
                        </form>
                    @else
                        <span class="text-white small">
                            {{ $displayUserName }}
                        </span>

                        <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-light">
                            Profile
                        </a>

                        <form method="POST" action="{{ route('logout') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-light">
                                Logout
                            </button>
                        </form>
                    @endif
                @endauth
            </div>
        </div>
    </nav>

    <main class="py-4">
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    @include('partials.toast-notifications')
    @include('partials.fcm-init')

    @yield('scripts')
</body>
</html>
