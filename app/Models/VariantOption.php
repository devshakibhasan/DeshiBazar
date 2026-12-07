<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Reusable database-managed product variant option group template (e.g., Size, Color, Pack Weight, Strap Type).
 */
#[Fillable([
    'category_id',
    'name',
    'group_label',
    'values',
    'price_rules',
    'custom_note_label',
    'sort_order',
    'is_active',
])]
class VariantOption extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'values' => 'array',
            'price_rules' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Format option values with optional "=Price" rules for display and textarea serialization.
     */
    public function formattedValuesString(): string
    {
        $rules = is_array($this->price_rules) ? $this->price_rules : [];

        return collect($this->values ?? [])->map(function (string $val) use ($rules): string {
            $rule = $rules[$val] ?? null;

            return $rule !== null && $rule !== '' ? "{$val}={$rule}" : $val;
        })->implode(', ');
    }
}
