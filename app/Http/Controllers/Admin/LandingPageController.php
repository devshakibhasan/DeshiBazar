<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin Landing Page Creator supporting single-product and multi-product campaigns.
 */
class LandingPageController extends Controller
{
    public function index(Request $request): View
    {
        $query = LandingPage::latest();

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('title', 'like', "%{$term}%")
                    ->orWhere('slug', 'like', "%{$term}%")
                    ->orWhere('headline', 'like', "%{$term}%");
            });
        }

        if ($request->filled('mode')) {
            $query->where('mode', (string) $request->input('mode'));
        }

        $landingPages = $query->paginate(12)->withQueryString();

        return view('admin.landing-pages.index', compact('landingPages'));
    }

    public function create(): View
    {
        $products = Product::with('category')->active()->orderBy('name')->get();
        $themes = LandingPage::THEMES;

        return view('admin.landing-pages.form', [
            'landingPage' => new LandingPage([
                'mode' => 'single',
                'theme_color' => 'emerald',
                'cta_text' => 'Order Now (Cash on Delivery)',
                'show_checkout_form' => true,
                'is_active' => true,
            ]),
            'products' => $products,
            'themes' => $themes,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateLandingPage($request);
        $productIds = $this->resolveProductIds($request, $validated['mode']);

        $slug = ! empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Str::slug($validated['title']);

        if (LandingPage::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $heroImage = (! empty($validated['hero_image_url']) && Product::isSafeImagePath($validated['hero_image_url']))
            ? trim((string) $validated['hero_image_url'])
            : null;
        if ($request->hasFile('hero_image_file')) {
            $stored = $request->file('hero_image_file')->store('landing-pages', 'public');
            $heroImage = '/storage/'.$stored;
        }

        LandingPage::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'mode' => $validated['mode'],
            'product_ids' => $productIds,
            'badge_text' => $validated['badge_text'] ?? null,
            'headline' => $validated['headline'],
            'subheadline' => $validated['subheadline'] ?? null,
            'cta_text' => ($validated['cta_text'] ?? null) ?: 'Order Now (COD)',
            'theme_color' => $validated['theme_color'],
            'hero_image' => $heroImage ?: null,
            'video_url' => $validated['video_url'] ?? null,
            'features' => $this->parseFeatures($request->input('features_text')),
            'countdown_ends_at' => $validated['countdown_ends_at'] ?? null,
            'show_checkout_form' => $request->boolean('show_checkout_form'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.landing-pages.index')->with('success', 'Landing page created successfully.');
    }

    public function edit(LandingPage $landingPage): View
    {
        $products = Product::with('category')->active()->orderBy('name')->get();
        $themes = LandingPage::THEMES;

        return view('admin.landing-pages.form', compact('landingPage', 'products', 'themes'));
    }

    public function update(Request $request, LandingPage $landingPage): RedirectResponse
    {
        $validated = $this->validateLandingPage($request, $landingPage->id);
        $productIds = $this->resolveProductIds($request, $validated['mode']);

        $slug = ! empty($validated['slug']) ? Str::slug($validated['slug']) : $landingPage->slug;

        $heroImage = $landingPage->hero_image;
        if ($request->boolean('remove_hero_image')) {
            if ($heroImage && str_starts_with($heroImage, '/storage/landing-pages/')) {
                Storage::disk('public')->delete(Str::after($heroImage, '/storage/'));
            }
            $heroImage = null;
        }

        if ($request->hasFile('hero_image_file')) {
            $stored = $request->file('hero_image_file')->store('landing-pages', 'public');
            $heroImage = '/storage/'.$stored;
        } elseif ($request->filled('hero_image_url') && Product::isSafeImagePath($request->input('hero_image_url'))) {
            $heroImage = trim((string) $request->input('hero_image_url'));
        }

        $landingPage->update([
            'title' => $validated['title'],
            'slug' => $slug,
            'mode' => $validated['mode'],
            'product_ids' => $productIds,
            'badge_text' => $validated['badge_text'] ?? null,
            'headline' => $validated['headline'],
            'subheadline' => $validated['subheadline'] ?? null,
            'cta_text' => ($validated['cta_text'] ?? null) ?: 'Order Now (COD)',
            'theme_color' => $validated['theme_color'],
            'hero_image' => $heroImage,
            'video_url' => $validated['video_url'] ?? null,
            'features' => $this->parseFeatures($request->input('features_text')),
            'countdown_ends_at' => $validated['countdown_ends_at'] ?? null,
            'show_checkout_form' => $request->boolean('show_checkout_form'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.landing-pages.index')->with('success', "Landing page \"{$landingPage->title}\" updated.");
    }

    public function toggle(LandingPage $landingPage): RedirectResponse
    {
        $landingPage->update(['is_active' => ! $landingPage->is_active]);

        return back()->with('success', "Landing page \"{$landingPage->title}\" status updated.");
    }

    public function destroy(LandingPage $landingPage): RedirectResponse
    {
        $title = $landingPage->title;
        if ($landingPage->hero_image && str_starts_with($landingPage->hero_image, '/storage/landing-pages/')) {
            Storage::disk('public')->delete(Str::after($landingPage->hero_image, '/storage/'));
        }
        $landingPage->delete();

        return back()->with('success', "Landing page \"{$title}\" deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateLandingPage(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:190', Rule::unique('landing_pages', 'slug')->ignore($ignoreId)],
            'mode' => ['required', Rule::in(['single', 'multi'])],
            'single_product_id' => [Rule::requiredIf(fn (): bool => $request->input('mode') === 'single'), 'nullable', 'exists:products,id'],
            'multi_product_ids' => [Rule::requiredIf(fn (): bool => $request->input('mode') === 'multi'), 'nullable', 'array', 'min:1'],
            'multi_product_ids.*' => ['integer', 'exists:products,id'],
            'badge_text' => ['nullable', 'string', 'max:100'],
            'headline' => ['required', 'string', 'max:220'],
            'subheadline' => ['nullable', 'string', 'max:1000'],
            'cta_text' => ['nullable', 'string', 'max:80'],
            'theme_color' => ['required', Rule::in(array_keys(LandingPage::THEMES))],
            'hero_image_file' => ['nullable', 'image', 'max:2048'],
            'hero_image_url' => ['nullable', 'string', 'max:255'],
            'video_url' => ['nullable', 'url', 'max:255'],
            'countdown_ends_at' => ['nullable', 'date'],
        ], [
            'single_product_id.required' => 'Please select a product for your One-Product Landing Page.',
            'multi_product_ids.required' => 'Please select at least one product for your Multiple-Product Landing Page.',
        ]);
    }

    /**
     * @return list<int>
     */
    private function resolveProductIds(Request $request, string $mode): array
    {
        if ($mode === 'single') {
            $id = (int) $request->input('single_product_id');

            return $id > 0 ? [$id] : [];
        }

        return array_values(array_unique(array_filter(array_map('intval', (array) $request->input('multi_product_ids', [])))));
    }

    /**
     * @return list<string>
     */
    private function parseFeatures(?string $text): array
    {
        if (! $text) {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text))));
    }
}
