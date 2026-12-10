@extends('layouts.app')

@section('content')
    <div class="lp-page-head">
        <div>
            <h1 class="lp-section-title">POS - Penjualan</h1>
            <p class="lp-muted mb-0 lp-small">Cari produk, tambahkan ke keranjang, lalu proses pembayaran.</p>
        </div>
        <form method="GET" action="{{ route('pos.index') }}" class="lp-search" style="min-width: 280px;">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" name="search" placeholder="Ketik nama atau barcode..." value="{{ request('search') }}" autofocus>
            @if(request('search'))
                <a href="{{ route('pos.index') }}" class="text-decoration-none" title="Reset"><i class="fa-solid fa-xmark"></i></a>
            @endif
        </form>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            @if(request('search'))
                <p class="lp-muted lp-small mb-2">Hasil pencarian untuk "{{ request('search') }}"</p>
            @endif

            @if($products->isEmpty())
                <div class="lp-card lp-empty">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <div>
                        <strong>Tidak ada produk ditemukan.</strong>
                        <div class="lp-small">Coba nama atau barcode lain.</div>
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
                                <div class="lp-product-cat">{{ $product->category->name ?? 'Tanpa kategori' }} &middot; {{ $product->barcode }}</div>
                                <div class="d-flex align-items-center justify-content-between mt-1">
                                    <span class="lp-price">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</span>
                                    @if($product->isOutOfStock())
                                        <span class="lp-stock out">Habis</span>
                                    @elseif($product->isLowStock())
                                        <span class="lp-stock low">{{ $product->stock }} tersisa</span>
                                    @else
                                        <span class="lp-stock">{{ $product->stock }} tersedia</span>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('pos.cart.add') }}" class="mt-auto pt-2 d-flex gap-2">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <input type="number" name="quantity" class="form-control form-control-sm" value="1" min="1" max="{{ $product->stock }}" style="max-width: 72px;" required>
                                    <button type="submit" class="lp-btn lp-btn-primary flex-grow-1" {{ $product->isOutOfStock() ? 'disabled' : '' }}>
                                        <i class="fa-solid fa-plus"></i> Tambah
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <aside class="lp-card lp-cart">
                <div class="lp-card-pad d-flex align-items-center justify-content-between">
                    <h2 class="lp-card-title">Keranjang</h2>
                    @if(!$cart->isEmpty())
                        <form action="{{ route('pos.cart.clear') }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none" onclick="return confirm('Yakin kosongkan keranjang?')">Kosongkan</button>
                        </form>
                    @endif
                </div>

                <div class="lp-card-pad pt-0">
                    @if($cart->isEmpty())
                        <div class="lp-empty py-4">
                            <i class="fa-solid fa-bag-shopping"></i>
                            <div class="lp-small">Keranjang masih kosong.</div>
                        </div>
                    @else
                        @foreach($cart->getCart() as $item)
                            <div class="lp-cart-item">
                                <div class="lp-cart-thumb"><i class="fa-solid fa-bowl-food"></i></div>
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <p class="lp-cart-name text-truncate">{{ $item['name'] }}</p>
                                    <div class="lp-cart-meta mb-1">Rp {{ number_format($item['selling_price'], 0, ',', '.') }}</div>
                                    <div class="d-flex align-items-center gap-2">
                                        <form method="POST" action="{{ route('pos.cart.update', $item['product_id']) }}">
                                            @csrf
                                            @method('PATCH')
                                            <div class="lp-cart-qty">
                                                <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" max="{{ $item['max_stock'] }}" required aria-label="Jumlah">
                                                <button type="submit" class="lp-qty-btn" title="Update"><i class="fa-solid fa-check"></i></button>
                                            </div>
                                        </form>
                                        <form method="POST" action="{{ route('pos.cart.remove', $item['product_id']) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </div>
                                </div>
                                <div class="fw-bold small text-end">
                                    Rp {{ number_format($item['selling_price'] * $item['quantity'], 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach

                        <div class="lp-summary-row mt-3">
                            <span>Item</span>
                            <span>{{ $totals['total_items'] }} item</span>
                        </div>
                        <div class="lp-summary-row">
                            <span>Subtotal</span>
                            <span>Rp {{ number_format($totals['subtotal'], 0, ',', '.') }}</span>
                        </div>
                        <div class="lp-summary-total">
                            <span>Total</span>
                            <span class="lp-price">Rp {{ number_format($totals['subtotal'], 0, ',', '.') }}</span>
                        </div>

                        <hr class="lp-divider">

                        <form method="POST" action="{{ route('pos.checkout') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="discount">Diskon (Rp)</label>
                                <input type="number" name="discount" id="discount" class="form-control" value="0" min="0" max="{{ $totals['subtotal'] }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Metode Pembayaran</label>
                                <div class="lp-tabs" style="grid-template-columns: repeat(2, 1fr);">
                                    <label class="lp-tab active" id="tab-cash">
                                        <input class="d-none" type="radio" name="payment_method" value="cash" checked onchange="selectPay('cash')">
                                        <i class="fa-solid fa-money-bill-wave me-1"></i> Tunai
                                    </label>
                                    <label class="lp-tab" id="tab-qris">
                                        <input class="d-none" type="radio" name="payment_method" value="qris" onchange="selectPay('qris')">
                                        <i class="fa-solid fa-qrcode me-1"></i> QRIS
                                    </label>
                                </div>
                            </div>
                            <button type="submit" class="lp-btn lp-btn-primary lp-btn-block">
                                <i class="fa-solid fa-cash-register"></i> Proses Pembayaran
                            </button>
                        </form>
                    @endif
                </div>
            </aside>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function selectPay(method) {
            document.getElementById('tab-cash').classList.toggle('active', method === 'cash');
            document.getElementById('tab-qris').classList.toggle('active', method === 'qris');
        }
    </script>
@endpush
