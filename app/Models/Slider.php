<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Slider extends Model
{
    protected $fillable = [
        'badge_icon', 'badge_text',
        'title_lead', 'title_accent', 'subtitle',
        'primary_button_text', 'primary_button_url',
        'secondary_button_text', 'secondary_button_url',
        'stats', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'stats'     => 'array',
        'is_active' => 'boolean',
    ];

    /* ❌ Removed: CACHE_KEY constant, booted() saved/deleted hooks */

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function getPrimaryUrlAttribute(): string
    {
        return $this->resolveUrl($this->primary_button_url, '/shop');
    }

    public function getSecondaryUrlAttribute(): string
    {
        return $this->resolveUrl($this->secondary_button_url, '/order/track');
    }

    protected function resolveUrl(?string $url, string $fallback): string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return url($fallback);
        }

        return Str::startsWith($url, ['http://', 'https://', '//', '#', 'mailto:', 'tel:'])
            ? $url
            : url($url);
    }
}
