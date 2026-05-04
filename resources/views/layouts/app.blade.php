<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'LaraPOS'))</title>
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Inter:400,500,600,700" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8f9ff; }
        .sidebar { min-height: 100vh; background: #fff; border-right: 1px solid #d3e4fe; }
        .sidebar .nav-link { color: #0b1c30; border-radius: 0.25rem; margin: 0.125rem 0.5rem; }
        .sidebar .nav-link.active { background: #0058be; color: #fff; }
        .sidebar .nav-link:hover:not(.active) { background: #e5eeff; }
        .sidebar .nav-link i { width: 20px; text-align: center; }
        .navbar-brand { font-weight: 700; color: #0058be !important; }
        .badge-low-stock { background: #924700; color: #fff; }
        .badge-out-stock { background: #ba1a1a; color: #fff; }
        .table-data { font-size: 13px; }
        .display-price { font-size: 36px; font-weight: 700; letter-spacing: -0.02em; }
    </style>
</head>
<body>
    <div id="app" class="d-flex">
        @auth
        <nav class="sidebar col-md-3 col-lg-2 d-md-block collapse bg-white" id="sidebarMenu">
            <div class="position-sticky pt-3">
                <div class="px-3 mb-3">
                    <span class="navbar-brand">{{ config('app.name') }}</span>
                </div>
                <ul class="nav flex-column">
                    @if(auth()->user()->isAdmin())
                        <li class="nav-item">
                            <a class="nav-link @if(request()->routeIs('dashboard')) active @endif" href="{{ route('dashboard') }}">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link @if(request()->routeIs('admin.products.*')) active @endif" href="{{ route('admin.products.index') }}">
                                <i class="fas fa-box"></i> Produk
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link @if(request()->routeIs('admin.categories.*')) active @endif" href="{{ route('admin.categories.index') }}">
                                <i class="fas fa-tags"></i> Kategori
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link @if(request()->routeIs('transactions.*')) active @endif" href="{{ route('transactions.index') }}">
                                <i class="fas fa-receipt"></i> Transaksi
                            </a>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link @if(request()->routeIs('pos.*')) active @endif" href="{{ route('pos.index') }}">
                                <i class="fas fa-cash-register"></i> POS
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link @if(request()->routeIs('transactions.*')) active @endif" href="{{ route('transactions.index') }}">
                                <i class="fas fa-history"></i> Riwayat
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        </nav>
        @endauth

        <div class="flex-grow-1">
            <nav class="navbar navbar-expand navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="navbar-toggler d-md-none" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="ms-auto d-flex align-items-center gap-2">
                        @auth
                            <span class="text-muted small">{{ auth()->user()->name }}</span>
                            <span class="badge bg-secondary">{{ auth()->user()->role }}</span>
                            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger">Logout</button>
                            </form>
                        @endauth
                    </div>
                </div>
            </nav>

            <main class="py-4 px-4">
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
