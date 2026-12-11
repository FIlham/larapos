<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class XenditService
{
    public function __construct(protected TransactionService $transactionService)
    {
    }

    /**
     * Buat Payment Request QRIS di Xendit dan simpan QR string ke transaksi.
     */
    public function createQrPayment(Transaction $transaction): Transaction
    {
        $payload = [
            'reference_id' => $transaction->invoice_number,
            'type' => 'PAY',
            'country' => 'ID',
            'currency' => 'IDR',
            'request_amount' => (int) round($transaction->total + $transaction->shipping_cost),
            'channel_code' => 'QRIS',
            'description' => 'Pesanan ' . $transaction->invoice_number,
            'metadata' => ['transaction_id' => $transaction->id],
        ];

        if ($transaction->customer_name) {
            $payload['customer'] = array_filter([
                'reference_id' => 'customer-' . $transaction->id . '-' . uniqid(),
                'type' => 'INDIVIDUAL',
                'individual_detail' => [
                    'given_names' => mb_substr(preg_replace('/[^A-Za-z0-9 ]/', '', $transaction->customer_name), 0, 50),
                ],
                'mobile_number' => $transaction->customer_phone,
            ]);
        }

        $response = $this->client()->post('/v3/payment_requests', $payload)->throw()->json();

        $qrString = data_get($response, 'payment_method.qr_code.channel_properties.qr_string')
            ?? data_get(collect($response['actions'] ?? [])->firstWhere('descriptor', 'QR_STRING'), 'value')
            ?? null;

        throw_if(!$qrString, new \RuntimeException('QR string tidak ditemukan pada respons Xendit.'));

        $expiresAt = data_get($response, 'channel_properties.expires_at')
            ?? data_get($response, 'payment_method.qr_code.channel_properties.expires_at');

        $transaction->update([
            'xendit_payment_request_id' => $response['payment_request_id'] ?? $response['id'] ?? null,
            'xendit_qr_string' => $qrString,
            'xendit_expires_at' => $expiresAt ? Carbon::parse($expiresAt) : null,
        ]);

        return $transaction->fresh();
    }

    /**
     * Cek status pembayaran langsung ke Xendit lalu sinkronkan ke transaksi.
     * Mengembalikan status terbaru: pending, success, atau cancel.
     */
    public function syncPaymentStatus(Transaction $transaction): string
    {
        if (!$transaction->xendit_payment_request_id) {
            return $transaction->status;
        }

        $response = $this->client()
            ->get('/v3/payment_requests/' . $transaction->xendit_payment_request_id)
            ->throw()
            ->json();

        $status = $this->mapStatus($response['status'] ?? '');

        if ($status !== 'pending') {
            $this->transactionService->updateTransactionStatus($transaction->id, $status);
        }

        return $status;
    }

    /**
     * Proses payload webhook Xendit. Mengembalikan transaksi yang terdampak, atau null.
     */
    public function handleNotification(array $payload): ?Transaction
    {
        $data = $payload['data'] ?? $payload;

        $referenceId = $data['reference_id'] ?? $data['external_id'] ?? null;
        $requestId = $data['payment_request_id'] ?? $data['id'] ?? null;

        $transaction = Transaction::query()
            ->when($referenceId, fn ($q) => $q->orWhere('invoice_number', $referenceId))
            ->when($requestId, fn ($q) => $q->orWhere('xendit_payment_request_id', $requestId))
            ->first();

        if (!$transaction) {
            return null;
        }

        $event = $payload['event'] ?? '';
        $status = $this->mapStatus($data['status'] ?? '', $event);

        if ($status !== 'pending') {
            $this->transactionService->updateTransactionStatus($transaction->id, $status);
        }

        return $transaction->fresh();
    }

    public function verifyCallbackToken(?string $token): bool
    {
        $expected = (string) config('xendit.callback_token');

        return $expected !== '' && is_string($token) && hash_equals($expected, $token);
    }

    protected function mapStatus(string $xenditStatus, string $event = ''): string
    {
        $status = strtoupper($xenditStatus);

        if ($event === 'payment_succeeded' || in_array($status, ['SUCCEEDED', 'COMPLETED', 'PAID'])) {
            return 'success';
        }

        if ($event === 'payment_failed' || in_array($status, ['FAILED', 'EXPIRED', 'CANCELLED'])) {
            return 'cancel';
        }

        return 'pending';
    }

    protected function client(): PendingRequest
    {
        $secretKey = (string) config('xendit.secret_key');

        throw_if($secretKey === '', new \RuntimeException('XENDIT_SECRET_KEY belum diatur di .env.'));

        return Http::baseUrl(rtrim((string) config('xendit.base_url'), '/'))
            ->withBasicAuth($secretKey, '')
            ->withHeaders(['api-version' => '2024-11-11'])
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }
}
