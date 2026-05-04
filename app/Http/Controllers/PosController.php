<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use App\Services\CartService;
use App\Services\PaymentSimulator;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    protected CartService $cartService;
    protected TransactionService $transactionService;
    protected PaymentSimulator $paymentSimulator;

    public function __construct(
        CartService $cartService,
        TransactionService $transactionService,
        PaymentSimulator $paymentSimulator
    ) {
        $this->cartService = $cartService;
        $this->transactionService = $transactionService;
        $this->paymentSimulator = $paymentSimulator;
    }

    public function index(Request $request): View
    {
        $products = collect();

        if ($request->filled('search')) {
            $search = $request->search;
            $products = Product::with('category')
                ->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('barcode', $search);
                })
                ->where('stock', '>', 0)
                ->take(10)
                ->get();
        }

        $cart = $this->cartService;
        $totals = $this->cartService->calculateTotals();

        return view('pos.index', compact('products', 'cart', 'totals'));
    }

    public function addToCart(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $this->authorize('create', Transaction::class);

        try {
            $this->cartService->addItem($validated['product_id'], $validated['quantity']);
            return back()->with('success', 'Item added to cart.');
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateCart(Request $request, int $productId): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        try {
            $this->cartService->updateQuantity($productId, $validated['quantity']);
            return back()->with('success', 'Cart updated.');
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function removeFromCart(int $productId): RedirectResponse
    {
        $this->cartService->removeItem($productId);
        return back()->with('success', 'Item removed from cart.');
    }

    public function clearCart(): RedirectResponse
    {
        $this->cartService->clearCart();
        return back()->with('success', 'Cart cleared.');
    }

    public function checkout(Request $request): RedirectResponse
    {
        $this->authorize('create', Transaction::class);

        $validated = $request->validate([
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,qris',
        ]);

        $cart = $this->cartService->getCart();

        if (empty($cart)) {
            return back()->with('error', 'Cart is empty.');
        }

        try {
            $transaction = $this->transactionService->processTransaction(
                auth()->user(),
                $cart,
                $validated['payment_method'],
                (float) ($validated['discount'] ?? 0)
            );

            $this->cartService->clearCart();

            if ($transaction->payment_method === 'qris') {
                return redirect()->route('pos.qris', $transaction);
            }

            return redirect()->route('pos.invoice', $transaction);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function showQris(Transaction $transaction): View
    {
        $this->authorize('view', $transaction);

        $qrCodeDataUri = $this->paymentSimulator->generateQrCodeDataUri(
            $transaction->invoice_number,
            (float) $transaction->total
        );

        return view('pos.qris', compact('transaction', 'qrCodeDataUri'));
    }

    public function showInvoice(Transaction $transaction): View
    {
        $this->authorize('view', $transaction);

        $transaction->load(['user', 'items']);

        return view('pos.invoice', compact('transaction'));
    }
}
