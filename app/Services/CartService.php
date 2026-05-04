<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Session;

class CartService
{
    protected const CART_KEY = 'pos_cart';

    protected function fetchCart(): array
    {
        return Session::get(self::CART_KEY, []);
    }

    protected function saveCart(array $cart): void
    {
        Session::put(self::CART_KEY, $cart);
    }

    public function addItem(int $productId, int $quantity = 1): void
    {
        $cart = $this->fetchCart();
        $key = $this->getItemKey($productId);

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] += $quantity;
        } else {
            $product = Product::findOrFail($productId);

            throw_if($product->isOutOfStock(), new \InvalidArgumentException('Product is out of stock.'));
            throw_if($quantity > $product->stock, new \InvalidArgumentException('Requested quantity exceeds available stock.'));

            $cart[$key] = [
                'product_id' => $product->id,
                'barcode' => $product->barcode,
                'name' => $product->name,
                'selling_price' => (float) $product->selling_price,
                'quantity' => $quantity,
                'max_stock' => $product->stock,
            ];
        }

        $this->saveCart($cart);
    }

    public function removeItem(int $productId): void
    {
        $cart = $this->fetchCart();
        $key = $this->getItemKey($productId);

        if (isset($cart[$key])) {
            unset($cart[$key]);
            $this->saveCart($cart);
        }
    }

    public function updateQuantity(int $productId, int $quantity): void
    {
        throw_if($quantity < 1, new \InvalidArgumentException('Quantity must be at least 1.'));

        $cart = $this->fetchCart();
        $key = $this->getItemKey($productId);

        throw_if(!isset($cart[$key]), new \InvalidArgumentException('Item not found in cart.'));

        $product = Product::findOrFail($productId);
        throw_if($quantity > $product->stock, new \InvalidArgumentException('Requested quantity exceeds available stock.'));

        $cart[$key]['quantity'] = $quantity;
        $cart[$key]['max_stock'] = $product->stock;
        $this->saveCart($cart);
    }

    public function clearCart(): void
    {
        Session::forget(self::CART_KEY);
    }

    public function getCart(): array
    {
        return $this->fetchCart();
    }

    public function isEmpty(): bool
    {
        return empty($this->fetchCart());
    }

    public function getItemCount(): int
    {
        return count($this->fetchCart());
    }

    public function calculateTotals(): array
    {
        $cart = $this->fetchCart();
        $subtotal = 0;
        $totalItems = 0;

        foreach ($cart as $item) {
            $itemSubtotal = $item['selling_price'] * $item['quantity'];
            $subtotal += $itemSubtotal;
            $totalItems += $item['quantity'];
        }

        return [
            'subtotal' => round($subtotal, 2),
            'total_items' => $totalItems,
        ];
    }

    protected function getItemKey(int $productId): string
    {
        return 'product_' . $productId;
    }
}
