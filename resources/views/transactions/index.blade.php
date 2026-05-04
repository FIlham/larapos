@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Transaksi</h2>
</div>

<form method="GET" action="{{ route('transactions.index') }}" class="mb-4">
    <div class="row g-2">
        <div class="col-md-3">
            <label class="form-label" style="font-size:12px; font-weight:600; letter-spacing:0.05em;">DARI TANGGAL</label>
            <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" style="font-size:12px; font-weight:600; letter-spacing:0.05em;">SAMPAI TANGGAL</label>
            <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
        </div>
        <div class="col-md-2 align-self-end">
            <button type="submit" class="btn btn-secondary w-100">Filter</button>
        </div>
        @if(request('date_from') || request('date_to'))
            <div class="col-md-2 align-self-end">
                <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary w-100">Reset</a>
            </div>
        @endif
    </div>
</form>

@if(auth()->user()->isAdmin())
<div class="row mb-4 g-3">
    <div class="col-md-4">
        <div class="card border-0" style="border: 1px solid #d3e4fe !important;">
            <div class="card-body">
                <div class="text-muted small text-uppercase" style="letter-spacing: 0.05em;">Total Pendapatan</div>
                <div class="display-price">Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0" style="border: 1px solid #d3e4fe !important;">
            <div class="card-body">
                <div class="text-muted small text-uppercase" style="letter-spacing: 0.05em;">Total Transaksi</div>
                <div class="display-price">{{ $summary['total_transactions'] }}</div>
            </div>
        </div>
    </div>
</div>
@endif

<div class="card border-0" style="border: 1px solid #d3e4fe !important;">
    <div class="table-responsive">
        <table class="table table-hover table-data mb-0">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Kasir</th>
                    <th>Subtotal</th>
                    <th>Diskon</th>
                    <th>Total</th>
                    <th>Metode</th>
                    <th>Tanggal</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $trx)
                    <tr>
                        <td><code>{{ $trx->invoice_number }}</code></td>
                        <td>{{ $trx->user->name }}</td>
                        <td>Rp {{ number_format($trx->subtotal, 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($trx->discount, 0, ',', '.') }}</td>
                        <td><strong>Rp {{ number_format($trx->total, 0, ',', '.') }}</strong></td>
                        <td>
                            @if($trx->payment_method == 'cash')
                                <span class="badge bg-primary">Tunai</span>
                            @else
                                <span class="badge bg-info">QRIS</span>
                            @endif
                        </td>
                        <td>{{ $trx->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <a href="{{ route('transactions.show', $trx) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">Tidak ada transaksi ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white border-top">
        {{ $transactions->links() }}
    </div>
</div>
@endsection
