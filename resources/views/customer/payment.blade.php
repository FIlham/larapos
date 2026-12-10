@extends('layouts.customer')

@section('title', 'Pembayaran - ' . config('app.name'))

@section('content')
    <div class="lp-page-head">
        <div>
            <h1 class="lp-section-title">Pembayaran</h1>
            <p class="lp-muted mb-0 lp-small">Scan QRIS di bawah ini dengan aplikasi bank atau e-wallet.</p>
        </div>
        <a href="{{ route('customer.order', $transaction->id) }}" class="lp-btn lp-btn-ghost">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="lp-card lp-card-pad text-center">
                <div class="d-flex justify-content-between align-items-center text-start">
                    <div>
                        <div class="lp-small lp-muted">Invoice</div>
                        <div class="fw-bold">{{ $transaction->invoice_number }}</div>
                    </div>
                    @if($transaction->status === 'pending')
                        <span class="badge bg-warning text-dark px-3 py-2">Menunggu Pembayaran</span>
                    @elseif($transaction->status === 'success')
                        <span class="badge bg-success px-3 py-2">Berhasil</span>
                    @else
                        <span class="badge bg-danger px-3 py-2">Dibatalkan</span>
                    @endif
                </div>

                <hr class="lp-divider">

                @if($transaction->status === 'pending' && $transaction->xendit_qr_string)
                    <div class="lp-small lp-muted mb-1">Total Pembayaran</div>
                    <div class="lp-price fs-3 mb-3">
                        Rp {{ number_format($transaction->total + $transaction->shipping_cost, 0, ',', '.') }}
                    </div>

                    <div class="d-inline-block p-3 rounded-4 bg-white border" style="border-color: var(--lp-line) !important;">
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(260)->margin(1)->generate($transaction->xendit_qr_string) !!}
                    </div>

                    @if($transaction->xendit_expires_at)
                        <div class="lp-small lp-muted mt-3">
                            <i class="fa-regular fa-clock"></i>
                            Berlaku sampai {{ $transaction->xendit_expires_at->format('d/m/Y H:i') }}
                        </div>
                    @endif

                    <ol class="text-start lp-small lp-muted mt-4 mb-4">
                        <li class="mb-1">Buka aplikasi bank atau e-wallet yang mendukung QRIS.</li>
                        <li class="mb-1">Scan QR di atas, lalu periksa nominal pembayaran.</li>
                        <li>Setelah membayar, tekan tombol di bawah.</li>
                    </ol>

                    <form action="{{ route('customer.payment.check', $transaction->id) }}" method="post">
                        @csrf
                        <button type="submit" class="lp-btn lp-btn-primary lp-btn-block">
                            <i class="fa-solid fa-circle-check"></i> Saya Sudah Bayar
                        </button>
                    </form>

                    <p class="lp-small lp-muted mt-3 mb-0">
                        Status juga diperbarui otomatis setelah konfirmasi dari Xendit diterima.
                    </p>
                @elseif($transaction->status === 'success')
                    <div class="lp-empty py-4">
                        <i class="fa-solid fa-circle-check" style="color: var(--lp-green);"></i>
                        <div>Pembayaran sudah diterima.</div>
                    </div>
                    <a href="{{ route('customer.success', $transaction->id) }}" class="lp-btn lp-btn-primary">Lihat Detail Pesanan</a>
                @else
                    <div class="lp-empty py-4">
                        <i class="fa-solid fa-circle-xmark"></i>
                        <div>Pesanan ini sudah dibatalkan.</div>
                    </div>
                    <a href="{{ route('customer.index') }}" class="lp-btn lp-btn-primary">Pesan Lagi</a>
                @endif
            </div>
        </div>
    </div>
@endsection
