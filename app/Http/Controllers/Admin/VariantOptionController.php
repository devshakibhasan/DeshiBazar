<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\VariantOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin CRUD controller for reusable database product variant option groups.
 */
class VariantOptionController extends Controller
{
    public function index(Request $request): View
    {
        $query = VariantOption::with('category')->orderBy('sort_order')->orderBy('name');

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('group_label', 'like', "%{$term}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        }

        $options = $query->get();
        $categories = Category::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.options.index', compact('options', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateOption($request);
        [$values, $priceRules] = $this->parseValuesAndRules($validated['values_text']);

        VariantOption::create([
            'category_id' => ($validated['category_id'] ?? null) ?: null,
            'name' => $validated['name'],
            'group_label' => $validated['group_label'],
            'values' => $values,
            'price_rules' => $priceRules !== [] ? $priceRules : null,
            'custom_note_label' => ($validated['custom_note_label'] ?? null) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Variant option \"{$validated['name']}\" created.");
    }

    public function update(Request $request, VariantOption $variantOption): RedirectResponse
    {
        $validated = $this->validateOption($request);
        [$values, $priceRules] = $this->parseValuesAndRules($validated['values_text']);

        $variantOption->update([
            'category_id' => ($validated['category_id'] ?? null) ?: null,
            'name' => $validated['name'],
            'group_label' => $validated['group_label'],
            'values' => $values,
            'price_rules' => $priceRules !== [] ? $priceRules : null,
            'custom_note_label' => ($validated['custom_note_label'] ?? null) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Variant option \"{$variantOption->name}\" updated.");
    }

    public function toggle(VariantOption $variantOption): RedirectResponse
    {
        $variantOption->update(['is_active' => ! $variantOption->is_active]);

        return back()->with('success', "Variant option \"{$variantOption->name}\" status updated.");
    }

    public function destroy(VariantOption $variantOption): RedirectResponse
    {
        $name = $variantOption->name;
        $variantOption->delete();

        return back()->with('success', "Variant option \"{$name}\" deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateOption(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'group_label' => ['required', 'string', 'max:80'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'values_text' => ['required', 'string', 'max:2000'],
            'custom_note_label' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    /**
     * Parse comma-separated option values with optional "=Price" or "=+Delta" modifiers.
     *
     * @return array{0: list<string>, 1: array<string, string>}
     */
    private function parseValuesAndRules(string $text): array
    {
        $values = [];
        $rules = [];

        foreach (preg_split('/[,\r\n]+/', trim($text)) as $token) {
            $token = trim((string) $token);
            if ($token === '') {
                continue;
            }

            if (str_contains($token, '=')) {
                [$val, $price] = array_map('trim', explode('=', $token, 2));
                if ($val !== '') {
                    $values[] = $val;
                    if (preg_match('/^[+-]?\d+(?:\.\d+)?$/', $price) === 1) {
                        $rules[$val] = $price;
                    }
                }
            } else {
                $values[] = $token;
            }
        }

        return [array_values(array_unique($values)), $rules];
    }
}
