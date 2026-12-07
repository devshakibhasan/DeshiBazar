<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReturnRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin Returns & Refunds (RMA) controller with reason tracking, approval workflow, and automatic restocking.
 */
class ReturnController extends Controller
{
    public function index(Request $request): View
    {
        $query = ReturnRequest::with(['order', 'product', 'processor'])->latest();

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }
        if ($request->filled('reason')) {
            $query->where('reason', (string) $request->input('reason'));
        }
        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('rma_number', 'like', "%{$term}%")
                    ->orWhere('customer_phone', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%");
            });
        }

        $returns = $query->paginate(15)->withQueryString();
        $recentOrders = Order::with('items')->latest()->take(30)->get();
        $reasons = ReturnRequest::REASONS;
        $statuses = ReturnRequest::STATUSES;

        $stats = [
            'pending' => ReturnRequest::where('status', 'pending')->count(),
            'approved' => ReturnRequest::where('status', 'approved')->count(),
            'completed' => ReturnRequest::where('status', 'completed')->count(),
            'total_refunded' => (float) ReturnRequest::where('status', 'completed')->sum('refund_amount'),
        ];

        $reasonCounts = ReturnRequest::select('reason', DB::raw('COUNT(*) as total'))
            ->groupBy('reason')
            ->orderByDesc('total')
            ->get();

        return view('admin.returns.index', compact(
            'returns',
            'recentOrders',
            'reasons',
            'statuses',
            'stats',
            'reasonCounts'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'product_id' => ['nullable', 'exists:products,id'],
            'request_type' => ['required', 'in:refund,exchange'],
            'reason' => ['required', Rule::in(array_keys(ReturnRequest::REASONS))],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'details' => ['nullable', 'string', 'max:1000'],
            'restock_on_complete' => ['nullable', 'boolean'],
        ]);

        $order = Order::with('items')->findOrFail($validated['order_id']);
        $firstItem = $order->items->first();
        $productId = $validated['product_id'] ?: ($firstItem?->product_id);
        $rmaNumber = 'RMA-'.now()->format('Y').'-'.str_pad((string) ((ReturnRequest::max('id') ?? 0) + 101), 4, '0', STR_PAD_LEFT);

        ReturnRequest::create([
            'rma_number' => $rmaNumber,
            'order_id' => $order->id,
            'order_item_id' => $firstItem?->id,
            'product_id' => $productId,
            'user_id' => $order->user_id,
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'request_type' => $validated['request_type'],
            'reason' => $validated['reason'],
            'details' => $validated['details'] ?? null,
            'refund_amount' => (float) ($validated['refund_amount'] ?? ($validated['request_type'] === 'refund' ? $order->total : 0)),
            'status' => 'pending',
            'restock_on_complete' => $request->boolean('restock_on_complete', true),
        ]);

        return back()->with('success', "Return request {$rmaNumber} created.");
    }

    public function updateStatus(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(ReturnRequest::STATUSES))],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
            'restock_on_complete' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $returnRequest, $validated): void {
            $locked = ReturnRequest::with('orderItem')->lockForUpdate()->findOrFail($returnRequest->id);
            $restockFlag = $request->has('restock_on_complete')
                ? $request->boolean('restock_on_complete')
                : (bool) $locked->restock_on_complete;

            $updateData = [
                'status' => $validated['status'],
                'refund_amount' => $validated['refund_amount'] ?? $locked->refund_amount,
                'admin_note' => $validated['admin_note'] ?? $locked->admin_note,
                'restock_on_complete' => $restockFlag,
                'processed_by' => Auth::id(),
            ];

            if ($validated['status'] === 'completed' && $restockFlag && $locked->restocked_at === null && $locked->product_id) {
                $product = Product::lockForUpdate()->find($locked->product_id);
                if ($product) {
                    $qty = max(1, (int) ($locked->orderItem?->quantity ?? 1));
                    $prev = (int) $product->stock;
                    $next = $prev + $qty;
                    $product->update(['stock' => $next]);

                    InventoryLog::create([
                        'product_id' => $product->id,
                        'user_id' => Auth::id(),
                        'actor_name' => Auth::user()?->name ?? 'Admin',
                        'previous_stock' => $prev,
                        'change_amount' => $qty,
                        'new_stock' => $next,
                        'reason' => 'Return Restock',
                        'reference' => $locked->rma_number,
                    ]);

                    $updateData['restocked_at'] = now();
                }
            }

            $locked->update($updateData);
        });

        return back()->with('success', "Return {$returnRequest->rma_number} updated to ".ucfirst($validated['status']).'.');
    }

    public function destroy(ReturnRequest $returnRequest): RedirectResponse
    {
        $rma = $returnRequest->rma_number;
        $returnRequest->delete();

        return back()->with('success', "Return request {$rma} deleted.");
    }
}
