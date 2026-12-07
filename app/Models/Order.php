<?php

namespace App\Models;

use App\Support\BangladeshData;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Customer order with Bangladesh shipping details, courier tracking, and payment verification status.
 */
#[Fillable([
    'order_number',
    'user_id',
    'customer_name',
    'customer_phone',
    'customer_email',
    'division',
    'district',
    'area',
    'shipping_address',
    'delivery_zone',
    'payment_method',
    'payment_trx_id',
    'payment_status',
    'order_status',
    'courier_name',
    'tracking_code',
    'subtotal',
    'discount_amount',
    'vat_amount',
    'vat_rate',
    'shipping_cost',
    'total',
    'paid_amount',
    'due_amount',
    'refunded_amount',
    'payment_screenshot',
    'gateway_session_id',
    'cod_reconciled',
    'cod_collected_amount',
    'cod_reconciled_at',
    'cod_settlement_ref',
    'courier_status',
    'courier_synced_at',
    'courier_api_response',
    'coupon_code',
    'notes',
    'admin_notes',
    'risk_score',
    'risk_level',
    'risk_flags',
    'fraud_status',
    'external_fraud_report',
    'external_fraud_checked_at',
])]
class Order extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'vat_rate' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'cod_reconciled' => 'boolean',
            'cod_collected_amount' => 'decimal:2',
            'cod_reconciled_at' => 'datetime',
            'courier_synced_at' => 'datetime',
            'courier_api_response' => 'array',
            'risk_score' => 'integer',
            'risk_flags' => 'array',
            'external_fraud_report' => 'array',
            'external_fraud_checked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function isRisky(): bool
    {
        return $this->fraud_status === 'flagged' && in_array($this->risk_level, ['medium', 'high'], true);
    }

    public function courierTrackingUrl(): ?string
    {
        return BangladeshData::courierTrackingUrl($this->courier_name, $this->tracking_code);
    }
}
