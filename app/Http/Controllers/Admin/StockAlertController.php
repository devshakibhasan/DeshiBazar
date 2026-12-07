<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LostCustomer;
use App\Models\Product;
use App\Models\StockAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin management controller for customer back-in-stock product alerts (full CRUD).
 */
class StockAlertController extends Controller
{
    public function index(Request $request): View
    {
        $query = StockAlert::with('product.category')->latest();

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $alerts = $query->paginate(20)->withQueryString();
        $pendingCount = StockAlert::where('status', 'pending')->count();
        $products = Product::orderBy('name')->get(['id', 'name', 'sku', 'stock']);

        return view('admin.stock-alerts.index', compact('alerts', 'pendingCount', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'phone' => ['nullable', 'required_without:email', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:150'],
        ], [
            'phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g., 01712345678).',
        ]);

        $phone = ! empty($validated['phone']) ? LostCustomer::normalizeBdPhone($validated['phone']) : null;
        $email = isset($validated['email']) && trim((string) $validated['email']) !== '' ? trim((string) $validated['email']) : null;

        StockAlert::create([
            'product_id' => $validated['product_id'],
            'phone' => $phone,
            'email' => $email,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Stock alert request created.');
    }

    public function markNotified(StockAlert $stockAlert): RedirectResponse
    {
        $nextStatus = $stockAlert->status === 'pending' ? 'notified' : 'pending';
        $stockAlert->update([
            'status' => $nextStatus,
            'notified_at' => $nextStatus === 'notified' ? now() : null,
        ]);

        return back()->with('success', 'Stock alert marked as '.$nextStatus.'.');
    }

    public function destroy(StockAlert $stockAlert): RedirectResponse
    {
        $stockAlert->delete();

        return back()->with('success', 'Stock alert removed.');
    }
}
