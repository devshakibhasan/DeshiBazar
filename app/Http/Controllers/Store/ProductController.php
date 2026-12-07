<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\LostCustomer;
use App\Models\Product;
use App\Models\Review;
use App\Models\StockAlert;
use App\Support\BangladeshData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Catalog browsing, filtering, product details, and reviews controller.
 */
class ProductController extends Controller
{
    public function shop(Request $request): View
    {
        $categories = Category::withCount(['products' => fn ($q) => $q->visibleInCatalog()])
            ->orderBy('sort_order')
            ->get();

        $query = Product::with('category')->visibleInCatalog();

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('short_description', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%");
            });
        }

        if ($request->filled('category')) {
            $categorySlug = (string) $request->input('category');
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', (float) $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float) $request->input('max_price'));
        }

        if ($request->filled('badge')) {
            $query->where('badge', (string) $request->input('badge'));
        }

        match ($request->input('sort', 'latest')) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'popular' => $query->orderByDesc('views_count'),
            default => $query->latest(),
        };

        $products = $query->paginate(12)->withQueryString();

        return view('store.shop', compact('products', 'categories'));
    }

    public function show(string $slug): View
    {
        $product = Product::with([
            'category',
            'reviews' => fn ($q) => $q->where('is_approved', true)->latest(),
        ])->active()->where('slug', $slug)->firstOrFail();

        $product->increment('views_count');

        $recentIds = array_values(array_filter(
            array_map('intval', (array) session()->get('deshibazar_recently_viewed', [])),
            fn (int $id): bool => $id !== $product->id
        ));
        session()->put('deshibazar_recently_viewed', array_slice([$product->id, ...$recentIds], 0, 6));

        $recentlyViewed = $recentIds !== []
            ? Product::with('category')->visibleInCatalog()->whereIn('id', array_slice($recentIds, 0, 4))->get()
                ->sortBy(fn (Product $item) => array_search($item->id, $recentIds, true))
                ->values()
            : collect();

        $relatedProducts = Product::with('category')
            ->visibleInCatalog()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->take(4)
            ->get();

        return view('store.product', compact('product', 'relatedProducts', 'recentlyViewed'));
    }

    public function storeStockAlert(Request $request, Product $product): RedirectResponse
    {
        if ($product->stock > 0) {
            return back()->with('success', 'Good news! This product is currently in stock.');
        }

        $validated = $request->validate([
            'email' => ['nullable', 'required_without:phone', 'email', 'max:150'],
            'phone' => ['nullable', 'required_without:email', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
        ], [
            'phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g., 01712345678).',
        ]);

        $email = isset($validated['email']) ? trim((string) $validated['email']) : null;
        $phone = ! empty($validated['phone']) ? LostCustomer::normalizeBdPhone($validated['phone']) : null;

        $exists = StockAlert::where('product_id', $product->id)
            ->where('status', 'pending')
            ->where(function ($q) use ($email, $phone): void {
                if ($email) {
                    $q->orWhere('email', $email);
                }
                if ($phone) {
                    $q->orWhere('phone', $phone);
                }
            })
            ->exists();

        if (! $exists) {
            StockAlert::create([
                'product_id' => $product->id,
                'email' => $email ?: null,
                'phone' => $phone ?: null,
                'status' => 'pending',
            ]);
        }

        return back()->with('success', 'Subscribed! We will alert you as soon as '.$product->name.' is restocked.');
    }

    public function storeReview(Request $request, Product $product): RedirectResponse
    {
        if ($request->filled('website')) {
            return back()->with('success', 'Thank you! Your review has been submitted.');
        }

        $validated = $request->validate([
            'author_name' => ['required', 'string', 'max:100'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $autoApprove = Auth::check();

        Review::create([
            'product_id' => $product->id,
            'user_id' => Auth::id(),
            'author_name' => $validated['author_name'],
            'rating' => $validated['rating'],
            'comment' => $validated['comment'],
            'is_approved' => $autoApprove,
        ]);

        $message = $autoApprove
            ? 'Thank you! Your review has been published.'
            : 'Thank you! Your review has been submitted and is awaiting moderation.';

        return back()->with('success', $message);
    }

    /**
     * Live search autocomplete suggestions for the storefront header.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $term = trim((string) $request->input('q'));
        if (mb_strlen($term) < 2) {
            return response()->json(['items' => []]);
        }

        $items = Product::with('category')
            ->visibleInCatalog()
            ->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('short_description', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%");
            })
            ->orderByDesc('views_count')
            ->take(6)
            ->get()
            ->map(fn (Product $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'category' => $p->category->name ?? 'Product',
                'price' => BangladeshData::formatBdt($p->price),
                'image' => $p->imageUrl(),
                'url' => route('product.show', $p->slug),
            ])
            ->values()
            ->all();

        return response()->json(['items' => $items]);
    }
}
