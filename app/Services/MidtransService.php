<?php

namespace App\Services;
use Illuminate\Support\Facades\Config;
use App\Models\Transaction;
use Midtrans\Snap;
use Midtrans\Config as MidtransConfig;

class MidtransService
{
    protected bool $isProduction;
    protected string $clientKey;
    protected string $serverKey;
    protected string $snapUrl;

    public function __construct()
    {
        $this->isProduction = config('midtrans.is_production', false);
        $this->clientKey = config('midtrans.client_key', '');
        $this->serverKey = config('midtrans.server_key', '');
        $this->snapUrl = config('midtrans.snap_url', '');

        MidtransConfig::$serverKey = $this->serverKey;
        MidtransConfig::$isProduction = $this->isProduction;
        MidtransConfig::$isSanitized = true;
        MidtransConfig::$is3ds = true;
    }

    public function createSnapToken(Transaction $transaction): string
    {
        $this->configureMidtrans();

        $itemDetails = [];

        foreach ($transaction->items as $item) {
            $itemDetails[] = [
                'id' => $item->product_id,
                'name' => $item->product_name,
                'price' => (int) $item->unit_price,
                'quantity' => (int) $item->quantity,
            ];
        }

        if ($transaction->delivery_method === 'diantar' && $transaction->shipping_cost > 0) {
            $itemDetails[] = [
                'id' => 'SHIPPING',
                'name' => 'Biaya Pengiriman',
                'price' => (int) $transaction->shipping_cost,
                'quantity' => 1,
            ];
        }

        if ($transaction->discount > 0) {
            $itemDetails[] = [
                'id' => 'DISCOUNT',
                'name' => 'Diskon',
                'price' => -(int) $transaction->discount,
                'quantity' => 1,
            ];
        }

        $customerDetails = [];
        if ($transaction->customer_name) {
            $customerDetails['first_name'] = $transaction->customer_name;
            if ($transaction->customer_phone) {
                $customerDetails['phone'] = $transaction->customer_phone;
            }
            if ($transaction->customer_address) {
                $customerDetails['address'] = $transaction->customer_address;
            }
        }

        $params = [
            'transaction_details' => [
                'order_id' => $transaction->invoice_number,
                'gross_amount' => (int) $transaction->total + (int) ($transaction->shipping_cost ?? 0),
            ],
            'item_details' => $itemDetails,
            'customer_details' => $customerDetails,
        ];

        $snapToken = Snap::getSnapToken($params);

        $transaction->update([
            'snap_token' => $snapToken,
            'midtrans_order_id' => $transaction->invoice_number,
        ]);

        return $snapToken;
    }

    public function handleNotification(array $notification): array
    {
        $orderId = $notification['order_id'] ?? null;
        $transactionStatus = $notification['transaction_status'] ?? '';
        $fraudStatus = $notification['fraud_status'] ?? '';

        $transaction = Transaction::where('invoice_number', $orderId)->first();

        if (!$transaction) {
            return ['status' => 'error', 'message' => 'Transaction not found'];
        }

        $status = 'pending';
        if (in_array($transactionStatus, ['capture', 'settlement'])) {
            if ($fraudStatus === 'accept' || $transactionStatus === 'settlement') {
                $status = 'success';
            }
        } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
            $status = 'cancel';
        }

        $transaction->update(['status' => $status]);

        return [
            'status' => 'success',
            'transaction_status' => $status,
            'order_id' => $orderId,
        ];
    }

    public function getClientKey(): string
    {
        return $this->clientKey;
    }

    public function isProduction(): bool
    {
        return $this->isProduction;
    }

    protected function configureMidtrans(): void
    {
        MidtransConfig::$serverKey = $this->serverKey;
        MidtransConfig::$isProduction = $this->isProduction;
        MidtransConfig::$isSanitized = true;
        MidtransConfig::$is3ds = true;
    }
}