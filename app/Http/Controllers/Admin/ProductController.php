<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\VariantOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with('category')->latest();

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%");
            });
        }

        $products = $query->paginate(12)->withQueryString();

        return view('admin.products.index', compact('products'));
    }

    public function create(): View
    {
        $categories     = Category::orderBy('sort_order')->get();
        $variantOptions = VariantOption::with('category')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('admin.products.form', [
            'product'        => new Product(['is_active' => true, 'stock' => 20, 'views_count' => 0]),
            'categories'     => $categories,
            'variantOptions' => $variantOptions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);

        try {
            [$coverImage, $gallery] = $this->buildGalleryAndCover($request, $validated);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->withErrors(['gallery_files' => 'Image upload failed: '.$e->getMessage()]);
        }

        $slug = ! empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Str::slug($validated['name']);

        if ($slug === '' || Product::where('slug', $slug)->exists()) {
            $slug = ($slug ?: 'product').'-'.Str::lower(Str::random(4));
        }

        [$variants, $variantPrices] = $this->parseVariantsAndPrices($request->input('variants_text'));

        Product::create([
            'category_id'        => $validated['category_id'],
            'name'               => $validated['name'],
            'slug'               => $slug,
            'sku'                => strtoupper($validated['sku']),
            'short_description'  => $validated['short_description'] ?? null,
            'description'        => $validated['description'] ?? null,
            'price'              => $validated['price'],
            'cost_price'         => ($validated['cost_price'] ?? null) ?: null,
            'compare_price'      => ($validated['compare_price'] ?? null) ?: null,
            'stock'              => $validated['stock'],
            'badge'              => ($validated['badge'] ?? null) ?: null,
            'image'              => $coverImage,
            'gallery'            => $gallery,
            'specs'              => $this->parseSpecs($request->input('specs_text')),
            'variants'           => $variants,
            'variant_prices'     => $variantPrices !== [] ? $variantPrices : null,
            'custom_note_label'  => ($validated['custom_note_label'] ?? null) ?: null,
            'views_count'        => (int) ($validated['views_count'] ?? 0),
            'is_featured'        => $request->boolean('is_featured'),
            'is_active'          => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product published with '.count($gallery).' image(s).');
    }

    public function edit(Product $product): View
    {
        $categories     = Category::orderBy('sort_order')->get();
        $variantOptions = VariantOption::with('category')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('admin.products.form', compact('product', 'categories', 'variantOptions'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validateProduct($request, $product->id);

        try {
            [$coverImage, $gallery] = $this->buildGalleryAndCover($request, $validated, $product);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->withErrors(['gallery_files' => 'Image update failed: '.$e->getMessage()]);
        }

        $wasOutOfStock = (int) $product->stock <= 0;

        $slug = ! empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : $product->slug;

        if ($slug === '') {
            $slug = $product->slug;
        }

        [$variants, $variantPrices] = $this->parseVariantsAndPrices($request->input('variants_text'));

        $product->update([
            'category_id'        => $validated['category_id'],
            'name'               => $validated['name'],
            'slug'               => $slug,
            'sku'                => strtoupper($validated['sku']),
            'short_description'  => $validated['short_description'] ?? null,
            'description'        => $validated['description'] ?? null,
            'price'              => $validated['price'],
            'cost_price'         => ($validated['cost_price'] ?? null) ?: null,
            'compare_price'      => ($validated['compare_price'] ?? null) ?: null,
            'stock'              => $validated['stock'],
            'badge'              => ($validated['badge'] ?? null) ?: null,
            'image'              => $coverImage,
            'gallery'            => $gallery,
            'specs'              => $this->parseSpecs($request->input('specs_text')),
            'variants'           => $variants,
            'variant_prices'     => $variantPrices !== [] ? $variantPrices : null,
            'custom_note_label'  => ($validated['custom_note_label'] ?? null) ?: null,
            'views_count'        => (int) ($validated['views_count'] ?? $product->views_count),
            'is_featured'        => $request->boolean('is_featured'),
            'is_active'          => $request->boolean('is_active'),
        ]);

        $alertNote = '';
        if ($wasOutOfStock && (int) $validated['stock'] > 0 && method_exists($product, 'stockAlerts')) {
            $notifiedCount = $product->stockAlerts()
                ->where('status', 'pending')
                ->update(['status' => 'notified', 'notified_at' => now()]);

            if ($notifiedCount > 0) {
                $alertNote = " Marked {$notifiedCount} waiting stock alert(s) as notified.";
            }
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product updated ('.count($gallery).' gallery image(s)).'.$alertNote);
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return back()->with('success', 'Product deleted.');
    }

    public function toggleActive(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', "Product \"{$product->name}\" visibility updated.");
    }

    public function toggleFeatured(Product $product): RedirectResponse
    {
        $product->update(['is_featured' => ! $product->is_featured]);

        return back()->with('success', "Product \"{$product->name}\" featured status updated.");
    }

    private function validateProduct(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'category_id'        => ['required', 'exists:categories,id'],
            'name'               => ['required', 'string', 'max:180'],
            'slug'               => ['nullable', 'string', 'max:190', Rule::unique('products', 'slug')->ignore($ignoreId)],
            'sku'                => ['required', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($ignoreId)],
            'views_count'        => ['nullable', 'integer', 'min:0'],
            'short_description'  => ['nullable', 'string', 'max:280'],
            'description'        => ['nullable', 'string'],
            'price'              => ['required', 'numeric', 'min:1'],
            'cost_price'         => ['nullable', 'numeric', 'min:0'],
            'compare_price'      => ['nullable', 'numeric', 'min:0'],
            'stock'              => ['required', 'integer', 'min:0'],
            'badge'              => ['nullable', 'string', 'max:40'],
            'image_file'         => ['nullable', 'image', 'max:2048'],
            'image_url'          => ['nullable', 'string', 'max:255'],
            'gallery_files'      => ['nullable', 'array', 'max:12'],
            'gallery_files.*' => ['image', 'max:5120', 'mimes:jpg,jpeg,png,webp,gif'],
            'gallery_urls'       => ['nullable', 'string', 'max:3000'],
            'cover_image'        => ['nullable', 'string', 'max:255'],
            'new_cover_index'    => ['nullable', 'integer', 'min:0', 'max:11'],
            'remove_gallery'     => ['nullable', 'array'],
            'remove_gallery.*'   => ['string', 'max:255'],
            'custom_note_label'  => ['nullable', 'string', 'max:120'],
        ]);
    }

    /**
     * @return array{0: string, 1: list<string>}
     */
    private function buildGalleryAndCover(Request $request, array $validated, ?Product $existing = null): array
    {
        $removed = array_map('trim', (array) ($validated['remove_gallery'] ?? []));
        $gallery = [];

        if ($existing) {
            foreach ($existing->rawGalleryPaths() as $path) {
                if (! in_array($path, $removed, true)) {
                    $gallery[] = $path;
                } elseif (str_starts_with($path, '/storage/products/')) {
                    Storage::disk('public')->delete(Str::after($path, '/storage/'));
                }
            }
        }

        $newCover = null;

        if ($request->hasFile('image_file')) {
            $stored   = $request->file('image_file')->store('products', 'public');
            $newCover = '/storage/'.$stored;
            array_unshift($gallery, $newCover);
        } elseif (! empty($validated['image_url']) && Product::isSafeImagePath($validated['image_url'])) {
            $typedCover = trim((string) $validated['image_url']);

            if (! $existing || $typedCover !== $existing->image) {
                $newCover = $typedCover;
                array_unshift($gallery, $newCover);
            } elseif (! in_array($typedCover, $removed, true) && ! in_array($typedCover, $gallery, true)) {
                $gallery[] = $typedCover;
            }
        }

        $uploadedGalleryPaths = [];
        if ($request->hasFile('gallery_files')) {
            foreach ($request->file('gallery_files') as $file) {
                if ($file && $file->isValid()) {
                    $stored                = $file->store('products', 'public');
                    $path                  = '/storage/'.$stored;
                    $uploadedGalleryPaths[] = $path;
                    $gallery[]             = $path;
                }
            }
        }

        if (isset($validated['new_cover_index'], $uploadedGalleryPaths[(int) $validated['new_cover_index']])) {
            $newCover = $uploadedGalleryPaths[(int) $validated['new_cover_index']];
        }

        if (! empty($validated['gallery_urls'])) {
            foreach (preg_split('/\r\n|\r|\n/', trim((string) $validated['gallery_urls'])) as $line) {
                $url = trim($line);
                if (Product::isSafeImagePath($url)) {
                    $gallery[] = $url;
                }
            }
        }

        $gallery = array_values(array_unique(array_filter($gallery)));

        $selectedCover = trim((string) ($validated['cover_image'] ?? ''));

        if ($newCover !== null) {
            $cover = $newCover;
        } elseif ($selectedCover !== '' && in_array($selectedCover, $gallery, true)) {
            $cover = $selectedCover;
        } else {
            $cover = $gallery[0] ?? Product::FALLBACK_IMAGE;
        }

        if ($gallery === []) {
            $gallery = [$cover];
        } else {
            $gallery = array_values(array_unique(array_merge([$cover], $gallery)));
        }

        return [$cover, $gallery];
    }

    /**
     * @return array<string, string>
     */
    private function parseSpecs(?string $text): array
    {
        if (! $text) {
            return [];
        }

        $specs = [];
        foreach (preg_split('/\r\n|\r|\n/', trim($text)) as $line) {
            if (str_contains($line, ':')) {
                [$k, $v] = array_map('trim', explode(':', $line, 2));
                if ($k !== '' && $v !== '') {
                    $specs[$k] = $v;
                }
            }
        }

        return $specs;
    }

    /**
     * @return array{0: array<string, list<string>>, 1: array<string, string>}
     */
    private function parseVariantsAndPrices(?string $text): array
    {
        if (! $text) {
            return [[], []];
        }

        $variants = [];
        $prices   = [];

        foreach (preg_split('/\r\n|\r|\n/', trim($text)) as $line) {
            if (! str_contains($line, ':')) {
                continue;
            }

            [$group, $rawOpts] = array_map('trim', explode(':', $line, 2));
            if ($group === '') {
                continue;
            }

            $options = [];
            foreach (explode(',', $rawOpts) as $token) {
                $token = trim($token);
                if ($token === '') {
                    continue;
                }

                if (str_contains($token, '=')) {
                    [$optName, $optPrice] = array_map('trim', explode('=', $token, 2));
                    if ($optName !== '') {
                        $options[] = $optName;
                        if (preg_match('/^[+-]?\d+(?:\.\d+)?$/', $optPrice) === 1) {
                            $prices[$optName] = $optPrice;
                        }
                    }
                } else {
                    $options[] = $token;
                }
            }

            $options = array_values(array_unique($options));
            if ($options !== []) {
                $variants[$group] = $options;
            }
        }

        return [$variants, $prices];
    }
}
