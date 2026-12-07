<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Storefront product with pricing, discount calculation, multi-image gallery, and specs.
 */
#[Fillable([
    'category_id',
    'name',
    'slug',
    'sku',
    'short_description',
    'description',
    'price',
    'cost_price',
    'compare_price',
    'stock',
    'badge',
    'image',
    'gallery',
    'specs',
    'variants',
    'variant_prices',
    'custom_note_label',
    'is_featured',
    'is_active',
    'views_count',
])]

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    public const FALLBACK_IMAGE = '/images/products/earbuds.svg';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'compare_price' => 'decimal:2',
            'stock' => 'integer',
            'gallery' => 'array',
            'specs' => 'array',
            'variants' => 'array',
            'variant_prices' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'views_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockAlerts(): HasMany
    {
        return $this->hasMany(StockAlert::class);
    }

    public function inventoryLogs(): HasMany
    {
        return $this->hasMany(InventoryLog::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeVisibleInCatalog(Builder $query): Builder
    {
        $query->where('is_active', true);

        if (StoreSetting::bool('auto_hide_out_of_stock')) {
            $query->where('stock', '>', 0);
        }

        return $query;
    }

    public function discountPercent(): ?int
    {
        if (! $this->compare_price || (float) $this->compare_price <= (float) $this->price) {
            return null;
        }

        return (int) round((((float) $this->compare_price - (float) $this->price) / (float) $this->compare_price) * 100);
    }

    public static function isSafeImagePath(?string $path): bool
    {
        $clean = trim((string) $path);
        if ($clean === '') {
            return false;
        }

        if (str_starts_with($clean, 'https://') || str_starts_with($clean, 'http://')) {
            return filter_var($clean, FILTER_VALIDATE_URL) !== false;
        }

        return (str_starts_with($clean, '/images/') || str_starts_with($clean, '/storage/'))
            && ! str_contains($clean, '..');
    }

    public static function resolveImageUrl(?string $path): string
    {
        $clean = trim((string) $path);
        if (! self::isSafeImagePath($clean)) {
            $clean = self::FALLBACK_IMAGE;
        }

        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }

        if (function_exists('app') && app()->bound('url')) {
            return asset(ltrim($clean, '/'));
        }

        return '/'.ltrim($clean, '/');
    }

    public function imageUrl(): string
    {
        $paths = $this->rawGalleryPaths();

        return self::resolveImageUrl($paths[0] ?? self::FALLBACK_IMAGE);
    }

    /**
     * Return deduplicated raw storage/asset paths with cover image first.
     *
     * @return list<string>
     */
    public function rawGalleryPaths(): array
    {
        $items = [];

        if (! empty($this->image)) {
            $items[] = trim((string) $this->image);
        }

        if (is_array($this->gallery)) {
            foreach ($this->gallery as $item) {
                $path = trim((string) $item);
                if ($path !== '') {
                    $items[] = $path;
                }
            }
        }

        $unique = array_values(array_unique($items));

        return $unique !== [] ? $unique : [self::FALLBACK_IMAGE];
    }

    /**
     * Return resolved public URLs for all product images (cover + gallery).
     *
     * @return list<string>
     */
    public function galleryUrls(): array
    {
        return array_map(
            fn (string $path): string => self::resolveImageUrl($path),
            $this->rawGalleryPaths()
        );
    }

    /**
     * Build default selected variant label (e.g. "Size: M, Color: Black") if variants exist.
     */
    public function defaultVariantLabel(): ?string
    {
        if (! is_array($this->variants) || $this->variants === []) {
            return null;
        }

        $parts = [];
        foreach ($this->variants as $group => $options) {
            if (is_array($options) && $options !== []) {
                $parts[] = "{$group}: {$options[0]}";
            }
        }

        return $parts !== [] ? implode(', ', $parts) : null;
    }

    /**
     * Compute authoritative unit price after applying variant-level overrides or add-on deltas.
     */
    public function resolveUnitPrice(?string $variantLabel = null): float
    {
        $base = (float) $this->price;
        $rules = is_array($this->variant_prices) ? $this->variant_prices : [];
        if ($rules === []) {
            return round($base, 2);
        }

        $label = trim((string) ($variantLabel ?: $this->defaultVariantLabel()));
        if ($label === '') {
            return round($base, 2);
        }

        $override = null;
        $delta = 0.0;

        foreach (explode(',', $label) as $segment) {
            $segment = trim($segment);
            if ($segment === '') {
                continue;
            }

            $value = str_contains($segment, ':')
                ? trim(explode(':', $segment, 2)[1])
                : $segment;

            $matchedRule = $rules[$segment] ?? $rules[$value] ?? null;
            if ($matchedRule === null || $matchedRule === '') {
                continue;
            }

            $ruleStr = trim((string) $matchedRule);
            if (str_starts_with($ruleStr, '+') || str_starts_with($ruleStr, '-')) {
                $delta += (float) $ruleStr;
            } else {
                $numeric = (float) $ruleStr;
                if ($numeric > 0) {
                    $override = $numeric;
                }
            }
        }

        return round(max(1.0, ($override ?? $base) + $delta), 2);
    }

    /**
     * Determine normalized UI archetype for displaying category-appropriate product detail helpers.
     */
    public function categoryUiKind(): string
    {
        $haystack = strtolower(trim(($this->category->slug ?? '').' '.($this->category->name ?? '')));

        if (str_contains($haystack, 'footwear') || str_contains($haystack, 'shoe') || str_contains($haystack, 'leather')) {
            return str_contains(strtolower((string) $this->name), 'loafer') || str_contains(strtolower((string) $this->name), 'shoe')
                ? 'footwear'
                : 'fashion';
        }
        if (str_contains($haystack, 'fashion') || str_contains($haystack, 'jamdani') || str_contains($haystack, 'apparel')) {
            return 'fashion';
        }
        if (str_contains($haystack, 'electron') || str_contains($haystack, 'gadget') || str_contains($haystack, 'tech')) {
            return 'electronics';
        }
        if (str_contains($haystack, 'food') || str_contains($haystack, 'organic') || str_contains($haystack, 'grocery')) {
            return 'food';
        }
        if (str_contains($haystack, 'beauty') || str_contains($haystack, 'care') || str_contains($haystack, 'skin')) {
            return 'beauty';
        }
        if (str_contains($haystack, 'home') || str_contains($haystack, 'living') || str_contains($haystack, 'decor')) {
            return 'home';
        }

        return 'general';
    }



}
