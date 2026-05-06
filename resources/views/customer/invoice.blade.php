<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $transaction->invoice_number }} - {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Courier New', monospace; background: #fff; }
        .invoice-box { max-width: 800px; margin: auto; padding: 30px; border: 1px solid #eee; }
        .invoice-header { text-align: center; margin-bottom: 30px; }
        .invoice-title { font-size: 24px; font-weight: bold; }
        @media print {
            body { -webkit-print-color-adjust: exact; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="invoice-box">
        <div class="invoice-header">
            <h1 class="invoice-title">{{ config('app.name') }}</h1>
            <p class="mb-0">Invoice: {{ $transaction->invoice_number }}</p>
            <p class="text-muted">{{ $transaction->created_at->format('d/m/Y H:i') }}</p>
        </div>

        <div class="row mb-4">
            <div class="col-md-6">
                <h6>Informasi Pelanggan</h6>
                <p class="mb-1"><strong>{{ $transaction->customer_name }}</strong></p>
                <p class="mb-1">{{ $transaction->customer_phone }}</p>
                @if($transaction->customer_address)
                    <p class="mb-0">{{ $transaction->customer_address }}</p>
                @endif
            </div>
            <div class="col-md-6 text-md-end">
                <h6>Status</h6>
                @if($transaction->status === 'pending')
                    <span class="badge bg-warning text-dark">Pending</span>
                @elseif($transaction->status === 'success')
                    <span class="badge bg-success">Lunas</span>
                @else
                    <span class="badge bg-danger">Dibatalkan</span>
                @endif

                <h6 class="mt-2">Metode Pengiriman</h6>
                <p class="mb-0">
                    @if($transaction->delivery_method === 'diambil')
                        Ambil Sendiri
                    @else
                        Diantar
                    @endif
                </p>
            </div>
        </div>

        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Produk</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Harga</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transaction->items as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item->product_name }}</td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-end">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" class="text-end">Subtotal</td>
                    <td class="text-end">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
                </tr>
                @if($transaction->delivery_method === 'diantar' && $transaction->shipping_cost > 0)
                    <tr>
                        <td colspan="4" class="text-end">Ongkir</td>
                        <td class="text-end">Rp {{ number_format($transaction->shipping_cost, 0, ',', '.') }}</td>
                    </tr>
                @endif
                @if($transaction->discount > 0)
                    <tr>
                        <td colspan="4" class="text-end">Diskon</td>
                        <td class="text-end text-danger">-Rp {{ number_format($transaction->discount, 0, ',', '.') }}</td>
                    </tr>
                @endif
                <tr>
                    <td colspan="4" class="text-end"><strong>TOTAL</strong></td>
                    <td class="text-end"><strong>Rp {{ number_format($transaction->total + $transaction->shipping_cost, 0, ',', '.') }}</strong></td>
                </tr>
            </tfoot>
        </table>

        @if($transaction->customer_note)
            <div class="mt-4">
                <h6>Keterangan:</h6>
                <p class="text-muted">{{ $transaction->customer_note }}</p>
            </div>
        @endif

        <div class="text-center mt-5 no-print">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Cetak
            </button>
            <a href="{{ route('customer.index') }}" class="btn btn-outline-secondary ms-2">
                Kembali
            </a>
        </div>
    </div>
</body>
</html>