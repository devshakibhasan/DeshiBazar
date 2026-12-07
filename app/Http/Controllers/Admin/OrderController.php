<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\CourierService;
use App\Services\FraudDetectionService;
use App\Support\BangladeshData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin order management, courier assignment, bulk status workflow, CSV export, and stock restoration.
 */
class OrderController extends Controller
{
    public function __construct(
        public FraudDetectionService $fraudService,
        public CourierService $courierService,
    ) {}

    public function index(Request $request): View
    {
        $orders = $this->filteredQuery($request)->paginate(15)->withQueryString();
        $statuses = BangladeshData::ORDER_STATUSES;
        $flaggedFraudCount = Order::where('fraud_status', 'flagged')->count();

        return view('admin.orders.index', compact('orders', 'statuses', 'flaggedFraudCount'));
    }

    public function create(): View
    {
        $products = Product::active()->where('stock', '>', 0)->orderBy('name')->get();
        $customers = User::where('role', 'customer')->orderBy('name')->get(['id', 'name', 'phone', 'email', 'district', 'area', 'address']);
        $districts = BangladeshData::allDistricts();
        $districtThanas = BangladeshData::districtThanas();
        $deliveryZones = BangladeshData::deliveryZones();
        $paymentMethods = BangladeshData::PAYMENT_METHODS;

        return view('admin.orders.create', compact(
            'products',
            'customers',
            'districts',
            'districtThanas',
            'deliveryZones',
            'paymentMethods'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $allDistricts = BangladeshData::allDistricts();

        $validated = $request->validate([
            'user_id' => ['nullable', 'exists:users,id'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'district' => ['required', Rule::in($allDistricts)],
            'area' => ['required', 'string', 'max:100', Rule::in(BangladeshData::thanasForDistrict($request->input('district')))],
            'shipping_address' => ['required', 'string', 'min:5', 'max:500'],
            'delivery_zone' => ['required', Rule::in(array_keys(BangladeshData::DELIVERY_ZONES))],
            'payment_method' => ['required', Rule::in(array_keys(BangladeshData::PAYMENT_METHODS))],
            'payment_trx_id' => ['nullable', 'string', 'max:80'],
            'order_status' => ['required', Rule::in(array_keys(BangladeshData::ORDER_STATUSES))],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.variant' => ['nullable', 'string', 'max:180'],
            'items.*.custom_note' => ['nullable', 'string', 'max:250'],
        ], [
            'customer_phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g., 01712345678).',
            'area.required' => 'Please select a Thana / Area.',
            'area.in' => 'Selected Thana / Area does not match the District.',
        ]);

        $division = BangladeshData::divisionForDistrict($validated['district']);

        $order = DB::transaction(function () use ($validated, $division): Order {
            $subtotal = 0.0;
            $linePayloads = [];

            foreach ($validated['items'] as $entry) {
                $qty = (int) $entry['quantity'];
                /** @var Product $product */
                $product = Product::lockForUpdate()->findOrFail((int) $entry['product_id']);
                if ($product->stock < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Insufficient stock for {$product->name} ({$product->stock} left).",
                    ]);
                }

                $variant = isset($entry['variant']) && trim((string) $entry['variant']) !== ''
                    ? trim((string) $entry['variant'])
                    : $product->defaultVariantLabel();
                $unitPrice = $product->resolveUnitPrice($variant);
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;

                $linePayloads[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'custom_note' => ($entry['custom_note'] ?? null) ?: null,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                ];
            }

            $shipping = BangladeshData::calculateShipping($validated['delivery_zone'], $subtotal);
            $total = round($subtotal + $shipping, 2);
            $orderNumber = 'DB-'.now()->format('Y').'-'.str_pad((string) (Order::max('id') + 1001), 4, '0', STR_PAD_LEFT);

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => $validated['user_id'] ?? null,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_email' => $validated['customer_email'] ?? null,
                'division' => $division,
                'district' => $validated['district'],
                'area' => $validated['area'],
                'shipping_address' => $validated['shipping_address'],
                'delivery_zone' => $validated['delivery_zone'],
                'payment_method' => $validated['payment_method'],
                'payment_trx_id' => $validated['payment_trx_id'] ?? null,
                'payment_status' => $validated['payment_method'] === 'card' ? 'paid' : 'unpaid',
                'order_status' => $validated['order_status'],
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'shipping_cost' => $shipping,
                'total' => $total,
                'paid_amount' => $validated['payment_method'] === 'card' ? $total : 0,
                'due_amount' => $validated['payment_method'] === 'card' ? 0 : $total,
                'admin_notes' => $validated['admin_notes'] ?? 'Created manually from Admin',
            ]);

            foreach ($linePayloads as $row) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $row['product']->id,
                    'product_name' => $row['product']->name,
                    'product_image' => $row['product']->image,
                    'variant' => $row['variant'],
                    'custom_note' => $row['custom_note'],
                    'unit_price' => $row['unit_price'],
                    'quantity' => $row['quantity'],
                    'line_total' => $row['line_total'],
                ]);

                if ($validated['order_status'] !== 'cancelled') {
                    $row['product']->decrement('stock', $row['quantity']);
                }
            }

            return $order;
        });

        return redirect()->route('admin.orders.show', $order)->with('success', "Manual order {$order->order_number} created.");
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'user', 'transactions']);
        $statuses = BangladeshData::ORDER_STATUSES;
        $couriers = BangladeshData::COURIERS;
        $courierStatuses = BangladeshData::COURIER_STATUSES;
        $districts = BangladeshData::allDistricts();
        $districtThanas = BangladeshData::districtThanas();
        $deliveryZones = BangladeshData::deliveryZones();
        $paymentMethods = BangladeshData::PAYMENT_METHODS;
        $phoneHistory = $this->fraudService->customerPhoneStats((string) $order->customer_phone, $order->id);

        return view('admin.orders.show', compact(
            'order',
            'statuses',
            'couriers',
            'courierStatuses',
            'districts',
            'districtThanas',
            'deliveryZones',
            'paymentMethods',
            'phoneHistory'
        ));
    }

    public function updateDetails(Request $request, Order $order): RedirectResponse
    {
        $allDistricts = BangladeshData::allDistricts();

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'district' => ['required', Rule::in($allDistricts)],
            'area' => ['required', 'string', 'max:100', Rule::in(BangladeshData::thanasForDistrict($request->input('district')))],
            'shipping_address' => ['required', 'string', 'min:5', 'max:500'],
            'delivery_zone' => ['required', Rule::in(array_keys(BangladeshData::DELIVERY_ZONES))],
            'payment_method' => ['required', Rule::in(array_keys(BangladeshData::PAYMENT_METHODS))],
            'payment_trx_id' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'area.required' => 'Please select a Thana / Area.',
            'area.in' => 'Selected Thana / Area does not match the District.',
        ]);

        $division = BangladeshData::divisionForDistrict($validated['district']);
        $shipping = BangladeshData::calculateShipping($validated['delivery_zone'], (float) $order->subtotal);
        $total = max(0.0, round((float) $order->subtotal - (float) $order->discount_amount + $shipping, 2));

        $order->update([
            ...$validated,
            'division' => $division,
            'shipping_cost' => $shipping,
            'total' => $total,
        ]);

        return back()->with('success', "Customer & shipping details updated for {$order->order_number}.");
    }

    public function destroy(Order $order): RedirectResponse
    {
        $orderNumber = $order->order_number;

        DB::transaction(function () use ($order): void {
            $locked = Order::with('items')->lockForUpdate()->findOrFail($order->id);
            if ($locked->order_status !== 'cancelled') {
                foreach ($locked->items as $item) {
                    if ($item->product_id) {
                        Product::where('id', $item->product_id)->increment('stock', $item->quantity);
                    }
                }
            }
            $locked->items()->delete();
            $locked->delete();
        });

        return redirect()->route('admin.orders.index')->with('success', "Order {$orderNumber} deleted.");
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'order_status' => ['required', Rule::in(array_keys(BangladeshData::ORDER_STATUSES))],
            'payment_status' => ['required', Rule::in(['unpaid', 'pending_verification', 'partially_paid', 'paid', 'refunded'])],
            'courier_name' => ['nullable', Rule::in(array_keys(BangladeshData::COURIERS))],
            'tracking_code' => ['nullable', 'string', 'max:100'],
            'courier_status' => ['nullable', Rule::in(array_keys(BangladeshData::COURIER_STATUSES))],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($order, $validated): void {
            $lockedOrder = Order::with('items')->lockForUpdate()->findOrFail($order->id);
            $this->adjustStockForTransition($lockedOrder, $validated['order_status']);

            $updates = $validated;
            if ($validated['payment_status'] === 'paid' && (float) $lockedOrder->due_amount > 0) {
                $updates['paid_amount'] = (float) $lockedOrder->total;
                $updates['due_amount'] = 0;
            }
            if (! empty($validated['courier_status'])) {
                $updates['courier_synced_at'] = now();
            }

            $lockedOrder->update($updates);
        });

        return back()->with('success', "Order {$order->order_number} updated.");
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
            'bulk_order_status' => ['required', Rule::in(array_keys(BangladeshData::ORDER_STATUSES))],
        ]);

        $nextStatus = $validated['bulk_order_status'];
        $ids = array_map('intval', $validated['order_ids']);

        DB::transaction(function () use ($ids, $nextStatus): void {
            $orders = Order::with('items')->whereIn('id', $ids)->lockForUpdate()->get();
            foreach ($orders as $order) {
                $this->adjustStockForTransition($order, $nextStatus);
                $order->update(['order_status' => $nextStatus]);
            }
        });

        $count = count($ids);

        return back()->with('success', "Updated {$count} order(s) to ".ucfirst($nextStatus).'.');
    }

    public function export(Request $request): StreamedResponse
    {
        $orders = $this->filteredQuery($request)->get();
        $filename = 'deshibazar-orders-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($orders): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Order Number',
                'Customer Name',
                'Phone',
                'District',
                'Area',
                'Delivery Zone',
                'Payment Method',
                'Payment Status',
                'Order Status',
                'Courier',
                'Tracking Code',
                'Total (BDT)',
                'Created At',
            ]);

            foreach ($orders as $order) {
                fputcsv($out, [
                    BangladeshData::sanitizeCsvCell($order->order_number),
                    BangladeshData::sanitizeCsvCell($order->customer_name),
                    BangladeshData::sanitizeCsvCell($order->customer_phone),
                    BangladeshData::sanitizeCsvCell($order->district),
                    BangladeshData::sanitizeCsvCell($order->area ?? ''),
                    BangladeshData::sanitizeCsvCell($order->delivery_zone),
                    BangladeshData::sanitizeCsvCell(strtoupper((string) $order->payment_method)),
                    BangladeshData::sanitizeCsvCell($order->payment_status),
                    BangladeshData::sanitizeCsvCell($order->order_status),
                    BangladeshData::sanitizeCsvCell($order->courier_name ?? ''),
                    BangladeshData::sanitizeCsvCell($order->tracking_code ?? ''),
                    (string) $order->total,
                    optional($order->created_at)->format('Y-m-d H:i:s') ?? '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = Order::withCount('items')->latest();

        if ($request->filled('status')) {
            $query->where('order_status', (string) $request->input('status'));
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('order_number', 'like', "%{$term}%")
                    ->orWhere('customer_phone', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('tracking_code', 'like', "%{$term}%");
            });
        }

        return $query;
    }

    private function adjustStockForTransition(Order $lockedOrder, string $nextStatus): void
    {
        $previousStatus = $lockedOrder->order_status;

        if ($previousStatus !== 'cancelled' && $nextStatus === 'cancelled') {
            foreach ($lockedOrder->items as $item) {
                if ($item->product_id) {
                    Product::where('id', $item->product_id)->increment('stock', $item->quantity);
                }
            }
        } elseif ($previousStatus === 'cancelled' && $nextStatus !== 'cancelled') {
            foreach ($lockedOrder->items as $item) {
                if (! $item->product_id) {
                    continue;
                }
                $product = Product::lockForUpdate()->find($item->product_id);
                if ($product) {
                    if ($product->stock < $item->quantity) {
                        throw ValidationException::withMessages([
                            'order_status' => "Cannot reopen order: {$product->name} only has {$product->stock} in stock.",
                        ]);
                    }
                    $product->decrement('stock', $item->quantity);
                }
            }
        }
    }
}
