<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $query = Transaction::with(['user', 'items.product']);

        if (auth()->user()->isCashier()) {
            $query->where('user_id', auth()->id());
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $transactions = $query->latest()->paginate(15);

        $summary = [
            'total_revenue' => auth()->user()->isAdmin()
                ? Transaction::when($request->date_from, fn($q) => $q->whereDate('created_at', '>=', $request->date_from))
                    ->when($request->date_to, fn($q) => $q->whereDate('created_at', '<=', $request->date_to))
                    ->sum('total')
                : Transaction::where('user_id', auth()->id())
                    ->when($request->date_from, fn($q) => $q->whereDate('created_at', '>=', $request->date_from))
                    ->when($request->date_to, fn($q) => $q->whereDate('created_at', '<=', $request->date_to))
                    ->sum('total'),
            'total_transactions' => $transactions->total(),
        ];

        return view('transactions.index', compact('transactions', 'summary'));
    }

    public function show(Transaction $transaction): View
    {
        $this->authorize('view', $transaction);

        $transaction->load(['user', 'items']);

        return view('transactions.show', compact('transaction'));
    }
}
