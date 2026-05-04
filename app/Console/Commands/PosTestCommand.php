<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\TransactionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;

class PosTestCommand extends Command
{
    protected $signature = 'pos:test';
    protected $description = 'Simulate POS transaction flow via CLI to test back-end logic';

    public function handle(CartService $cartService, TransactionService $transactionService): int
    {
        $this->info('=== LaraPOS Back-end Test ===');
        $this->newLine();

        $this->info('1. Creating test category...');
        $category = Category::firstOrCreate(['slug' => 'test-category'], [
            'name' => 'Test Category',
        ]);
        $this->info("   Category: {$category->name} (ID: {$category->id})");
        $this->newLine();

        $this->info('2. Creating test products...');
        $product1 = Product::firstOrCreate(
            ['barcode' => 'TEST001'],
            [
                'name' => 'Test Product A',
                'category_id' => $category->id,
                'cost_price' => 5000,
                'selling_price' => 10000,
                'stock' => 100,
                'min_stock' => 10,
                'image_path' => null,
            ]
        );
        $product2 = Product::firstOrCreate(
            ['barcode' => 'TEST002'],
            [
                'name' => 'Test Product B',
                'category_id' => $category->id,
                'cost_price' => 8000,
                'selling_price' => 15000,
                'stock' => 50,
                'min_stock' => 5,
                'image_path' => null,
            ]
        );
        // Reset stock for consistent testing
        $product1->update(['stock' => 100]);
        $product2->update(['stock' => 50]);
        $this->info("   Product A: {$product1->name} (Stock: {$product1->stock})");
        $this->info("   Product B: {$product2->name} (Stock: {$product2->stock})");
        $this->newLine();

        $this->info('3. Finding admin user...');
        $admin = User::where('role', 'admin')->first();

        if (!$admin) {
            $this->error('No admin user found. Run db:seed first.');
            return 1;
        }

        $this->info("   User: {$admin->name} ({$admin->email}) - Role: {$admin->role}");
        Auth::loginUsingId($admin->id);
        $this->info("   Authenticated as: " . Auth::user()->name);
        $this->newLine();

        $this->info('4. Adding items to cart...');
        $cartService->addItem($product1->id, 3);
        $cartService->addItem($product2->id, 2);
        $cart = $cartService->getCart();
        $this->info("   Cart items: " . count($cart));
        foreach ($cart as $item) {
            $this->info("   - {$item['name']} x {$item['quantity']} @ Rp " . number_format($item['selling_price']));
        }
        $this->newLine();

        $this->info('5. Calculating totals...');
        $totals = $cartService->calculateTotals();
        $this->info("   Subtotal: Rp " . number_format($totals['subtotal']));
        $this->info("   Total items: {$totals['total_items']}");
        $this->newLine();

        $this->info('6. Processing transaction (cash)...');
        $discount = 5000;
        $transaction = $transactionService->processTransaction(
            $admin,
            $cart,
            'cash',
            $discount
        );
        $this->info("   Invoice: {$transaction->invoice_number}");
        $this->info("   Subtotal: Rp " . number_format($transaction->subtotal));
        $this->info("   Discount: Rp " . number_format($transaction->discount));
        $this->info("   Total: Rp " . number_format($transaction->total));
        $this->info("   Payment: {$transaction->payment_method}");
        $this->newLine();

        $this->info('7. Verifying stock reduction...');
        $product1->refresh();
        $product2->refresh();
        $this->info("   Product A stock: {$product1->stock} (was 100, bought 3)");
        $this->info("   Product B stock: {$product2->stock} (was 50, bought 2)");

        $stockCorrect = ($product1->stock === 97) && ($product2->stock === 48);
        $this->info("   Stock correct: " . ($stockCorrect ? 'YES ✓' : 'NO ✗'));
        $this->newLine();

        $this->info('8. Clearing cart...');
        $cartService->clearCart();
        $this->info("   Cart items after clear: " . $cartService->getItemCount());
        $this->newLine();

        $this->info('9. Testing authorization (cashier accessing admin features)...');
        $cashier = User::where('role', 'cashier')->first();

        if ($cashier) {
            $this->info("   Cashier can create transaction: " . ($cashier->can('create', \App\Models\Transaction::class) ? 'YES ✓' : 'NO ✗'));
            $this->info("   Cashier can create product: " . ($cashier->can('create', \App\Models\Product::class) ? 'YES (should be NO)' : 'NO ✓'));
            $this->info("   Cashier can delete product: " . ($cashier->can('delete', $product1) ? 'YES (should be NO)' : 'NO ✓'));
        }
        $this->newLine();

        $this->info('=== Test Complete ===');
        return 0;
    }
}
