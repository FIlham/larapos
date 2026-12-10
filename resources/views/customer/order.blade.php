@extends('layouts.customer')

@section('title', 'Pesanan #' . $transaction->invoice_number . ' - ' . config('app.name'))

@section('content')
    <div class="lp-page-head">
        <div>
            <h1 class="lp-section-title">Pesanan #{{ $transaction->invoice_number }}</h1>
            <p class="lp-muted mb-0 lp-small">Detail dan status pesananmu.</p>
        </div>
        <a href="{{ route('customer.index') }}" class="lp-btn lp-btn-ghost">
            <i class="fa-solid fa-house"></i> Beranda
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="lp-card mb-4">
                <div class="lp-card-pad d-flex justify-content-between align-items-center">
                    <h2 class="lp-card-title">Status Pesanan</h2>
                    @if($transaction->status === 'pending')
                        <span class="badge bg-warning text-dark px-3 py-2">Pending</span>
                    @elseif($transaction->status === 'success')
                        <span class="badge bg-success px-3 py-2">Berhasil</span>
                    @else
                        <span class="badge bg-danger px-3 py-2">Dibatalkan</span>
                    @endif
                </div>
                <div class="lp-card-pad pt-0">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h3 class="lp-card-title mb-2">Informasi Pemesan</h3>
                            <table class="table table-sm table-borderless mb-0">
                                <tr><td class="lp-muted">Nama</td><td>{{ $transaction->customer_name }}</td></tr>
                                <tr><td class="lp-muted">No. WhatsApp</td><td>{{ $transaction->customer_phone }}</td></tr>
                                @if($transaction->customer_address)
                                    <tr><td class="lp-muted">Alamat</td><td>{{ $transaction->customer_address }}</td></tr>
                                @endif
                                @if($transaction->customer_note)
                                    <tr><td class="lp-muted">Keterangan</td><td>{{ $transaction->customer_note }}</td></tr>
                                @endif
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h3 class="lp-card-title mb-2">Pengiriman</h3>
                            <table class="table table-sm table-borderless mb-0">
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
                                @if($transaction->delivery_method === 'diantar' && $transaction->latitude && $transaction->longitude)
                                    <tr>
                                        <td class="lp-muted">Lokasi</td>
                                        <td class="lp-small">{{ number_format($transaction->latitude, 6) }}, {{ number_format($transaction->longitude, 6) }}</td>
                                    </tr>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lp-card mb-4">
                <div class="lp-card-pad">
                    <h2 class="lp-card-title mb-2">Detail Pesanan</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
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
                                <td class="text-end"><strong class="lp-price">Rp {{ number_format($transaction->total + $transaction->shipping_cost, 0, ',', '.') }}</strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            @if($transaction->status === 'pending')
                <div class="lp-card lp-card-pad text-center">
                    <p class="lp-muted mb-3">Silakan segera menyelesaikan pembayaran.</p>
                    <a href="{{ route('customer.payment', $transaction->id) }}" class="lp-btn lp-btn-primary">
                        <i class="fa-solid fa-credit-card"></i> Bayar Sekarang
                    </a>
                </div>
            @else
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <a href="{{ route('customer.invoice', $transaction->id) }}" class="lp-btn lp-btn-ghost">
                        <i class="fa-solid fa-print"></i> Cetak Struk
                    </a>
                    <a href="{{ route('customer.index') }}" class="lp-btn lp-btn-primary">
                        <i class="fa-solid fa-bag-shopping"></i> Belanja Lagi
                    </a>
                </div>
            @endif
        </div>
    </div>
@endsection
