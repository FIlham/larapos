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
    public function processTransaction(User $user, array $cart, string $paymentMethod, float $discount = 0): Transaction
    {
        throw_if(empty($cart), new \InvalidArgumentException('Cart cannot be empty.'));
        throw_if(!in_array($paymentMethod, ['cash', 'qris']), new \InvalidArgumentException('Invalid payment method.'));
        throw_if($discount < 0, new \InvalidArgumentException('Discount cannot be negative.'));

        return DB::transaction(function () use ($user, $cart, $paymentMethod, $discount) {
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

            $transaction = Transaction::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'user_id' => $user->id,
                'subtotal' => $subtotal,
                'discount' => round($discount, 2),
                'total' => $total,
                'payment_method' => $paymentMethod,
            ]);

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

    protected function generateInvoiceNumber(): string
    {
        $date = now()->format('Ymd');
        $random = strtoupper(Str::random(6));
        return "INV/{$date}/{$random}";
    }
}
