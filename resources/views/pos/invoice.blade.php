@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card border-0" style="border: 1px solid #d3e4fe !important;">
            <div class="card-header bg-white text-center">
                <h4 class="mb-0">{{ config('app.name') }}</h4>
                <small class="text-muted">Struk Pembayaran</small>
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <code>{{ $transaction->invoice_number }}</code><br>
                    <small>{{ $transaction->created_at->format('d/m/Y H:i') }}</small>
                </div>

                <hr>

                <table class="table table-sm table-data">
                    <tbody>
                        @foreach($transaction->items as $item)
                            <tr>
                                <td>{{ $item->product_name }}</td>
                                <td class="text-end">{{ $item->quantity }}x</td>
                                <td class="text-end">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <hr>

                <div class="d-flex justify-content-between">
                    <span>Subtotal:</span>
                    <span>Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</span>
                </div>
                @if($transaction->discount > 0)
                    <div class="d-flex justify-content-between">
                        <span>Diskon:</span>
                        <span>- Rp {{ number_format($transaction->discount, 0, ',', '.') }}</span>
                    </div>
                @endif
                <hr class="my-1">
                <div class="d-flex justify-content-between fw-bold">
                    <span>TOTAL:</span>
                    <span>Rp {{ number_format($transaction->total, 0, ',', '.') }}</span>
                </div>

                <hr>

                <div class="d-flex justify-content-between">
                    <span>Kasir:</span>
                    <span>{{ $transaction->user->name }}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Metode:</span>
                    <span>{{ $transaction->payment_method == 'cash' ? 'Tunai' : 'QRIS' }}</span>
                </div>

                <hr>

                <div class="text-center text-muted small">
                    Terima kasih atas kunjungan Anda<br>
                    Barang yang sudah dibeli tidak dapat dikembalikan
                </div>
            </div>
        </div>

        <div class="text-center mt-3">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Cetak Struk
            </button>
            <a href="{{ route('pos.index') }}" class="btn btn-outline-secondary">
                Kembali ke POS
            </a>
        </div>
    </div>
</div>

<style media="print">
    body * { visibility: hidden; }
    .card, .card * { visibility: visible; }
    .card { position: absolute; left: 0; top: 0; width: 100%; border: none !important; }
    .btn, nav, .sidebar { display: none !important; }
</style>
@endsection
