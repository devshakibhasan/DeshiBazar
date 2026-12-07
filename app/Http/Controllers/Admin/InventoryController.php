<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\InventoryLog;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Support\BangladeshData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin bulk inventory operations: CSV product import/export, threshold config, stock adjustments, and audit log.
 */
class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $lowThreshold = StoreSetting::intVal('low_stock_threshold', 10);
        $autoHide = StoreSetting::bool('auto_hide_out_of_stock');

        $productQuery = Product::with('category')->orderBy('stock');

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $productQuery->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%");
            });
        }

        if ($request->input('filter') === 'low') {
            $productQuery->where('stock', '>', 0)->where('stock', '<=', $lowThreshold);
        } elseif ($request->input('filter') === 'out') {
            $productQuery->where('stock', '<=', 0);
        }

        $products = $productQuery->paginate(15, ['*'], 'products_page')->withQueryString();
        $logs = InventoryLog::with('product')->latest()->paginate(20, ['*'], 'logs_page')->withQueryString();

        $stats = [
            'out_of_stock' => Product::where('stock', '<=', 0)->count(),
            'low_stock' => Product::where('stock', '>', 0)->where('stock', '<=', $lowThreshold)->count(),
            'total_units' => (int) Product::sum('stock'),
            'adjustments' => InventoryLog::count(),
        ];

        return view('admin.inventory.index', compact(
            'products',
            'logs',
            'lowThreshold',
            'autoHide',
            'stats'
        ));
    }

    public function adjust(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:add,set'],
            'quantity' => ['required', 'integer', 'min:-5000', 'max:100000'],
            'reason' => ['required', 'string', 'max:80'],
            'reference' => ['nullable', 'string', 'max:160'],
        ]);

        $prev = (int) $product->stock;
        $qty = (int) $validated['quantity'];
        $next = $validated['mode'] === 'set' ? max(0, $qty) : max(0, $prev + $qty);
        $delta = $next - $prev;

        DB::transaction(function () use ($product, $prev, $delta, $next, $validated): void {
            $product->update(['stock' => $next]);

            InventoryLog::create([
                'product_id' => $product->id,
                'user_id' => Auth::id(),
                'actor_name' => Auth::user()?->name ?? 'Admin',
                'previous_stock' => $prev,
                'change_amount' => $delta,
                'new_stock' => $next,
                'reason' => $validated['reason'],
                'reference' => $validated['reference'] ?? $product->sku,
            ]);

            if ($prev <= 0 && $next > 0) {
                $product->stockAlerts()->where('status', 'pending')->update([
                    'status' => 'notified',
                    'notified_at' => now(),
                ]);
            }
        });

        return back()->with('success', "Adjusted {$product->name} stock from {$prev} to {$next}.");
    }

    public function updateRules(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'low_stock_threshold' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        StoreSetting::setMany([
            'low_stock_threshold' => (string) $validated['low_stock_threshold'],
            'auto_hide_out_of_stock' => $request->boolean('auto_hide_out_of_stock') ? '1' : '0',
        ]);

        return back()->with('success', 'Inventory threshold & storefront out-of-stock visibility updated.');
    }

    public function exportCsv(): StreamedResponse
    {
        $products = Product::with('category')->orderBy('id')->get();
        $filename = 'deshibazar-products-import-template-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($products): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['sku', 'name', 'category_slug', 'price', 'cost_price', 'compare_price', 'stock', 'is_active', 'is_featured']);

            foreach ($products as $p) {
                fputcsv($out, [
                    BangladeshData::sanitizeCsvCell($p->sku),
                    BangladeshData::sanitizeCsvCell($p->name),
                    BangladeshData::sanitizeCsvCell($p->category->slug ?? ''),
                    (string) $p->price,
                    (string) ($p->cost_price ?? ''),
                    (string) ($p->compare_price ?? ''),
                    (string) $p->stock,
                    $p->is_active ? '1' : '0',
                    $p->is_featured ? '1' : '0',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $path = $request->file('csv_file')->getRealPath();
        $handle = $path ? fopen($path, 'r') : false;
        if ($handle === false) {
            return back()->with('error', 'Unable to open uploaded CSV file.');
        }

        $header = fgetcsv($handle);
        if (! is_array($header) || $header === []) {
            fclose($handle);

            return back()->with('error', 'CSV file is empty or missing a header row.');
        }

        $header = array_map(fn ($col): string => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $col))), $header);
        $categories = Category::all()->keyBy('slug');
        $fallbackCategoryId = Category::value('id');
        $updatedCount = 0;
        $createdCount = 0;

        DB::transaction(function () use ($handle, $header, $categories, $fallbackCategoryId, &$updatedCount, &$createdCount): void {
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 2) {
                    continue;
                }
                $assoc = [];
                foreach ($header as $idx => $col) {
                    $assoc[$col] = trim((string) ($row[$idx] ?? ''));
                }

                $sku = strtoupper($assoc['sku'] ?? '');
                if ($sku === '') {
                    continue;
                }

                $existing = Product::where('sku', $sku)->first();
                $price = isset($assoc['price']) && is_numeric($assoc['price']) && (float) $assoc['price'] > 0
                    ? (float) $assoc['price']
                    : ($existing ? (float) $existing->price : 100.0);
                $costPrice = isset($assoc['cost_price']) && $assoc['cost_price'] !== '' && is_numeric($assoc['cost_price'])
                    ? (float) $assoc['cost_price']
                    : ($existing?->cost_price);
                $stock = isset($assoc['stock']) && $assoc['stock'] !== '' && is_numeric($assoc['stock'])
                    ? max(0, (int) $assoc['stock'])
                    : ($existing ? (int) $existing->stock : 0);

                if ($existing) {
                    $prevStock = (int) $existing->stock;
                    $existing->update([
                        'name' => $assoc['name'] !== '' ? $assoc['name'] : $existing->name,
                        'price' => $price,
                        'cost_price' => $costPrice,
                        'compare_price' => isset($assoc['compare_price']) && is_numeric($assoc['compare_price']) ? (float) $assoc['compare_price'] : $existing->compare_price,
                        'stock' => $stock,
                        'is_active' => isset($assoc['is_active']) && $assoc['is_active'] !== '' ? in_array(strtolower($assoc['is_active']), ['1', 'yes', 'true'], true) : $existing->is_active,
                        'is_featured' => isset($assoc['is_featured']) && $assoc['is_featured'] !== '' ? in_array(strtolower($assoc['is_featured']), ['1', 'yes', 'true'], true) : $existing->is_featured,
                    ]);

                    if ($prevStock !== $stock) {
                        InventoryLog::create([
                            'product_id' => $existing->id,
                            'user_id' => Auth::id(),
                            'actor_name' => Auth::user()?->name ?? 'CSV Import',
                            'previous_stock' => $prevStock,
                            'change_amount' => $stock - $prevStock,
                            'new_stock' => $stock,
                            'reason' => 'Bulk CSV Import',
                            'reference' => $sku,
                        ]);
                    }
                    $updatedCount++;
                } elseif ($assoc['name'] !== '' && $fallbackCategoryId) {
                    $catId = ($assoc['category_slug'] ?? '') !== '' && $categories->has($assoc['category_slug'])
                        ? $categories->get($assoc['category_slug'])->id
                        : $fallbackCategoryId;
                    $slug = Str::slug($assoc['name']).'-'.Str::lower(Str::random(4));

                    $created = Product::create([
                        'category_id' => $catId,
                        'name' => $assoc['name'],
                        'slug' => $slug,
                        'sku' => $sku,
                        'price' => $price,
                        'cost_price' => $costPrice,
                        'stock' => $stock,
                        'image' => Product::FALLBACK_IMAGE,
                        'is_active' => ($assoc['is_active'] ?? '1') !== '0',
                        'is_featured' => ($assoc['is_featured'] ?? '0') === '1',
                    ]);

                    InventoryLog::create([
                        'product_id' => $created->id,
                        'user_id' => Auth::id(),
                        'actor_name' => Auth::user()?->name ?? 'CSV Import',
                        'previous_stock' => 0,
                        'change_amount' => $stock,
                        'new_stock' => $stock,
                        'reason' => 'Bulk CSV Create',
                        'reference' => $sku,
                    ]);
                    $createdCount++;
                }
            }
        });

        fclose($handle);

        return back()->with('success', "CSV import complete: {$createdCount} created, {$updatedCount} updated.");
    }
}
