<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\StoreSetting;
use App\Services\CourierService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Third-party REST API & signed inbound webhook endpoints for external ERP/courier services.
 */
class IntegrationApiController extends Controller
{
    public function showOrder(Request $request, string $orderNumber): JsonResponse
    {
        $configuredToken = StoreSetting::getValue('api_access_token');
        $bearer = (string) $request->bearerToken();

        if ($configuredToken === '' || ! hash_equals($configuredToken, $bearer)) {
            return response()->json(['error' => 'Unauthorized API token.'], 401);
        }

        $order = Order::with('items')->where('order_number', $orderNumber)->first();
        if (! $order) {
            return response()->json(['error' => 'Order not found.'], 404);
        }

        return response()->json([
            'order_number' => $order->order_number,
            'order_status' => $order->order_status,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'total' => (float) $order->total,
            'paid_amount' => (float) $order->paid_amount,
            'due_amount' => (float) $order->due_amount,
            'courier_name' => $order->courier_name,
            'tracking_code' => $order->tracking_code,
            'courier_status' => $order->courier_status,
            'customer' => [
                'name' => $order->customer_name,
                'phone' => $order->customer_phone,
                'district' => $order->district,
                'area' => $order->area,
            ],
            'items' => $order->items->map(fn ($item): array => [
                'product_name' => $item->product_name,
                'variant' => $item->variant,
                'quantity' => $item->quantity,
                'line_total' => (float) $item->line_total,
            ])->all(),
        ]);
    }

    public function courierWebhook(Request $request, CourierService $courierService): JsonResponse
    {
        $secret = StoreSetting::getValue('webhook_secret');
        $signature = (string) $request->header('X-DeshiBazar-Signature', '');
        $rawBody = (string) $request->getContent();

        if ($secret !== '' && ! hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature)) {
            return response()->json(['error' => 'Invalid webhook signature.'], 401);
        }

        $validated = $request->validate([
            'order_number' => ['required', 'string'],
            'courier_status' => ['required', 'string'],
        ]);

        $order = Order::where('order_number', $validated['order_number'])->first();
        if (! $order) {
            return response()->json(['error' => 'Order not found.'], 404);
        }

        $updated = $courierService->syncStatus($order, $validated['courier_status']);

        return response()->json([
            'ok' => true,
            'order_number' => $updated->order_number,
            'courier_status' => $updated->courier_status,
            'order_status' => $updated->order_status,
        ]);
    }
}
