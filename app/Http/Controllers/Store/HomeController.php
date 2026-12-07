<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Slider;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        /* Direct query — no cache, no unserialize issues */
        $sliders = Slider::active()->ordered()->get();

        $categories = Category::withCount(['products' => fn ($q) => $q->visibleInCatalog()])
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->take(6)
            ->get();

        $featuredProducts = Product::with('category')
            ->visibleInCatalog()
            ->where('is_featured', true)
            ->latest()
            ->take(8)
            ->get();

        $flashDeals = Product::with('category')
            ->visibleInCatalog()
            ->whereNotNull('compare_price')
            ->whereColumn('compare_price', '>', 'price')
            ->orderByDesc('views_count')
            ->take(4)
            ->get();

        $newArrivals = Product::with('category')
            ->visibleInCatalog()
            ->latest()
            ->take(4)
            ->get();

        return view('store.home', compact(
            'sliders', 'categories', 'featuredProducts', 'flashDeals', 'newArrivals'
        ));
    }
}
