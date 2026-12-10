<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CartService;
use App\Services\TransactionService;
use App\Services\XenditService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CustomerController extends Controller
{
    protected CartService $cartService;
    protected TransactionService $transactionService;
    protected XenditService $xenditService;

    public function __construct(
        CartService $cartService,
        TransactionService $transactionService,
        XenditService $xenditService
    ) {
        $this->cartService = $cartService;
        $this->transactionService = $transactionService;
        $this->xenditService = $xenditService;
    }

    public function index(Request $request): View
    {
        $categories = Category::all();

        $products = Product::with('category')
            ->where('stock', '>', 0);

        if ($request->filled('category')) {
            $products->where('category_id', $request->category);
        }

        if ($request->filled('search')) {
            $products->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('barcode', 'like', '%' . $request->search . '%');
            });
        }

        $products = $products->paginate(12);

        $pendingTransaction = $this->transactionService->getPendingTransaction(null);

        $deliveryEnabled = config('store.delivery_enabled', true);

        $cart = $this->cartService->getCart();
        $totals = $this->cartService->calculateTotals();

        return view('customer.index', compact('products', 'categories', 'pendingTransaction', 'deliveryEnabled', 'cart', 'totals'));
    }

    public function addToCart(Request $request): RedirectResponse
    {
        $pendingTransaction = $this->transactionService->getPendingTransaction(null);
        if ($pendingTransaction) {
            return back()->with('error', 'Anda memiliki pesanan pending. Selesaikan terlebih dahulu.');
        }

        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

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

    public function cart(): View
    {
        $cart = $this->cartService->getCart();
        $totals = $this->cartService->calculateTotals();

        $pendingTransaction = $this->transactionService->getPendingTransaction(null);
        $deliveryEnabled = config('store.delivery_enabled', true);

        return view('customer.cart', compact('cart', 'totals', 'pendingTransaction', 'deliveryEnabled'));
    }

    public function checkout(Request $request): RedirectResponse
    {
        $pendingTransaction = $this->transactionService->getPendingTransaction(null);
        if ($pendingTransaction) {
            return redirect()->route('customer.order', $pendingTransaction->id)
                ->with('error', 'Anda memiliki pesanan pending. Selesaikan terlebih dahulu.');
        }

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'delivery_method' => 'required|in:diambil,diantar',
            'customer_address' => 'nullable|string',
            'customer_note' => 'nullable|string',
            'latitude' => 'nullable',
            'longitude' => 'nullable',
            'payment_method' => 'required|in:xendit',
        ]);

        $validated['customer_name'] = strip_tags($validated['customer_name']);
        $validated['customer_phone'] = strip_tags($validated['customer_phone']);
        $validated['customer_address'] = !empty($validated['customer_address']) ? strip_tags($validated['customer_address']) : null;
        $validated['customer_note'] = !empty($validated['customer_note']) ? strip_tags($validated['customer_note']) : null;

        $cart = $this->cartService->getCart();

        if (empty($cart)) {
            return back()->with('error', 'Cart is empty.');
        }

        if ($validated['delivery_method'] === 'diantar') {
            $deliveryEnabled = config('store.delivery_enabled', true);
            if (!$deliveryEnabled) {
                return back()->with('error', 'Metode pengiriman antar tidak tersedia saat ini.');
            }

            if (empty($validated['latitude']) || empty($validated['longitude'])) {
                return back()->with('error', 'Lokasi diperlukan untuk pengiriman.');
            }

            $distance = $this->calculateDistance(
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                config('store.latitude'),
                config('store.longitude')
            );

            $maxRadius = config('store.max_radius_km', 1.0);
            if ($distance > $maxRadius) {
                return back()->with('error', "Lokasi Anda berada di luar jangkauan pengiriman ({$distance} km). Maksimal {$maxRadius} km.");
            }
        }

        try {
            $customerData = [
                'name' => $validated['customer_name'],
                'phone' => $validated['customer_phone'],
                'address' => $validated['customer_address'] ?? null,
                'note' => $validated['customer_note'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
            ];

            $transaction = $this->transactionService->processCustomerTransaction(
                $cart,
                'xendit',
                0,
                $validated['delivery_method'],
                $customerData
            );

            $transaction->load('items');

            try {
                $this->xenditService->createQrPayment($transaction);
            } catch (\Exception $e) {
                \Log::error('Xendit Error: ' . $e->getMessage());
                $this->transactionService->updateTransactionStatus($transaction->id, 'cancel');

                return back()->with('error', 'Gagal membuat QR pembayaran: ' . $e->getMessage());
            }

            $this->cartService->clearCart();

            return redirect()->route('customer.payment', $transaction->id);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            \Log::error('Checkout Error: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function payment(Transaction $transaction): View|RedirectResponse
    {
        if (!$this->canAccessTransaction($transaction)) {
            return redirect()->route('customer.index')->with('error', 'Akses ditolak.');
        }

        $transaction->load('items');
        session(['last_transaction_id' => $transaction->id]);

        $qrExpired = $transaction->xendit_expires_at && $transaction->xendit_expires_at->isPast();

        if ($transaction->isPending() && (!$transaction->xendit_qr_string || $qrExpired)) {
            try {
                $transaction = $this->xenditService->createQrPayment($transaction);
            } catch (\Exception $e) {
                \Log::error('Xendit QR Error: ' . $e->getMessage());

                return redirect()->route('customer.order', $transaction->id)
                    ->with('error', 'Gagal membuat QR pembayaran: ' . $e->getMessage());
            }
        }

        return view('customer.payment', compact('transaction'));
    }

    public function checkPayment(Transaction $transaction): RedirectResponse
    {
        if (!$this->canAccessTransaction($transaction)) {
            return redirect()->route('customer.index')->with('error', 'Akses ditolak.');
        }

        if (!$transaction->isPending()) {
            return redirect()->route('customer.order', $transaction->id);
        }

        try {
            $status = $this->xenditService->syncPaymentStatus($transaction);
        } catch (\Exception $e) {
            \Log::error('Xendit Status Error: ' . $e->getMessage());

            return back()->with('error', 'Gagal mengecek status pembayaran. Coba lagi.');
        }

        if ($status === 'success') {
            return redirect()->route('customer.success', $transaction->id)
                ->with('success', 'Pembayaran berhasil!');
        }

        if ($status === 'cancel') {
            return redirect()->route('customer.index')
                ->with('error', 'Pembayaran gagal atau kedaluwarsa.');
        }

        return redirect()->route('customer.order', $transaction->id)
            ->with('info', 'Pembayaran belum diterima. Coba cek lagi beberapa saat.');
    }

    public function paymentWebhook(Request $request)
    {
        if (!$this->xenditService->verifyCallbackToken($request->header('x-callback-token'))) {
            return response()->json(['status' => 'error', 'message' => 'Invalid callback token'], 401);
        }

        $transaction = $this->xenditService->handleNotification($request->all());

        if (!$transaction) {
            // Tetap 200 agar Xendit tidak mengulang callback untuk transaksi yang tidak dikenal.
            return response()->json(['status' => 'ignored', 'message' => 'Transaction not found']);
        }

        return response()->json(['status' => 'success', 'transaction_status' => $transaction->status]);
    }

    public function success(Transaction $transaction): View
    {
        if (!$this->canAccessTransaction($transaction)) {
            return redirect()->route('customer.index')->with('error', 'Akses ditolak.');
        }

        return view('customer.success', compact('transaction'));
    }

    public function order(Transaction $transaction): View
    {
        if (!$this->canAccessTransaction($transaction)) {
            return redirect()->route('customer.index')->with('error', 'Akses ditolak.');
        }

        $transaction->load(['user', 'items']);

        return view('customer.order', compact('transaction'));
    }

    public function printInvoice(Transaction $transaction): View
    {
        if (!$this->canAccessTransaction($transaction)) {
            return redirect()->route('customer.index')->with('error', 'Akses ditolak.');
        }

        $transaction->load(['user', 'items']);

        return view('customer.invoice', compact('transaction'));
    }

    protected function canAccessTransaction(Transaction $transaction): bool
    {
        if (auth()->check() && auth()->user()->isAdmin()) {
            return true;
        }

        $guestUser = User::where('email', 'guest@larapos.local')->first();
        if ($guestUser && $transaction->user_id === $guestUser->id) {
            return true;
        }

        if (session('last_transaction_id') == $transaction->id) {
            return true;
        }

        return false;
    }

    protected function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $R = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = $R * $c;

        return $distance;
    }
}