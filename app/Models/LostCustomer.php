<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Abandoned checkout customer lead captured automatically when an 11-digit BD mobile number is entered.
 */
#[Fillable([
    'session_id',
    'customer_phone',
    'customer_name',
    'customer_email',
    'district',
    'area',
    'shipping_address',
    'delivery_zone',
    'payment_method',
    'cart_items',
    'cart_total',
    'status',
    'converted_order_id',
    'admin_notes',
    'ip_address',
    'last_activity_at',
])]
class LostCustomer extends Model
{
    public const STATUSES = [
        'new' => 'New Lead',
        'contacted' => 'Contacted',
        'recovered' => 'Recovered',
        'dismissed' => 'Dismissed',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cart_items' => 'array',
            'cart_total' => 'decimal:2',
            'last_activity_at' => 'datetime',
        ];
    }

    public function convertedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'converted_order_id');
    }

    /**
     * Normalize a Bangladeshi mobile input into a canonical 11-digit 01XXXXXXXXX string, or null if invalid.
     */
    public static function normalizeBdPhone(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);
        if (! $digits) {
            return null;
        }

        if (str_starts_with($digits, '8801') && strlen($digits) === 13) {
            $digits = substr($digits, 2);
        }

        if (preg_match('/^01[3-9]\d{8}$/', $digits) === 1) {
            return $digits;
        }

        return null;
    }
}
