@extends('layouts.customer')

@section('title', 'Pembayaran - ' . config('app.name'))

@section('content')
    <div class="lp-page-head">
        <div>
            <h1 class="lp-section-title">Pembayaran</h1>
            <p class="lp-muted mb-0 lp-small">Selesaikan pembayaran untuk mengonfirmasi pesanan.</p>
        </div>
        <a href="{{ route('customer.order', $transaction->id) }}" class="lp-btn lp-btn-ghost">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="lp-card">
                <div class="lp-card-pad">
                    <h2 class="lp-card-title mb-3">Detail Pesanan</h2>
                    <table class="table table-sm mb-0">
                        <tr><td class="lp-muted">Invoice</td><td class="fw-bold">{{ $transaction->invoice_number }}</td></tr>
                        <tr>
                            <td class="lp-muted">Metode</td>
                            <td>
                                @if($transaction->delivery_method === 'diambil')
                                    <span class="badge bg-success">Ambil Sendiri</span>
                                @else
                                    <span class="badge bg-info text-dark">Diantar</span>
                                @endif
                            </td>
                        </tr>
                        <tr><td class="lp-muted">Nama Pemesan</td><td>{{ $transaction->customer_name }}</td></tr>
                        <tr><td class="lp-muted">No. WhatsApp</td><td>{{ $transaction->customer_phone }}</td></tr>
                        <tr><td class="lp-muted">Subtotal</td><td>Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td></tr>
                        @if($transaction->delivery_method === 'diantar')
                            <tr><td class="lp-muted">Ongkir</td><td>Rp {{ number_format($transaction->shipping_cost, 0, ',', '.') }}</td></tr>
                        @endif
                        @if($transaction->discount > 0)
                            <tr><td class="lp-muted">Diskon</td><td class="text-danger">-Rp {{ number_format($transaction->discount, 0, ',', '.') }}</td></tr>
                        @endif
                        <tr>
                            <td class="fw-bold">Total</td>
                            <td><strong class="lp-price fs-5">Rp {{ number_format($transaction->subtotal + $transaction->shipping_cost, 0, ',', '.') }}</strong></td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="lp-card lp-card-pad mt-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="lp-stat-icon"><i class="fa-solid fa-shield-halved"></i></span>
                    <div>
                        <h2 class="lp-card-title">Pembayaran Aman</h2>
                        <div class="lp-small lp-muted">Diproses oleh Midtrans. Mendukung QRIS, e-wallet, dan kartu.</div>
                    </div>
                </div>

                <button id="pay-button" class="lp-btn lp-btn-primary lp-btn-block">
                    <i class="fa-solid fa-credit-card"></i> Bayar Sekarang
                </button>

                <pre id="result-json" class="d-none mt-3 mb-0 p-3 rounded-3 lp-small" style="background: var(--lp-soft); white-space: pre-wrap;"></pre>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script type="text/javascript" src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ $clientKey }}"></script>
    <script type="text/javascript">
        const snapToken = '{{ $transaction->snap_token }}';

        document.getElementById('pay-button').onclick = function () {
            snap.pay(snapToken, {
                onSuccess: function (result) {
                    console.log('Payment Success:', result);

                    fetch('{{ route('customer.payment.callback') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            order_id: result.order_id,
                            transaction_status: result.transaction_status,
                            payment_type: result.payment_type
                        })
                    }).then(() => {
                        window.location.href = '{{ route('customer.success', $transaction->id) }}';
                    });
                },
                onPending: function (result) {
                    console.log('Payment Pending:', result);
                    alert('Pembayaran pending. Silakan selesaikan pembayaran Anda.');
                },
                onError: function (result) {
                    console.log('Payment Error:', result);
                    alert('Pembayaran gagal. Silakan coba lagi.');
                },
                onClose: function () {
                    console.log('Customer closed the popup without finishing the payment');
                }
            });
        };
    </script>
@endpush
