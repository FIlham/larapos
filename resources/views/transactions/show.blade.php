@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Detail Transaksi</h2>
            <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary">Kembali</a>
        </div>

        <div class="card border-0 mb-4" style="border: 1px solid #d3e4fe !important;">
            <div class="card-header bg-white">
                <div class="row">
                    <div class="col-md-6">
                        <strong>Invoice:</strong><br>
                        <code>{{ $transaction->invoice_number }}</code>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <strong>Tanggal:</strong><br>
                        {{ $transaction->created_at->format('d F Y, H:i') }}
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Kasir:</strong> {{ $transaction->user->name }}
                    </div>
                    <div class="col-md-6 text-md-end">
                        <strong>Metode Pembayaran:</strong>
                        @if($transaction->payment_method == 'cash')
                            <span class="badge bg-primary">Tunai</span>
                        @else
                            <span class="badge bg-info">QRIS</span>
                        @endif
                    </div>
                </div>

                <table class="table table-data">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Harga Satuan</th>
                            <th>Qty</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transaction->items as $item)
                            <tr>
                                <td>{{ $item->product_name }}</td>
                                <td>Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-end">Subtotal:</td>
                            <td>Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-end">Diskon:</td>
                            <td>Rp {{ number_format($transaction->discount, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-end"><strong>Total:</strong></td>
                            <td><strong>Rp {{ number_format($transaction->total, 0, ',', '.') }}</strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="text-center">
            <a href="{{ route('pos.invoice', $transaction) }}" class="btn btn-primary">
                <i class="fas fa-receipt"></i> Lihat Struk
            </a>
        </div>
    </div>
</div>
@endsection
