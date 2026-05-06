<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembayaran Berhasil - {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8f9ff; }
        .success-icon { font-size: 4rem; color: #28a745; }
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

    <div class="container py-5">
        <div class="text-center">
            <div class="success-icon mb-4">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2 class="text-success mb-3">Pembayaran Berhasil!</h2>
            <p class="text-muted">Terima kasih telah melakukan pemesanan.</p>

            <div class="card shadow-sm d-inline-block text-start mt-4">
                <div class="card-body">
                    <h5 class="card-title">Detail Pesanan</h5>
                    <table class="table table-borderless mb-0">
                        <tr>
                            <td>Invoice</td>
                            <td class="fw-bold">{{ $transaction->invoice_number }}</td>
                        </tr>
                        <tr>
                            <td>Nama</td>
                            <td>{{ $transaction->customer_name }}</td>
                        </tr>
                        <tr>
                            <td>No. WhatsApp</td>
                            <td>{{ $transaction->customer_phone }}</td>
                        </tr>
                        <tr>
                            <td>Metode</td>
                            <td>
                                @if($transaction->delivery_method === 'diambil')
                                    Ambil Sendiri
                                @else
                                    Diantar
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td>Total</td>
                            <td class="fw-bold text-primary">Rp {{ number_format($transaction->total + $transaction->shipping_cost, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="mt-4">
                <a href="{{ route('customer.invoice', $transaction->id) }}" class="btn btn-outline-primary">
                    <i class="fas fa-print"></i> Cetak Struk
                </a>
                <a href="{{ route('customer.index') }}" class="btn btn-primary ms-2">
                    <i class="fas fa-shopping-bag"></i> Belanja Lagi
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>