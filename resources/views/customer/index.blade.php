@extends('layouts.customer')

@section('title', 'Pesan Makanan - ' . config('app.name'))

@section('content')
    <div class="lp-page-head">
        <div>
            <h1 class="lp-section-title">Mau makan apa hari ini?</h1>
            <p class="lp-muted mb-0 lp-small">Pilih menu favoritmu, lalu lanjutkan ke keranjang.</p>
        </div>
        <form action="{{ route('customer.index') }}" method="get" class="lp-search" style="min-width: 260px;">
            @if(request('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" name="search" placeholder="Cari produk..." value="{{ request('search') }}">
        </form>
    </div>

    <div class="lp-cats mb-4">
        <a href="{{ route('customer.index', request('search') ? ['search' => request('search')] : []) }}"
           class="lp-chip {{ !request('category') ? 'active' : '' }}">
            Semua
        </a>
        @foreach($categories as $category)
            <a href="{{ route('customer.index', array_filter(['category' => $category->id, 'search' => request('search')])) }}"
               class="lp-chip {{ request('category') == $category->id ? 'active' : '' }}">
                {{ $category->name }}
            </a>
        @endforeach
    </div>

    <div class="row g-4">
        <div class="col-lg-8 col-xl-9">
            @if($products->isEmpty())
                <div class="lp-card lp-empty">
                    <i class="fa-solid fa-box-open"></i>
                    <div>
                        <strong>Tidak ada produk ditemukan.</strong>
                        <div class="lp-small">Coba kata kunci atau kategori lain.</div>
                    </div>
                </div>
            @else
                <div class="lp-products">
                    @foreach($products as $product)
                        <article class="lp-product">
                            <div class="lp-product-media">
                                @if($product->image_path)
                                    <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}">
                                @else
                                    <i class="fa-solid fa-bowl-food"></i>
                                @endif
                            </div>
                            <div class="lp-product-body">
                                <h2 class="lp-product-name">{{ $product->name }}</h2>
                                <div class="lp-product-cat">{{ $product->category->name ?? 'Tanpa kategori' }}</div>
                                <div class="d-flex align-items-center justify-content-between mt-1">
                                    <span class="lp-price">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</span>
                                    <span class="lp-stock {{ $product->stock <= $product->min_stock ? 'low' : '' }}">
                                        {{ $product->stock }} tersedia
                                    </span>
                                </div>
                                <div class="mt-auto pt-2">
                                    @if($pendingTransaction)
                                        <button class="lp-btn lp-btn-ghost lp-btn-block" disabled>
                                            <i class="fa-solid fa-lock"></i> Selesaikan pesanan dulu
                                        </button>
                                    @else
                                        <form action="{{ route('customer.cart.add') }}" method="post">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="lp-btn lp-btn-primary lp-btn-block">
                                                <i class="fa-solid fa-plus"></i> Tambah
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-4">{{ $products->links() }}</div>
            @endif
        </div>

        <div class="col-lg-4 col-xl-3">
            <aside class="lp-card lp-cart">
                <div class="lp-card-pad d-flex align-items-center justify-content-between">
                    <h2 class="lp-card-title">Pesanan Saya</h2>
                    <a href="{{ route('customer.cart') }}" class="lp-icon-btn" style="width: 36px; height: 36px;">
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
                <div class="lp-card-pad pt-0">
                    <div class="lp-tabs mb-3">
                        <button type="button" class="lp-tab active">Ambil</button>
                        <button type="button" class="lp-tab">Antar</button>
                        <button type="button" class="lp-tab">Bayar</button>
                    </div>

                    @if(empty($cart))
                        <div class="lp-empty py-4">
                            <i class="fa-solid fa-bag-shopping"></i>
                            <div class="lp-small">Keranjang masih kosong.</div>
                        </div>
                    @else
                        @foreach($cart as $item)
                            <div class="lp-cart-item">
                                <div class="lp-cart-thumb"><i class="fa-solid fa-bowl-food"></i></div>
                                <div class="flex-grow-1 min-w-0">
                                    <p class="lp-cart-name text-truncate">{{ $item['name'] }}</p>
                                    <div class="lp-cart-meta">
                                        Rp {{ number_format($item['selling_price'], 0, ',', '.') }} &times; {{ $item['quantity'] }}
                                    </div>
                                </div>
                                <div class="fw-bold small">
                                    Rp {{ number_format($item['selling_price'] * $item['quantity'], 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach
                    @endif

                    <div class="lp-summary-row mt-3">
                        <span>Item</span>
                        <span>{{ $totals['total_items'] }} item</span>
                    </div>
                    <div class="lp-summary-total">
                        <span>Total</span>
                        <span class="lp-price">Rp {{ number_format($totals['subtotal'], 0, ',', '.') }}</span>
                    </div>

                    <a href="{{ route('customer.cart') }}" class="lp-btn lp-btn-primary lp-btn-block mt-3">
                        Lihat Keranjang
                    </a>
                </div>
            </aside>
        </div>
    </div>
@endsection
