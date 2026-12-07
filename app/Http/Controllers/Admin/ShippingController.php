<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\StoreSetting;
use App\Services\CourierService;
use App\Support\BangladeshData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * Admin Shipping & Courier Integration: real Pathao/Steadfast/RedX/CarryBee/Paperfly API dispatch, live tracking sync, labels, 80mm receipt, and zone rates.
 */
class ShippingController extends Controller
{
    public function __construct(public CourierService $courierService) {}

    public function index(Request $request): View
    {
        $ordersQuery = Order::with('items')->latest();

        if ($request->filled('courier')) {
            $c = (string) $request->input('courier');
            if ($c === 'unassigned') {
                $ordersQuery->where(fn ($q) => $q->whereNull('courier_name')->orWhere('courier_name', ''));
            } else {
                $ordersQuery->where('courier_name', $c);
            }
        }

        if ($request->filled('courier_status')) {
            $ordersQuery->where('courier_status', (string) $request->input('courier_status'));
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $ordersQuery->where(function ($sub) use ($term): void {
                $sub->where('order_number', 'like', "%{$term}%")
                    ->orWhere('tracking_code', 'like', "%{$term}%")
                    ->orWhere('customer_phone', 'like', "%{$term}%");
            });
        }

        $orders = $ordersQuery->paginate(15)->withQueryString();
        $couriers = BangladeshData::COURIERS;
        $courierStatuses = BangladeshData::COURIER_STATUSES;
        $zones = BangladeshData::deliveryZones();
        $settings = StoreSetting::allSettings();
        $configuredCouriers = $this->courierService->configuredStatuses();

        $stats = [
            'unassigned' => Order::whereIn('order_status', ['pending', 'confirmed', 'processing'])->where(fn ($q) => $q->whereNull('courier_name')->orWhere('courier_name', ''))->count(),
            'out_for_delivery' => Order::where('courier_status', 'out_for_delivery')->count(),
            'delivered' => Order::where('courier_status', 'delivered')->count(),
            'failed_or_returned' => Order::whereIn('courier_status', ['failed', 'returned'])->count(),
        ];

        return view('admin.shipping.index', compact(
            'orders',
            'couriers',
            'courierStatuses',
            'zones',
            'settings',
            'configuredCouriers',
            'stats'
        ));
    }

    public function dispatch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
            'courier_name' => ['required', Rule::in(array_keys(BangladeshData::COURIERS))],
            'manual_tracking_code' => ['nullable', 'string', 'max:100'],
            'override_risk' => ['nullable', 'boolean'],
        ]);

        $orders = Order::whereIn('id', array_map('intval', $validated['order_ids']))->get();
        $dispatched = 0;
        $skippedFraud = 0;
        $errors = [];

        foreach ($orders as $order) {
            if (! $request->boolean('override_risk') && ($order->fraud_status === 'blocked' || ($order->isRisky() && StoreSetting::bool('fraud_auto_hold_high_risk')))) {
                $skippedFraud++;

                continue;
            }

            try {
                $this->courierService->dispatch(
                    $order,
                    $validated['courier_name'],
                    count($orders) === 1 ? ($validated['manual_tracking_code'] ?? null) : null
                );
                $dispatched++;
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        if ($errors !== []) {
            $prefix = $dispatched > 0 ? "Dispatched {$dispatched} order(s). " : '';

            return back()->with('error', $prefix.implode(' | ', array_slice($errors, 0, 3)));
        }

        $msg = "Dispatched {$dispatched} order(s) via {$validated['courier_name']}.";
        if ($skippedFraud > 0) {
            $msg .= " Held {$skippedFraud} flagged/blocked order(s) pending fraud verification.";
        }

        return back()->with($dispatched > 0 ? 'success' : 'error', $msg);
    }

    public function sync(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'courier_status' => ['required', Rule::in(array_keys(BangladeshData::COURIER_STATUSES))],
        ]);

        $this->courierService->syncStatus($order, $validated['courier_status']);

        $label = BangladeshData::COURIER_STATUSES[$validated['courier_status']] ?? $validated['courier_status'];

        return back()->with('success', "Courier status for {$order->order_number} updated to {$label}.");
    }

    public function pollTracking(Order $order): RedirectResponse
    {
        try {
            $updated = $this->courierService->fetchLiveTracking($order);
            $label = BangladeshData::COURIER_STATUSES[(string) $updated->courier_status] ?? (string) $updated->courier_status;

            return back()->with('success', "Synced live tracking from {$updated->courier_name}: {$label}.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function labels(Request $request): View
    {
        $rawIds = $request->input('ids', '');
        $ids = is_array($rawIds)
            ? array_map('intval', $rawIds)
            : array_filter(array_map('intval', explode(',', (string) $rawIds)));

        $query = Order::with('items')->latest();
        if ($ids !== []) {
            $query->whereIn('id', $ids);
        } else {
            $query->take(10);
        }

        $orders = $query->get();
        $storeSettings = StoreSetting::allSettings();

        return view('admin.shipping.labels', compact('orders', 'storeSettings'));
    }

    public function thermal(Order $order): View
    {
        $order->load('items');
        $storeSettings = StoreSetting::allSettings();

        return view('admin.shipping.thermal', compact('order', 'storeSettings'));
    }

    public function updateZones(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shipping_inside_dhaka_fee' => ['required', 'integer', 'min:0', 'max:2000'],
            'shipping_inside_dhaka_free_over' => ['required', 'integer', 'min:0', 'max:50000'],
            'shipping_sub_dhaka_fee' => ['required', 'integer', 'min:0', 'max:2000'],
            'shipping_sub_dhaka_free_over' => ['required', 'integer', 'min:0', 'max:50000'],
            'shipping_outside_dhaka_fee' => ['required', 'integer', 'min:0', 'max:2000'],
            'shipping_outside_dhaka_free_over' => ['required', 'integer', 'min:0', 'max:50000'],
            'default_courier' => ['required', Rule::in(array_keys(BangladeshData::COURIERS))],
            'pathao_base_url' => ['nullable', 'url', 'max:255'],
            'pathao_client_id' => ['nullable', 'string', 'max:255'],
            'pathao_client_secret' => ['nullable', 'string', 'max:255'],
            'pathao_username' => ['nullable', 'string', 'max:255'],
            'pathao_password' => ['nullable', 'string', 'max:255'],
            'pathao_store_id' => ['nullable', 'string', 'max:50'],
            'steadfast_base_url' => ['nullable', 'url', 'max:255'],
            'steadfast_api_key' => ['nullable', 'string', 'max:255'],
            'steadfast_secret_key' => ['nullable', 'string', 'max:255'],
            'redx_base_url' => ['nullable', 'url', 'max:255'],
            'redx_api_token' => ['nullable', 'string', 'max:1000'],
            'redx_pickup_store_id' => ['nullable', 'string', 'max:50'],
            'redx_default_area_id' => ['nullable', 'integer', 'min:1'],
            'carrybee_base_url' => ['nullable', 'url', 'max:255'],
            'carrybee_client_id' => ['nullable', 'string', 'max:255'],
            'carrybee_client_secret' => ['nullable', 'string', 'max:255'],
            'carrybee_client_context' => ['nullable', 'string', 'max:255'],
            'carrybee_store_id' => ['nullable', 'string', 'max:50'],
            'paperfly_base_url' => ['nullable', 'url', 'max:255'],
            'paperfly_username' => ['nullable', 'string', 'max:255'],
            'paperfly_password' => ['nullable', 'string', 'max:255'],
            'paperfly_api_key' => ['nullable', 'string', 'max:255'],
        ]);

        $payload = [
            'shipping_inside_dhaka_fee' => (string) $validated['shipping_inside_dhaka_fee'],
            'shipping_inside_dhaka_free_over' => (string) $validated['shipping_inside_dhaka_free_over'],
            'shipping_sub_dhaka_fee' => (string) $validated['shipping_sub_dhaka_fee'],
            'shipping_sub_dhaka_free_over' => (string) $validated['shipping_sub_dhaka_free_over'],
            'shipping_outside_dhaka_fee' => (string) $validated['shipping_outside_dhaka_fee'],
            'shipping_outside_dhaka_free_over' => (string) $validated['shipping_outside_dhaka_free_over'],
            'default_courier' => $validated['default_courier'],
            'courier_sandbox_mode' => '0',
            'pathao_base_url' => $validated['pathao_base_url'] ?: 'https://api-hermes.pathao.com',
            'pathao_client_id' => $validated['pathao_client_id'] ?? '',
            'pathao_client_secret' => $validated['pathao_client_secret'] ?? '',
            'pathao_username' => $validated['pathao_username'] ?? '',
            'pathao_password' => $validated['pathao_password'] ?? '',
            'pathao_store_id' => $validated['pathao_store_id'] ?? '',
            'steadfast_base_url' => $validated['steadfast_base_url'] ?: 'https://portal.packzy.com/api/v1',
            'steadfast_api_key' => $validated['steadfast_api_key'] ?? '',
            'steadfast_secret_key' => $validated['steadfast_secret_key'] ?? '',
            'redx_base_url' => $validated['redx_base_url'] ?: 'https://openapi.redx.com.bd/v1.0.0-beta',
            'redx_api_token' => $validated['redx_api_token'] ?? '',
            'redx_pickup_store_id' => $validated['redx_pickup_store_id'] ?? '',
            'redx_default_area_id' => (string) ($validated['redx_default_area_id'] ?? 1),
            'carrybee_base_url' => $validated['carrybee_base_url'] ?: 'https://merchant-api.carrybee.com',
            'carrybee_client_id' => $validated['carrybee_client_id'] ?? '',
            'carrybee_client_secret' => $validated['carrybee_client_secret'] ?? '',
            'carrybee_client_context' => $validated['carrybee_client_context'] ?? '',
            'carrybee_store_id' => $validated['carrybee_store_id'] ?? '',
            'paperfly_base_url' => $validated['paperfly_base_url'] ?: 'https://api.paperfly.com.bd',
            'paperfly_username' => $validated['paperfly_username'] ?? '',
            'paperfly_password' => $validated['paperfly_password'] ?? '',
            'paperfly_api_key' => $validated['paperfly_api_key'] ?? '',
        ];

        StoreSetting::setMany($payload);

        return back()->with('success', 'Shipping zones & real Bangladesh courier API credentials saved.');
    }
}
