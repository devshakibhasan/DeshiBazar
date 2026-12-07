<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Customer refund or exchange return request with approval workflow and optional restocking.
 */
#[Fillable([
    'rma_number',
    'order_id',
    'order_item_id',
    'product_id',
    'user_id',
    'customer_name',
    'customer_phone',
    'request_type',
    'reason',
    'details',
    'refund_amount',
    'status',
    'restock_on_complete',
    'restocked_at',
    'admin_note',
    'processed_by',
])]
class ReturnRequest extends Model
{
    public const REASONS = [
        'wrong_size' => 'Wrong Size / Fit Issue',
        'defective' => 'Defective / Damaged Item',
        'wrong_item' => 'Wrong Product Delivered',
        'quality_mismatch' => 'Quality Not as Expected',
        'changed_mind' => 'Customer Changed Mind',
        'other' => 'Other Reason',
    ];

    public const STATUSES = [
        'pending' => 'Pending Review',
        'approved' => 'Approved (Awaiting Return)',
        'rejected' => 'Rejected',
        'completed' => 'Completed (Refunded / Exchanged)',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'refund_amount' => 'decimal:2',
            'restock_on_complete' => 'boolean',
            'restocked_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
