<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'invoice_number', 'user_id', 'subtotal', 'discount', 'total',
    'payment_method', 'status', 'delivery_method', 'shipping_cost',
    'customer_name', 'customer_phone', 'customer_address', 'customer_note',
    'latitude', 'longitude', 'snap_token', 'midtrans_order_id',
    'xendit_payment_request_id', 'xendit_qr_string', 'xendit_expires_at'
])]
class Transaction extends Model
{
    use HasFactory;

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'xendit_expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isSuccess(): bool
    {
        return $this->status === 'success';
    }

    public function isCancel(): bool
    {
        return $this->status === 'cancel';
    }

    public function isDelivery(): bool
    {
        return $this->delivery_method === 'diantar';
    }

    public function isPickup(): bool
    {
        return $this->delivery_method === 'diambil';
    }

    public function getFinalTotalAttribute(): float
    {
        return (float) $this->total + (float) $this->shipping_cost;
    }
}
