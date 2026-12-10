<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/larapos.css') }}">
</head>
<body class="lp-body">
    @php($cartCount = count(session('pos_cart', [])))

    <div class="lp-wrap">
        <div class="lp-shell">
            <header class="lp-topbar">
                <a class="lp-brand" href="{{ route('customer.index') }}">
                    <span class="lp-brand-mark"><i class="fa-solid fa-utensils"></i></span>
                    <span>{{ config('app.name') }}</span>
                </a>

                <div class="lp-topbar-spacer"></div>

                @isset($pendingTransaction)
                    @if($pendingTransaction)
                        <a href="{{ route('customer.order', $pendingTransaction->id) }}" class="lp-chip active">
                            <i class="fa-solid fa-circle-exclamation"></i> Pesanan Pending
                        </a>
                    @endif
                @endisset

                <a href="{{ route('customer.cart') }}" class="lp-icon-btn" aria-label="Keranjang">
                    <i class="fa-solid fa-bag-shopping"></i>
                    @if($cartCount > 0)
                        <span class="lp-count">{{ $cartCount }}</span>
                    @endif
                </a>
            </header>

            <div class="p-3 p-lg-4">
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
                @if(session('info'))
                    <div class="alert alert-info alert-dismissible fade show">
                        {{ session('info') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
