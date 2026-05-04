@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mb-3">POS - Penjualan</h2>

    <div class="row g-3">
        <div class="col-md-8">
            <div class="card border-0" style="border: 1px solid #d3e4fe !important;">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Cari Produk</h6>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('pos.index') }}">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" placeholder="Ketik nama atau barcode produk..." value="{{ request('search') }}" autofocus>
                            <button type="submit" class="btn btn-secondary">Cari</button>
                            @if(request('search'))
                                <a href="{{ route('pos.index') }}" class="btn btn-outline-secondary">Reset</a>
                            @endif
                        </div>
                    </form>
                </div>

                @if(request('search'))
                <div class="card-body border-top">
                    <h6 class="mb-3">Hasil Pencarian untuk: "{{ request('search') }}"</h6>
                    @if($products->count() > 0)
                        <div class="list-group list-group-flush">
                            @foreach($products as $product)
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>{{ $product->name }}</strong><br>
                                        <small class="text-muted">Barcode: {{ $product->barcode }} | Stok: {{ $product->stock }}</small>
                                    </div>
                                    <div>
                                        <span class="h5 mb-0 text-primary">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('pos.cart.add') }}" class="list-group-item d-flex gap-2 align-items-center">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <input type="number" name="quantity" class="form-control form-control-sm" value="1" min="1" max="{{ $product->stock }}" style="width: 80px;" required>
                                    <button type="submit" class="btn btn-sm btn-primary" {{ $product->isOutOfStock() ? 'disabled' : '' }}>
                                        <i class="fas fa-cart-plus"></i> Tambah
                                    </button>
                                    @if($product->isOutOfStock())
                                        <span class="badge badge-out-stock">Habis</span>
                                    @elseif($product->isLowStock())
                                        <span class="badge badge-low-stock">Stok Rendah</span>
                                    @endif
                                </form>
                            @endforeach
                        </div>
                    @else
                        <div class="text-muted text-center py-3">Tidak ada produk ditemukan.</div>
                    @endif
                </div>
                @endif
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 sticky-top" style="border: 1px solid #d3e4fe !important;">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Keranjang Belanja</h6>
                    @if(!$cart->isEmpty())
                        <form action="{{ route('pos.cart.clear') }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin kosongkan keranjang?')">Kosongkan</button>
                        </form>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if($cart->isEmpty())
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-shopping-cart fa-2x mb-2"></i><br>
                            Keranjang kosong
                        </div>
                    @else
                        <table class="table table-sm table-data mb-0">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Qty</th>
                                    <th>Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($cart->getCart() as $key => $item)
                                    <tr>
                                        <td>
                                            <strong>{{ $item['name'] }}</strong><br>
                                            <small class="text-muted">Rp {{ number_format($item['selling_price'], 0, ',', '.') }}</small>
                                        </td>
                                        <td>
                                            <form method="POST" action="{{ route('pos.cart.update', $item['product_id']) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" max="{{ $item['max_stock'] }}" class="form-control form-control-sm" style="width: 60px;" required>
                                                <button type="submit" class="btn btn-sm btn-link">Upd</button>
                                            </form>
                                        </td>
                                        <td>Rp {{ number_format($item['selling_price'] * $item['quantity'], 0, ',', '.') }}</td>
                                        <td>
                                            <form method="POST" action="{{ route('pos.cart.remove', $item['product_id']) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-link text-danger">Hps</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>

                @if(!$cart->isEmpty())
                <div class="card-footer bg-white border-top">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <span class="fw-bold">Rp {{ number_format($totals['subtotal'], 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Item:</span>
                        <span>{{ $totals['total_items'] }} item</span>
                    </div>

                    <hr>

                    <form method="POST" action="{{ route('pos.checkout') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" style="font-size:12px; font-weight:600; letter-spacing:0.05em;">DISKON (RP)</label>
                            <input type="number" name="discount" class="form-control" value="0" min="0" max="{{ $totals['subtotal'] }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" style="font-size:12px; font-weight:600; letter-spacing:0.05em;">METODE PEMBAYARAN</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="cash" value="cash" checked>
                                <label class="form-check-label" for="cash">Tunai (Cash)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="qris" value="qris">
                                <label class="form-check-label" for="qris">QRIS</label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-cash-register"></i> Proses Pembayaran
                        </button>
                    </form>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
