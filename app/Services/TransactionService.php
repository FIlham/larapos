<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransactionService
{
    public function processTransaction(
        User $user,
        array $cart,
        string $paymentMethod,
        float $discount = 0,
        ?string $deliveryMethod = null,
        ?array $customerData = []
    ): Transaction {
        throw_if(empty($cart), new \InvalidArgumentException('Cart cannot be empty.'));
        throw_if(!in_array($paymentMethod, ['cash', 'qris', 'xendit']), new \InvalidArgumentException('Invalid payment method.'));
        throw_if($discount < 0, new \InvalidArgumentException('Discount cannot be negative.'));
        throw_if($deliveryMethod && !in_array($deliveryMethod, ['diambil', 'diantar']), new \InvalidArgumentException('Invalid delivery method.'));

        return DB::transaction(function () use ($user, $cart, $paymentMethod, $discount, $deliveryMethod, $customerData) {
            $subtotal = 0;
            $itemsData = [];

            foreach ($cart as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);

                throw_if($product->stock < $item['quantity'], new \InvalidArgumentException("Insufficient stock for {$product->name}. Available: {$product->stock}."));

                $itemSubtotal = $product->selling_price * $item['quantity'];
                $subtotal += $itemSubtotal;

                $itemsData[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'unit_price' => (float) $product->selling_price,
                    'subtotal' => round($itemSubtotal, 2),
                ];

                $product->decrement('stock', $item['quantity']);
            }

            $subtotal = round($subtotal, 2);
            $total = round(max(0, $subtotal - $discount), 2);

            $shippingCost = 0;
            if ($deliveryMethod === 'diantar') {
                $shippingCost = (float) config('store.shipping_cost', 1000);
                $total += $shippingCost;
            }

            $transactionData = [
                'invoice_number' => $this->generateInvoiceNumber(),
                'user_id' => $user->id,
                'subtotal' => $subtotal,
                'discount' => round($discount, 2),
                'total' => $total,
                'payment_method' => $paymentMethod,
                'status' => $paymentMethod === 'cash' ? 'success' : 'pending',
            ];

            if ($deliveryMethod) {
                $transactionData['delivery_method'] = $deliveryMethod;
                $transactionData['shipping_cost'] = $shippingCost;
            }

            if ($customerData) {
                $transactionData['customer_name'] = $customerData['name'] ?? null;
                $transactionData['customer_phone'] = $customerData['phone'] ?? null;
                $transactionData['customer_address'] = $customerData['address'] ?? null;
                $transactionData['customer_note'] = $customerData['note'] ?? null;
                $transactionData['latitude'] = $customerData['latitude'] ?? null;
                $transactionData['longitude'] = $customerData['longitude'] ?? null;
            }

            $transaction = Transaction::create($transactionData);

            foreach ($itemsData as $itemData) {
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $itemData['product']->id,
                    'product_name' => $itemData['product']->name,
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'subtotal' => $itemData['subtotal'],
                ]);
            }

            return $transaction->load('items');
        });
    }

    public function processCustomerTransaction(
        array $cart,
        string $paymentMethod,
        float $discount = 0,
        ?string $deliveryMethod = null,
        ?array $customerData = []
    ): Transaction {
        $guestUser = $this->getOrCreateGuestUser();

        return $this->processTransaction(
            $guestUser,
            $cart,
            $paymentMethod,
            $discount,
            $deliveryMethod,
            $customerData
        );
    }

    protected function getOrCreateGuestUser(): User
    {
        $guestUser = User::where('role', 'user')->where('email', 'guest@larapos.local')->first();

        if (!$guestUser) {
            $guestUser = User::create([
                'name' => 'Guest Customer',
                'email' => 'guest@larapos.local',
                'password' => \Illuminate\Support\Facades\Hash::make(Str::random(16)),
                'role' => 'user',
            ]);
        }

        return $guestUser;
    }

    public function hasPendingTransaction(?int $userId): bool
    {
        if (!$userId) {
            $guestUser = User::where('email', 'guest@larapos.local')->first();
            if (!$guestUser) {
                return false;
            }
            $userId = $guestUser->id;
        }

        return Transaction::where('user_id', $userId)
            ->where('status', 'pending')
            ->exists();
    }

    public function getPendingTransaction(?int $userId): ?Transaction
    {
        if (!$userId) {
            $guestUser = User::where('email', 'guest@larapos.local')->first();
            if (!$guestUser) {
                return null;
            }
            $userId = $guestUser->id;
        }

        return Transaction::where('user_id', $userId)
            ->where('status', 'pending')
            ->with('items')
            ->first();
    }

    public function updateTransactionStatus(int $transactionId, string $status): Transaction
    {
        return DB::transaction(function () use ($transactionId, $status) {
            $transaction = Transaction::lockForUpdate()->findOrFail($transactionId);

            if (!in_array($status, ['pending', 'cancel', 'success'])) {
                throw new \InvalidArgumentException('Invalid status.');
            }

            // Status final tidak boleh ditimpa, dan retry webhook tidak boleh restock dua kali.
            if ($transaction->status === $status || $transaction->status !== 'pending') {
                return $transaction;
            }

            $transaction->update(['status' => $status]);

            if ($status === 'cancel') {
                $transaction->load('items');
                foreach ($transaction->items as $item) {
                    $item->product?->increment('stock', $item->quantity);
                }
            }

            return $transaction->fresh();
        });
    }

    protected function generateInvoiceNumber(): string
    {
        $date = now()->format('Ymd');
        $random = strtoupper(Str::random(6));
        return "INV/{$date}/{$random}";
    }
}
