<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin category full CRUD controller supporting image uploads, custom slugs, and featured toggle.
 */
class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = Category::withCount('products')->orderBy('sort_order')->orderBy('name');

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('slug', 'like', "%{$term}%");
            });
        }

        $categories = $query->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:160', 'unique:categories,slug'],
            'icon' => ['nullable', 'string', 'max:20'],
            'image_file' => ['nullable', 'image', 'max:2048'],
            'image_url' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        $slug = ! empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : $this->uniqueSlug($validated['name']);
        if ($slug === '' || Category::where('slug', $slug)->exists()) {
            $slug = $this->uniqueSlug($validated['name']);
        }

        Category::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'icon' => $validated['icon'] ?: '🛍️',
            'image' => $this->resolveCategoryImage($request, $validated),
            'description' => $validated['description'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        return back()->with('success', 'Category created successfully.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:160', Rule::unique('categories', 'slug')->ignore($category->id)],
            'icon' => ['nullable', 'string', 'max:20'],
            'image_file' => ['nullable', 'image', 'max:2048'],
            'image_url' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['slug'])) {
            $slug = Str::slug($validated['slug']) ?: $category->slug;
        } elseif ($validated['name'] !== $category->name) {
            $slug = $this->uniqueSlug($validated['name'], $category->id);
        } else {
            $slug = $category->slug;
        }

        $category->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'icon' => $validated['icon'] ?: '🛍️',
            'image' => $this->resolveCategoryImage($request, $validated, $category->image),
            'description' => $validated['description'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        return back()->with('success', "Category \"{$category->name}\" updated.");
    }

    public function toggleFeatured(Category $category): RedirectResponse
    {
        $category->update(['is_featured' => ! $category->is_featured]);

        return back()->with('success', "Category \"{$category->name}\" homepage status updated.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();

        return back()->with('success', "Category \"{$name}\" deleted.");
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveCategoryImage(Request $request, array $validated, ?string $existing = null): ?string
    {
        if ($request->hasFile('image_file')) {
            $stored = $request->file('image_file')->store('categories', 'public');

            return '/storage/'.$stored;
        }

        $url = trim((string) ($validated['image_url'] ?? ''));
        if ($url !== '' && Product::isSafeImagePath($url)) {
            return $url;
        }

        return $existing;
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $query = Category::where('slug', $base);
        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists() ? $base.'-'.Str::lower(Str::random(4)) : $base;
    }
}
