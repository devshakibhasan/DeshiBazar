<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit entry recording stock level adjustments, restocks, orders, returns, and CSV bulk imports.
 */
#[Fillable([
    'product_id',
    'user_id',
    'actor_name',
    'previous_stock',
    'change_amount',
    'new_stock',
    'reason',
    'reference',
])]
class InventoryLog extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'previous_stock' => 'integer',
            'change_amount' => 'integer',
            'new_stock' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
