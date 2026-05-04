@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card border-0" style="border: 1px solid #d3e4fe !important;">
            <div class="card-header bg-white text-center">
                <h4 class="mb-0">Pembayaran QRIS</h4>
            </div>
            <div class="card-body text-center">
                <div class="mb-3">
                    <strong>Invoice:</strong><br>
                    <code>{{ $transaction->invoice_number }}</code>
                </div>

                <div class="mb-3">
                    <strong>Total Pembayaran:</strong>
                    <div class="display-price">Rp {{ number_format($transaction->total, 0, ',', '.') }}</div>
                </div>

                <div class="card d-inline-block mb-3">
                    <div class="card-body">
                        <img src="data:image/png;base64,{{ base64_encode($qrCodeDataUri) }}" alt="QRIS Code">
                    </div>
                </div>

                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    Silakan scan QR Code di atas menggunakan aplikasi pembayaran Anda (OVO, GoPay, DANA, dll).
                </div>

                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Simulasi:</strong> Setelah pembayaran dilakukan, klik tombol konfirmasi di bawah ini.
                </div>

                <div class="d-grid gap-2">
                    <a href="{{ route('pos.invoice', $transaction) }}" class="btn btn-success btn-lg">
                        <i class="fas fa-check-circle"></i> Konfirmasi Pembayaran
                    </a>
                    <a href="{{ route('pos.index') }}" class="btn btn-outline-secondary">
                        Kembali ke POS
                    </a>
                </div>

                <hr>

                <small class="text-muted">
                    <strong>Detail Transaksi:</strong><br>
                    @foreach($transaction->items as $item)
                        {{ $item->product_name }} ({{ $item->quantity }}x) - Rp {{ number_format($item->subtotal, 0, ',', '.') }}<br>
                    @endforeach
                </small>
            </div>
        </div>
    </div>
</div>
@endsection
