<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * High-converting single-product or multi-product promotional landing page.
 */
#[Fillable([
    'title',
    'slug',
    'mode',
    'product_ids',
    'badge_text',
    'headline',
    'subheadline',
    'cta_text',
    'theme_color',
    'hero_image',
    'video_url',
    'features',
    'countdown_ends_at',
    'show_checkout_form',
    'is_active',
    'views_count',
    'orders_count',
])]
class LandingPage extends Model
{
    public const THEMES = [
        'emerald' => [
            'label' => 'Deshi Emerald',
            'hero_bg' => 'from-emerald-950 via-emerald-900 to-teal-900',
            'accent_bg' => 'bg-amber-400 text-emerald-950 hover:bg-amber-300',
            'badge' => 'border-amber-400/40 bg-amber-400/15 text-amber-300',
            'primary_btn' => 'bg-emerald-800 hover:bg-emerald-700 text-white',
        ],
        'amber' => [
            'label' => 'Festive Amber & Gold',
            'hero_bg' => 'from-amber-950 via-orange-900 to-amber-800',
            'accent_bg' => 'bg-white text-amber-950 hover:bg-amber-100',
            'badge' => 'border-amber-300/40 bg-amber-300/20 text-amber-100',
            'primary_btn' => 'bg-amber-600 hover:bg-amber-500 text-white',
        ],
        'rose' => [
            'label' => 'Crimson Flash',
            'hero_bg' => 'from-rose-950 via-rose-900 to-pink-900',
            'accent_bg' => 'bg-amber-300 text-rose-950 hover:bg-amber-200',
            'badge' => 'border-rose-300/40 bg-rose-400/20 text-rose-100',
            'primary_btn' => 'bg-rose-700 hover:bg-rose-600 text-white',
        ],
        'slate' => [
            'label' => 'Midnight Tech Slate',
            'hero_bg' => 'from-slate-950 via-slate-900 to-zinc-800',
            'accent_bg' => 'bg-emerald-400 text-slate-950 hover:bg-emerald-300',
            'badge' => 'border-emerald-400/40 bg-emerald-400/15 text-emerald-300',
            'primary_btn' => 'bg-slate-900 hover:bg-emerald-800 text-white',
        ],
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'product_ids' => 'array',
            'features' => 'array',
            'countdown_ends_at' => 'datetime',
            'show_checkout_form' => 'boolean',
            'is_active' => 'boolean',
            'views_count' => 'integer',
            'orders_count' => 'integer',
        ];
    }

    /**
     * Resolve active products attached to this landing page in configured order.
     *
     * @return Collection<int, Product>
     */
    public function resolvedProducts(): Collection
    {
        $ids = array_values(array_unique(array_map('intval', (array) $this->product_ids)));
        if ($ids === []) {
            return new Collection;
        }

        $products = Product::with('category')
            ->active()
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $ordered = new Collection;
        foreach ($ids as $id) {
            if ($products->has($id)) {
                $ordered->push($products->get($id));
            }
        }

        return $ordered;
    }

    public function heroImageUrl(?Product $primaryProduct = null): string
    {
        if (! empty($this->hero_image)) {
            return Product::resolveImageUrl($this->hero_image);
        }

        if ($primaryProduct) {
            return $primaryProduct->imageUrl();
        }

        return Product::resolveImageUrl(Product::FALLBACK_IMAGE);
    }

    public function youtubeEmbedUrl(): ?string
    {
        if (empty($this->video_url)) {
            return null;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,15})~', $this->video_url, $m)) {
            return 'https://www.youtube.com/embed/'.$m[1];
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    public function themeConfig(): array
    {
        return self::THEMES[$this->theme_color] ?? self::THEMES['emerald'];
    }
}
