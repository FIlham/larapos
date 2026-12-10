@extends('layouts.customer')

@section('title', 'Pembayaran Berhasil - ' . config('app.name'))

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6 text-center">
            <div class="lp-stat-icon mx-auto mb-3" style="width: 72px; height: 72px; border-radius: 50%; font-size: 1.8rem;">
                <i class="fa-solid fa-check"></i>
            </div>
            <h1 class="lp-section-title">Pembayaran Berhasil!</h1>
            <p class="lp-muted">Terima kasih telah melakukan pemesanan.</p>

            <div class="lp-card lp-card-pad text-start mt-4">
                <h2 class="lp-card-title mb-3">Detail Pesanan</h2>
                <table class="table table-borderless mb-0">
                    <tr><td class="lp-muted">Invoice</td><td class="fw-bold">{{ $transaction->invoice_number }}</td></tr>
                    <tr><td class="lp-muted">Nama</td><td>{{ $transaction->customer_name }}</td></tr>
                    <tr><td class="lp-muted">No. WhatsApp</td><td>{{ $transaction->customer_phone }}</td></tr>
                    <tr>
                        <td class="lp-muted">Metode</td>
                        <td>{{ $transaction->delivery_method === 'diambil' ? 'Ambil Sendiri' : 'Diantar' }}</td>
                    </tr>
                    <tr>
                        <td class="lp-muted">Total</td>
                        <td class="fw-bold lp-price">Rp {{ number_format($transaction->total + $transaction->shipping_cost, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </div>

            <div class="mt-4 d-flex justify-content-center gap-2 flex-wrap">
                <a href="{{ route('customer.invoice', $transaction->id) }}" class="lp-btn lp-btn-ghost">
                    <i class="fa-solid fa-print"></i> Cetak Struk
                </a>
                <a href="{{ route('customer.index') }}" class="lp-btn lp-btn-primary">
                    <i class="fa-solid fa-bag-shopping"></i> Belanja Lagi
                </a>
            </div>
        </div>
    </div>
@endsection
