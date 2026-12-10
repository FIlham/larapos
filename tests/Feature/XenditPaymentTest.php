<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class XenditPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'xendit.secret_key' => 'xnd_test_key',
            'xendit.callback_token' => 'test-callback-token',
        ]);
    }

    public function test_checkout_creates_qris_payment_and_stores_qr_string(): void
    {
        Http::fake([
            '*api.xendit.co/v3/payment_requests*' => Http::response([
                'id' => 'pr-test-123',
                'status' => 'PENDING',
                'payment_method' => [
                    'qr_code' => [
                        'channel_properties' => [
                            'qr_string' => 'QRIS-DUMMY-STRING',
                            'expires_at' => '2026-12-12T00:00:00Z',
                        ],
                    ],
                ],
            ], 201),
        ]);

        $product = $this->createProduct(stock: 5);

        $this->post(route('customer.cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertRedirect();

        $response = $this->post(route('customer.checkout'), [
            'customer_name' => 'Budi',
            'customer_phone' => '08123456789',
            'delivery_method' => 'diambil',
            'payment_method' => 'xendit',
        ]);

        $transaction = Transaction::firstOrFail();

        $response->assertRedirect(route('customer.payment', $transaction->id));
        $this->assertSame('QRIS-DUMMY-STRING', $transaction->xendit_qr_string);
        $this->assertSame('pr-test-123', $transaction->xendit_payment_request_id);
        $this->assertSame('pending', $transaction->status);
        $this->assertSame(3, $product->fresh()->stock);

        $this->get(route('customer.payment', $transaction->id))
            ->assertOk()
            ->assertSee('Menunggu Pembayaran');

        Http::assertSent(fn ($request) => $request['reference_id'] === $transaction->invoice_number
            && $request['channel_code'] === 'QRIS'
            && $request['request_amount'] == 30000);
    }

    public function test_webhook_marks_payment_success_only_with_valid_token(): void
    {
        $transaction = $this->createPendingTransaction(stock: 8, quantity: 2);

        $this->postJson(route('customer.payment.webhook'), [
            'event' => 'payment_succeeded',
            'data' => [
                'payment_request_id' => $transaction->xendit_payment_request_id,
                'reference_id' => $transaction->invoice_number,
                'status' => 'SUCCEEDED',
            ],
        ], ['x-callback-token' => 'wrong-token'])->assertStatus(401);

        $this->assertSame('pending', $transaction->fresh()->status);

        $this->postJson(route('customer.payment.webhook'), [
            'event' => 'payment_succeeded',
            'data' => [
                'payment_request_id' => $transaction->xendit_payment_request_id,
                'reference_id' => $transaction->invoice_number,
                'status' => 'SUCCEEDED',
            ],
        ], ['x-callback-token' => 'test-callback-token'])->assertOk();

        $this->assertSame('success', $transaction->fresh()->status);
        $this->assertSame(8, $transaction->items->first()->product->fresh()->stock);
    }

    public function test_failed_webhook_restores_stock_only_once(): void
    {
        $transaction = $this->createPendingTransaction(stock: 8, quantity: 2);
        $product = $transaction->items->first()->product;

        $payload = [
            'event' => 'payment_failed',
            'data' => [
                'payment_request_id' => $transaction->xendit_payment_request_id,
                'reference_id' => $transaction->invoice_number,
                'status' => 'FAILED',
            ],
        ];

        $this->postJson(route('customer.payment.webhook'), $payload, ['x-callback-token' => 'test-callback-token'])->assertOk();
        $this->postJson(route('customer.payment.webhook'), $payload, ['x-callback-token' => 'test-callback-token'])->assertOk();

        $this->assertSame('cancel', $transaction->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock);

        // Webhook sukses yang datang terlambat tidak boleh menimpa status final.
        $this->postJson(route('customer.payment.webhook'), [
            'event' => 'payment_succeeded',
            'data' => ['reference_id' => $transaction->invoice_number, 'status' => 'SUCCEEDED'],
        ], ['x-callback-token' => 'test-callback-token'])->assertOk();

        $this->assertSame('cancel', $transaction->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock);
    }

    protected function createProduct(int $stock = 10): Product
    {
        $category = Category::create(['name' => 'Makanan']);

        return Product::create([
            'barcode' => 'TEST-' . uniqid(),
            'name' => 'Nasi Goreng',
            'category_id' => $category->id,
            'cost_price' => 8000,
            'selling_price' => 15000,
            'stock' => $stock,
            'min_stock' => 2,
        ]);
    }

    protected function createPendingTransaction(int $stock, int $quantity): Transaction
    {
        $product = $this->createProduct(stock: $stock);

        $user = User::create([
            'name' => 'Guest Customer',
            'email' => 'guest@larapos.local',
            'password' => Hash::make('secret'),
            'role' => 'user',
        ]);

        $transaction = Transaction::create([
            'invoice_number' => 'INV/TEST/' . uniqid(),
            'user_id' => $user->id,
            'subtotal' => 15000 * $quantity,
            'discount' => 0,
            'total' => 15000 * $quantity,
            'payment_method' => 'xendit',
            'status' => 'pending',
            'delivery_method' => 'diambil',
            'shipping_cost' => 0,
            'xendit_payment_request_id' => 'pr-' . uniqid(),
        ]);

        TransactionItem::create([
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => $quantity,
            'unit_price' => 15000,
            'subtotal' => 15000 * $quantity,
        ]);

        return $transaction->load('items');
    }
}
