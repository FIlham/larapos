<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan #{{ $transaction->invoice_number }} - {{ config('app.name') }}</title>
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4>Pesanan #{{ $transaction->invoice_number }}</h4>
                    <a href="{{ route('customer.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-home"></i> Beranda
                    </a>
                </div>

                @if(session('info'))
                    <div class="alert alert-info alert-dismissible fade show">
                        {{ session('info') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <div class="card shadow-sm mb-4">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Status Pesanan</span>
                            @if($transaction->status === 'pending')
                                <span class="badge bg-warning text-dark">Pending</span>
                            @elseif($transaction->status === 'success')
                                <span class="badge bg-success">Berhasil</span>
                            @elseif($transaction->status === 'cancel')
                                <span class="badge bg-danger">Dibatalkan</span>
                            @endif
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Informasi Pemesan</h6>
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td>Nama</td>
                                        <td>{{ $transaction->customer_name }}</td>
                                    </tr>
                                    <tr>
                                        <td>No. WhatsApp</td>
                                        <td>{{ $transaction->customer_phone }}</td>
                                    </tr>
                                    @if($transaction->customer_address)
                                        <tr>
                                            <td>Alamat</td>
                                            <td>{{ $transaction->customer_address }}</td>
                                        </tr>
                                    @endif
                                    @if($transaction->customer_note)
                                        <tr>
                                            <td>Keterangan</td>
                                            <td>{{ $transaction->customer_note }}</td>
                                        </tr>
                                    @endif
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6>Informasi Pengiriman</h6>
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td>Metode</td>
                                        <td>
                                            @if($transaction->delivery_method === 'diambil')
                                                <span class="badge bg-success">Ambil Sendiri</span>
                                            @else
                                                <span class="badge bg-info">Diantar</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @if($transaction->delivery_method === 'diantar' && $transaction->latitude && $transaction->longitude)
                                        <tr>
                                            <td>Lokasi</td>
                                            <td>
                                                <small class="text-muted">
                                                    {{ number_format($transaction->latitude, 6) }}, {{ number_format($transaction->longitude, 6) }}
                                                </small>
                                            </td>
                                        </tr>
                                    @endif
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">Detail Pesanan</h6>
                    </div>
                    <div class="card-body">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Harga</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($transaction->items as $item)
                                    <tr>
                                        <td>{{ $item->product_name }}</td>
                                        <td class="text-center">{{ $item->quantity }}</td>
                                        <td class="text-end">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                        <td class="text-end">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3">Subtotal</td>
                                    <td class="text-end">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
                                </tr>
                                @if($transaction->delivery_method === 'diantar' && $transaction->shipping_cost > 0)
                                    <tr>
                                        <td colspan="3">Ongkir</td>
                                        <td class="text-end">Rp {{ number_format($transaction->shipping_cost, 0, ',', '.') }}</td>
                                    </tr>
                                @endif
                                @if($transaction->discount > 0)
                                    <tr>
                                        <td colspan="3">Diskon</td>
                                        <td class="text-end text-danger">-Rp {{ number_format($transaction->discount, 0, ',', '.') }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td colspan="3"><strong>Total</strong></td>
                                    <td class="text-end"><strong class="text-primary">Rp {{ number_format($transaction->total + $transaction->shipping_cost, 0, ',', '.') }}</strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                @if($transaction->status === 'pending')
                    <div class="card shadow-sm">
                        <div class="card-body text-center">
                            <p class="text-muted">Silakan segera menyelesaikan pembayaran.</p>
                            <a href="{{ route('customer.payment', $transaction->id) }}" class="btn btn-primary">
                                <i class="fas fa-credit-card"></i> Bayar Sekarang
                            </a>
                        </div>
                    </div>
                @else
                    <div class="text-center">
                        <a href="{{ route('customer.invoice', $transaction->id) }}" class="btn btn-outline-primary">
                            <i class="fas fa-print"></i> Cetak Struk
                        </a>
                        <a href="{{ route('customer.index') }}" class="btn btn-primary ms-2">
                            <i class="fas fa-shopping-bag"></i> Belanja Lagi
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>