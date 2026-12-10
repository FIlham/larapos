<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'LaraPOS'))</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/larapos.css') }}">
</head>
<body class="lp-body">
    @auth
        <div class="lp-staff">
            <nav class="lp-sidebar" id="sidebarMenu">
                <a class="lp-brand" href="{{ route('home') }}">
                    <span class="lp-brand-mark"><i class="fa-solid fa-utensils"></i></span>
                    <span>{{ config('app.name') }}</span>
                </a>

                <div class="lp-nav-label">Menu</div>
                @if(auth()->user()->isAdmin())
                    <a class="lp-nav-link @if(request()->routeIs('dashboard') || request()->routeIs('home')) active @endif" href="{{ route('dashboard') }}">
                        <i class="fa-solid fa-gauge-high"></i> Dashboard
                    </a>
                    <a class="lp-nav-link @if(request()->routeIs('admin.products.*')) active @endif" href="{{ route('admin.products.index') }}">
                        <i class="fa-solid fa-box"></i> Produk
                    </a>
                    <a class="lp-nav-link @if(request()->routeIs('admin.categories.*')) active @endif" href="{{ route('admin.categories.index') }}">
                        <i class="fa-solid fa-tags"></i> Kategori
                    </a>
                @else
                    <a class="lp-nav-link @if(request()->routeIs('pos.*')) active @endif" href="{{ route('pos.index') }}">
                        <i class="fa-solid fa-cash-register"></i> POS
                    </a>
                @endif
                <a class="lp-nav-link @if(request()->routeIs('transactions.*')) active @endif" href="{{ route('transactions.index') }}">
                    <i class="fa-solid fa-receipt"></i> Transaksi
                </a>

                <div class="mt-auto">
                    <div class="lp-nav-label">Akun</div>
                    <div class="d-flex align-items-center gap-2 px-2 py-2">
                        <span class="lp-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                        <div style="min-width: 0;">
                            <div class="fw-semibold text-truncate" style="font-size: .82rem;">{{ auth()->user()->name }}</div>
                            <div class="lp-small lp-muted text-capitalize">{{ auth()->user()->role }}</div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="lp-nav-link w-100 border-0 bg-transparent text-start">
                            <i class="fa-solid fa-right-from-bracket"></i> Logout
                        </button>
                    </form>
                </div>
            </nav>

            <div class="lp-main">
                <header class="lp-staff-topbar">
                    <button class="lp-icon-btn d-lg-none" type="button" onclick="document.getElementById('sidebarMenu').classList.toggle('show')" aria-label="Menu">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <span class="lp-muted lp-small d-none d-sm-inline">Selamat datang kembali, {{ auth()->user()->name }}</span>
                    <div class="ms-auto d-flex align-items-center gap-2">
                        <span class="badge bg-success text-capitalize">{{ auth()->user()->role }}</span>
                        <span class="lp-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                    </div>
                </header>

                <main class="lp-main-inner">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    @yield('content')
                </main>
            </div>
        </div>
    @else
        <div class="d-flex flex-column min-vh-100">
            <header class="lp-topbar">
                <a class="lp-brand" href="{{ url('/') }}">
                    <span class="lp-brand-mark"><i class="fa-solid fa-utensils"></i></span>
                    <span>{{ config('app.name') }}</span>
                </a>
            </header>
            <main class="flex-grow-1 d-flex align-items-center justify-content-center p-3">
                <div class="w-100" style="max-width: 480px;">
                    @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    <div class="lp-card lp-card-pad">
                        @yield('content')
                    </div>
                </div>
            </main>
        </div>
    @endauth

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
