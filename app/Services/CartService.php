<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Support\BangladeshData;
use Illuminate\Support\Collection;

/**
 * Session-backed shopping cart service with variant support, coupons, and Bangladesh shipping calculation.
 */
class CartService
{
    private const SESSION_KEY = 'deshibazar_cart';

    private const COUPON_KEY = 'deshibazar_coupon';

    /**
     * Build a deterministic cart key from product ID, optional variant label, and optional custom note.
     */
    public static function makeKey(int $productId, ?string $variant = null, ?string $customNote = null): string
    {
        $cleanVariant = trim((string) $variant);
        $cleanNote = trim((string) $customNote);

        if ($cleanVariant === '' && $cleanNote === '') {
            return (string) $productId;
        }

        $hashInput = $cleanNote !== '' ? $cleanVariant.'||'.$cleanNote : $cleanVariant;

        return $productId.'::'.md5($hashInput);
    }

    /**
     * Retrieve raw normalized cart entries keyed by cart key.
     *
     * @return array<string, array{product_id: int, quantity: int, variant: ?string, custom_note: ?string}>
     */
    public function raw(): array
    {
        $stored = session()->get(self::SESSION_KEY, []);
        $normalized = [];

        foreach ($stored as $key => $entry) {
            if (is_array($entry)) {
                $pid = (int) ($entry['product_id'] ?? $key);
                $qty = (int) ($entry['quantity'] ?? 0);
                $variant = isset($entry['variant']) && trim((string) $entry['variant']) !== ''
                    ? trim((string) $entry['variant'])
                    : null;
                $customNote = isset($entry['custom_note']) && trim((string) $entry['custom_note']) !== ''
                    ? trim((string) $entry['custom_note'])
                    : null;
            } else {
                $pid = (int) $key;
                $qty = (int) $entry;
                $variant = null;
                $customNote = null;
            }

            if ($pid > 0 && $qty > 0) {
                $normKey = self::makeKey($pid, $variant, $customNote);
                $normalized[$normKey] = [
                    'product_id' => $pid,
                    'quantity' => $qty,
                    'variant' => $variant,
                    'custom_note' => $customNote,
                ];
            }
        }

        return $normalized;
    }

    /**
     * Add a product quantity (with optional variant & custom note) to the session cart, capped by available stock.
     */
    public function add(Product $product, int $quantity = 1, ?string $variant = null, ?string $customNote = null): void
    {
        $cart = $this->raw();
        $cleanVariant = trim((string) $variant) ?: $product->defaultVariantLabel();
        $cleanNote = trim((string) $customNote) ?: null;
        $key = self::makeKey($product->id, $cleanVariant, $cleanNote);

        $current = $cart[$key]['quantity'] ?? 0;
        $next = min($product->stock, max(1, $current + $quantity));

        if ($next > 0) {
            $cart[$key] = [
                'product_id' => $product->id,
                'quantity' => $next,
                'variant' => $cleanVariant,
                'custom_note' => $cleanNote,
            ];
            session()->put(self::SESSION_KEY, $cart);
        }
    }

    /**
     * Update exact quantity for a cart item (by cart_key or product_id) or remove it if quantity <= 0.
     */
    public function update(string|int $identifier, int $quantity): void
    {
        $cart = $this->raw();
        $key = $this->resolveExistingKey($cart, (string) $identifier);

        if (! $key) {
            return;
        }

        if ($quantity <= 0) {
            unset($cart[$key]);
        } else {
            $product = Product::active()->find($cart[$key]['product_id']);
            if ($product && $product->stock > 0) {
                $cart[$key]['quantity'] = min($product->stock, $quantity);
            } else {
                unset($cart[$key]);
            }
        }

        session()->put(self::SESSION_KEY, $cart);
    }

    /**
     * Remove a cart line by cart_key or product_id.
     */
    public function remove(string|int $identifier): void
    {
        $cart = $this->raw();
        $key = $this->resolveExistingKey($cart, (string) $identifier);
        if ($key) {
            unset($cart[$key]);
            session()->put(self::SESSION_KEY, $cart);
        }
    }

    /**
     * Clear cart items and applied coupon.
     */
    public function clear(): void
    {
        session()->forget([self::SESSION_KEY, self::COUPON_KEY]);
    }

    /**
     * Apply a coupon code to the current session if valid.
     *
     * @return array{ok: bool, message: string}
     */
    public function applyCoupon(string $code): array
    {
        $normalized = strtoupper(trim($code));
        $coupon = Coupon::where('code', $normalized)->first();

        if (! $coupon || ! $coupon->is_active) {
            return ['ok' => false, 'message' => 'Invalid or inactive promo code.'];
        }

        if ($coupon->expires_at && $coupon->expires_at->isPast()) {
            return ['ok' => false, 'message' => 'This promo code has expired.'];
        }

        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            return ['ok' => false, 'message' => 'This promo code has reached its usage limit.'];
        }

        $summary = $this->summary();
        if ($summary['subtotal'] < (float) $coupon->min_order) {
            return [
                'ok' => false,
                'message' => 'Minimum order of '.BangladeshData::formatBdt($coupon->min_order).' required for this code.',
            ];
        }

        session()->put(self::COUPON_KEY, $coupon->code);

        return ['ok' => true, 'message' => "Promo code {$coupon->code} applied!"];
    }

    public function removeCoupon(): void
    {
        session()->forget(self::COUPON_KEY);
    }

    /**
     * Build hydrated cart items, subtotal, discount, shipping, and grand total.
     *
     * @return array{
     *   items: Collection<int, array{cart_key: string, product: Product, variant: ?string, quantity: int, unit_price: float, line_total: float}>,
     *   count: int,
     *   subtotal: float,
     *   discount: float,
     *   coupon_code: ?string,
     *   shipping: float,
     *   total: float
     * }
     */
    public function summary(string $deliveryZone = 'inside_dhaka'): array
    {
        $raw = $this->raw();

        if (empty($raw)) {
            return [
                'items' => collect(),
                'count' => 0,
                'subtotal' => 0.0,
                'discount' => 0.0,
                'vat_rate' => 0.0,
                'vat_amount' => 0.0,
                'coupon_code' => null,
                'shipping' => 0.0,
                'total' => 0.0,
            ];
        }

        $productIds = array_values(array_unique(array_column($raw, 'product_id')));

        $products = Product::with('category')
            ->active()
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $items = collect();
        $subtotal = 0.0;
        $count = 0;

        foreach ($raw as $cartKey => $entry) {
            $product = $products->get($entry['product_id']);
            if (! $product || $product->stock < 1) {
                continue;
            }

            $quantity = min($entry['quantity'], $product->stock);
            $unitPrice = $product->resolveUnitPrice($entry['variant']);
            $lineTotal = round($unitPrice * $quantity, 2);

            $items->push([
                'cart_key' => $cartKey,
                'product' => $product,
                'variant' => $entry['variant'],
                'custom_note' => $entry['custom_note'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ]);

            $subtotal += $lineTotal;
            $count += $quantity;
        }

        $discount = 0.0;
        $couponCode = session()->get(self::COUPON_KEY);

        if ($couponCode && $subtotal > 0) {
            $coupon = Coupon::where('code', $couponCode)->first();
            if ($coupon && $coupon->isValidForSubtotal($subtotal)) {
                $discount = $coupon->calculateDiscount($subtotal);
            } else {
                $couponCode = null;
                session()->forget(self::COUPON_KEY);
            }
        }

        $vatRate = StoreSetting::bool('vat_enabled') ? max(0.0, StoreSetting::floatVal('vat_rate', 0.0)) : 0.0;
        $taxable = max(0.0, $subtotal - $discount);
        $vatAmount = $vatRate > 0 ? round($taxable * ($vatRate / 100), 2) : 0.0;
        $shipping = $subtotal > 0 ? BangladeshData::calculateShipping($deliveryZone, $subtotal) : 0.0;
        $total = max(0.0, round($taxable + $vatAmount + $shipping, 2));

        return [
            'items' => $items,
            'count' => $count,
            'subtotal' => round($subtotal, 2),
            'discount' => $discount,
            'vat_rate' => $vatRate,
            'vat_amount' => $vatAmount,
            'coupon_code' => $couponCode,
            'shipping' => $shipping,
            'total' => $total,
        ];
    }

    /**
     * @param  array<string, array{product_id: int, quantity: int, variant: ?string}>  $cart
     */
    private function resolveExistingKey(array $cart, string $identifier): ?string
    {
        if (isset($cart[$identifier])) {
            return $identifier;
        }

        foreach ($cart as $k => $entry) {
            if ((string) $entry['product_id'] === $identifier) {
                return $k;
            }
        }

        return null;
    }
}
