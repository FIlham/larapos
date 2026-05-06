<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pembayaran - {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8f9ff; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="{{ route('customer.index') }}">
                <i class="fas fa-store"></i> {{ config('app.name') }}
            </a>
        </div>
    </nav>

    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-credit-card"></i> Pembayaran</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <h6>Detail Pesanan</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td>Invoice</td>
                                    <td class="fw-bold">{{ $transaction->invoice_number }}</td>
                                </tr>
                                <tr>
                                    <td>Metode Pengambilan</td>
                                    <td>
                                        @if($transaction->delivery_method === 'diambil')
                                            <span class="badge bg-success">Ambil Sendiri</span>
                                        @else
                                            <span class="badge bg-info">Diantar</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td>Nama Pemesan</td>
                                    <td>{{ $transaction->customer_name }}</td>
                                </tr>
                                <tr>
                                    <td>No. WhatsApp</td>
                                    <td>{{ $transaction->customer_phone }}</td>
                                </tr>
                                <tr>
                                    <td>Subtotal</td>
                                    <td>Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
                                </tr>
                                @if($transaction->delivery_method === 'diantar')
                                    <tr>
                                        <td>Ongkir</td>
                                        <td>Rp {{ number_format($transaction->shipping_cost, 0, ',', '.') }}</td>
                                    </tr>
                                @endif
                                @if($transaction->discount > 0)
                                    <tr>
                                        <td>Diskon</td>
                                        <td class="text-danger">-Rp {{ number_format($transaction->discount, 0, ',', '.') }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td><strong>Total</strong></td>
                                    <td><strong class="text-primary">Rp {{ number_format($transaction->subtotal + $transaction->shipping_cost, 0, ',', '.') }}</strong></td>
                                </tr>
                            </table>
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            Klik tombol "Bayar Sekarang" untuk melanjutkan ke pembayaran Midtrans.
                            Setelah pembayaran berhasil, Anda akan diarahkan ke halaman sukses.
                        </div>

                        <div class="text-center">
                            <button id="pay-button" class="btn btn-primary btn-lg">
                                <i class="fab fa-midtrans"></i> Bayar Sekarang
                            </button>
                        </div>

                        <div class="mt-4">
                            <pre id="result-json" class="d-none">JSON result will appear here after payment:</pre>
                        </div>
                    </div>
                </div>

                <div class="mt-3 text-center">
                    <a href="{{ route('customer.order', $transaction->id) }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali ke Pesanan
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script type="text/javascript" src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ $clientKey }}"></script>
    <script type="text/javascript">
        const snapToken = '{{ $transaction->snap_token }}';
        const orderId = '{{ $transaction->invoice_number }}';

        document.getElementById('pay-button').onclick = function() {
            snap.pay(snapToken, {
                onSuccess: function(result) {
                    console.log('Payment Success:', result);
                    document.getElementById('result-json').classList.remove('d-none');
                    document.getElementById('result-json').innerHTML += '<br>JSON result:<br>' + JSON.stringify(result, null, 2);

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
                    }).then(response => response.json()).then(data => {
                        window.location.href = '{{ route('customer.success', $transaction->id) }}';
                    });
                },
                onPending: function(result) {
                    console.log('Payment Pending:', result);
                    document.getElementById('result-json').classList.remove('d-none');
                    document.getElementById('result-json').innerHTML += '<br>JSON result:<br>' + JSON.stringify(result, null, 2);
                    alert('Pembayaran pending. Silakan selesaikan pembayaran Anda.');
                },
                onError: function(result) {
                    console.log('Payment Error:', result);
                    document.getElementById('result-json').classList.remove('d-none');
                    document.getElementById('result-json').innerHTML += '<br>JSON result:<br>' + JSON.stringify(result, null, 2);
                    alert('Pembayaran gagal. Silakan coba lagi.');
                },
                onClose: function() {
                    console.log('Customer closed the popup without finishing the payment');
                }
            });
        };
    </script>
</body>
</html>