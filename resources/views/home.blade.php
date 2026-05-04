@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mb-4">Dashboard</h2>

    <div class="row g-3">
        <div class="col-md-3">
            <div class="card border-0" style="border: 1px solid #d3e4fe !important;">
                <div class="card-body">
                    <div class="text-muted small text-uppercase" style="letter-spacing: 0.05em;">Total Produk</div>
                    <div class="display-price">{{ \App\Models\Product::count() }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0" style="border: 1px solid #d3e4fe !important;">
                <div class="card-body">
                    <div class="text-muted small text-uppercase" style="letter-spacing: 0.05em;">Transaksi Hari Ini</div>
                    <div class="display-price">{{ \App\Models\Transaction::whereDate('created_at', today())->count() }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0" style="border: 1px solid #d3e4fe !important;">
                <div class="card-body">
                    <div class="text-muted small text-uppercase" style="letter-spacing: 0.05em;">Pendapatan Hari Ini</div>
                    <div class="display-price">Rp {{ number_format(\App\Models\Transaction::whereDate('created_at', today())->sum('total'), 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0" style="border: 1px solid #d3e4fe !important;">
                <div class="card-body">
                    <div class="text-muted small text-uppercase" style="letter-spacing: 0.05em;">Stok Rendah</div>
                    <div class="display-price">{{ \App\Models\Product::whereColumn('stock', '<=', 'min_stock')->count() }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4 g-3">
        <div class="col-md-6">
            <div class="card border-0" style="border: 1px solid #d3e4fe !important;">
                <div class="card-header bg-white border-bottom">
                    <h6 class="mb-0">Transaksi Terbaru</h6>
                </div>
                <div class="card-body p-0">
                    <table class="table table-data mb-0">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Kasir</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(\App\Models\Transaction::with('user')->latest()->take(5)->get() as $trx)
                            <tr>
                                <td>{{ $trx->invoice_number }}</td>
                                <td>{{ $trx->user->name }}</td>
                                <td>Rp {{ number_format($trx->total, 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0" style="border: 1px solid #d3e4fe !important;">
                <div class="card-header bg-white border-bottom">
                    <h6 class="mb-0">Stok Rendah</h6>
                </div>
                <div class="card-body p-0">
                    <table class="table table-data mb-0">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Stok</th>
                                <th>Min</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(\App\Models\Product::whereColumn('stock', '<=', 'min_stock')->take(5)->get() as $product)
                            <tr>
                                <td>{{ $product->name }}</td>
                                <td>{{ $product->stock }}</td>
                                <td>{{ $product->min_stock }}</td>
                                <td>
                                    @if($product->isOutOfStock())
                                        <span class="badge badge-out-stock">Habis</span>
                                    @else
                                        <span class="badge badge-low-stock">Rendah</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
