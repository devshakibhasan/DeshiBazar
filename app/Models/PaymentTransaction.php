<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Payment, partial advance, COD courier settlement, and refund reversal transaction ledger entry.
 */
#[Fillable([
    'order_id',
    'order_number',
    'method',
    'type',
    'amount',
    'trx_id',
    'screenshot_path',
    'status',
    'notes',
    'verified_by',
    'verified_at',
])]
class PaymentTransaction extends Model
{
    public const TYPES = [
        'payment' => 'Full Payment',
        'advance' => 'Partial Advance',
        'cod_settlement' => 'COD Courier Settlement',
        'refund' => 'Refund Reversal',
    ];

    public const STATUSES = [
        'pending' => 'Pending Verification',
        'verified' => 'Verified',
        'rejected' => 'Rejected',
        'completed' => 'Completed',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
