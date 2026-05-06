<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }} - Pemesanan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8f9ff; }
        .product-card { transition: transform 0.2s; }
        .product-card:hover { transform: translateY(-3px); }
        .category-badge { cursor: pointer; }
        .category-badge.active { background: #0058be; color: #fff; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="{{ route('customer.index') }}">
                <i class="fas fa-store"></i> {{ config('app.name') }}
            </a>
            <div class="d-flex align-items-center gap-3">
                @if($pendingTransaction)
                    <a href="{{ route('customer.order', $pendingTransaction->id) }}" class="btn btn-warning btn-sm">
                        <i class="fas fa-exclamation-circle"></i> Pesanan Pending
                    </a>
                @endif
                <a href="{{ route('customer.cart') }}" class="btn btn-primary position-relative">
                    <i class="fas fa-shopping-cart"></i> Keranjang
                    @php
                        $cartCount = session('cart', []);
                        $count = count($cartCount);
                    @endphp
                    @if($count > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            {{ $count }}
                        </span>
                    @endif
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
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

        <form action="{{ route('customer.index') }}" method="get" class="mb-4">
            <div class="row g-2">
                <div class="col-md-6">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" placeholder="Cari produk..." value="{{ request('search') }}">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="category" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ request('category') == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>

        <div class="mb-3">
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('customer.index') }}"
                   class="btn btn-sm category-badge {{ !request('category') ? 'active' : 'btn-outline-primary' }}">
                    Semua
                </a>
                @foreach($categories as $category)
                    <a href="{{ route('customer.index', ['category' => $category->id]) }}"
                       class="btn btn-sm category-badge {{ request('category') == $category->id ? 'active' : 'btn-outline-primary' }}">
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
        </div>

        @if($products->isEmpty())
            <div class="text-center py-5">
                <i class="fas fa-box-open fa-3x text-muted"></i>
                <p class="mt-3 text-muted">Tidak ada produk ditemukan.</p>
            </div>
        @else
            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-4">
                @foreach($products as $product)
                    <div class="col">
                        <div class="card product-card h-100 shadow-sm">
                            @if($product->image_path)
                                <img src="{{ asset('storage/' . $product->image_path) }}" class="card-img-top" alt="{{ $product->name }}" style="height: 150px; object-fit: cover;">
                            @else
                                <div class="bg-light d-flex align-items-center justify-content-center" style="height: 150px;">
                                    <i class="fas fa-image text-muted fa-2x"></i>
                                </div>
                            @endif
                            <div class="card-body">
                                <h6 class="card-title mb-1">{{ $product->name }}</h6>
                                <p class="text-muted small mb-2">{{ $product->category->name ?? '-' }}</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-primary">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</span>
                                    <span class="badge {{ $product->stock <= $product->min_stock ? 'bg-warning' : 'bg-success' }}">
                                        {{ $product->stock }} tersedia
                                    </span>
                                </div>
                            </div>
                            <div class="card-footer bg-white border-top-0">
                                @if($pendingTransaction)
                                    <button class="btn btn-secondary btn-sm w-100" disabled>
                                        <i class="fas fa-lock"></i> Selesaikan pesanan dulu
                                    </button>
                                @else
                                    <form action="{{ route('customer.cart.add') }}" method="post">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        <div class="input-group input-group-sm">
                                            <input type="number" name="quantity" class="form-control" value="1" min="1" max="{{ $product->stock }}">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-cart-plus"></i>
                                            </button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                {{ $products->links() }}
            </div>
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>