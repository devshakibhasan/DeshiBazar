<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\CartService;
use App\Support\BangladeshData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Shopping cart controller supporting variants, full-page auto-update, and AJAX drawer operations.
 */
class CartController extends Controller
{
    public function __construct(public CartService $cart) {}

    public function index(): View
    {
        $summary = $this->cart->summary();

        return view('store.cart', compact('summary'));
    }

    public function add(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'variant' => ['nullable', 'string', 'max:180'],
            'custom_note' => ['nullable', 'string', 'max:250'],
        ]);

        $product = Product::active()->findOrFail($validated['product_id']);

        if ($product->stock < 1) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Sorry, this item is currently out of stock.'], 422);
            }

            return back()->with('error', 'Sorry, this item is currently out of stock.');
        }

        $qty = (int) ($validated['quantity'] ?? 1);
        $variant = $validated['variant'] ?? null;
        $customNote = $validated['custom_note'] ?? null;
        $this->cart->add($product, $qty, $variant, $customNote);

        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout.index');
        }

        if ($request->expectsJson()) {
            return response()->json($this->drawerPayload("{$product->name} added to your cart!"));
        }

        return back()->with('success', "{$product->name} added to your cart!");
    }

    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'cart_key' => ['nullable', 'string', 'max:80'],
            'product_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $identifier = $validated['cart_key'] ?? $validated['product_id'] ?? null;
        if ($identifier !== null) {
            $this->cart->update($identifier, (int) $validated['quantity']);
        }

        if ($request->expectsJson()) {
            return response()->json($this->drawerPayload('Cart updated.'));
        }

        return back()->with('success', 'Cart updated.');
    }

    public function remove(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'cart_key' => ['nullable', 'string', 'max:80'],
            'product_id' => ['nullable', 'integer'],
        ]);

        $identifier = $validated['cart_key'] ?? $validated['product_id'] ?? null;
        if ($identifier !== null) {
            $this->cart->remove($identifier);
        }

        if ($request->expectsJson()) {
            return response()->json($this->drawerPayload('Item removed from cart.'));
        }

        return back()->with('success', 'Item removed from cart.');
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40'],
        ]);

        $result = $this->cart->applyCoupon($validated['code']);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function removeCoupon(): RedirectResponse
    {
        $this->cart->removeCoupon();

        return back()->with('success', 'Promo code removed.');
    }

    public function drawer(): JsonResponse
    {
        return response()->json($this->drawerPayload());
    }

    /**
     * Format the cart state for AJAX drawer and cart-page rendering.
     *
     * @return array<string, mixed>
     */
    private function drawerPayload(string $message = ''): array
    {
        $summary = $this->cart->summary();

        return [
            'ok' => true,
            'message' => $message,
            'count' => $summary['count'],
            'subtotal' => $summary['subtotal'],
            'subtotal_formatted' => BangladeshData::formatBdt($summary['subtotal']),
            'discount' => $summary['discount'],
            'discount_formatted' => BangladeshData::formatBdt($summary['discount']),
            'coupon_code' => $summary['coupon_code'],
            'shipping' => $summary['shipping'],
            'shipping_formatted' => $summary['shipping'] > 0 ? BangladeshData::formatBdt($summary['shipping']) : 'FREE',
            'total' => $summary['total'],
            'total_formatted' => BangladeshData::formatBdt($summary['total']),
            'items' => $summary['items']->map(fn (array $row): array => [
                'cart_key' => $row['cart_key'],
                'id' => $row['product']->id,
                'name' => $row['product']->name,
                'variant' => $row['variant'],
                'custom_note' => $row['custom_note'],
                'slug' => $row['product']->slug,
                'url' => route('product.show', $row['product']->slug),
                'image' => $row['product']->imageUrl(),
                'quantity' => $row['quantity'],
                'stock' => $row['product']->stock,
                'unit_price_formatted' => BangladeshData::formatBdt($row['unit_price']),
                'line_total_formatted' => BangladeshData::formatBdt($row['line_total']),
            ])->values()->all(),
        ];
    }
}
