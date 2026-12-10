@extends('layouts.app')

@section('content')
    <div class="lp-page-head">
        <div>
            <h1 class="lp-section-title">Dashboard</h1>
            <p class="lp-muted mb-0 lp-small">Ringkasan toko hari ini.</p>
        </div>
        <a href="{{ route('pos.index') }}" class="lp-btn lp-btn-primary">
            <i class="fa-solid fa-cash-register"></i> Buka POS
        </a>
    </div>

    <div class="row g-3">
        <div class="col-sm-6 col-xl-3">
            <div class="lp-stat">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="lp-stat-label">Total Produk</div>
                        <div class="lp-stat-value">{{ \App\Models\Product::count() }}</div>
                    </div>
                    <span class="lp-stat-icon"><i class="fa-solid fa-box"></i></span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="lp-stat">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="lp-stat-label">Transaksi Hari Ini</div>
                        <div class="lp-stat-value">{{ \App\Models\Transaction::whereDate('created_at', today())->count() }}</div>
                    </div>
                    <span class="lp-stat-icon"><i class="fa-solid fa-receipt"></i></span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="lp-stat">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="lp-stat-label">Pendapatan Hari Ini</div>
                        <div class="lp-stat-value">Rp {{ number_format(\App\Models\Transaction::whereDate('created_at', today())->sum('total'), 0, ',', '.') }}</div>
                    </div>
                    <span class="lp-stat-icon"><i class="fa-solid fa-wallet"></i></span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="lp-stat">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="lp-stat-label">Stok Rendah</div>
                        <div class="lp-stat-value">{{ \App\Models\Product::whereColumn('stock', '<=', 'min_stock')->count() }}</div>
                    </div>
                    <span class="lp-stat-icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4 g-3">
        <div class="col-lg-6">
            <div class="lp-card h-100">
                <div class="lp-card-pad">
                    <h2 class="lp-card-title">Transaksi Terbaru</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Kasir</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(\App\Models\Transaction::with('user')->latest()->take(5)->get() as $trx)
                                <tr>
                                    <td><code>{{ $trx->invoice_number }}</code></td>
                                    <td>{{ $trx->user->name }}</td>
                                    <td class="text-end fw-semibold">Rp {{ number_format($trx->total, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="lp-card h-100">
                <div class="lp-card-pad">
                    <h2 class="lp-card-title">Stok Rendah</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Stok</th>
                                <th>Min</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(\App\Models\Product::whereColumn('stock', '<=', 'min_stock')->take(5)->get() as $product)
                                <tr>
                                    <td>{{ $product->name }}</td>
                                    <td>{{ $product->stock }}</td>
                                    <td>{{ $product->min_stock }}</td>
                                    <td>
                                        @if($product->isOutOfStock())
                                            <span class="badge bg-danger">Habis</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Rendah</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">Semua stok aman.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
