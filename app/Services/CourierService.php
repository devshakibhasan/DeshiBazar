<?php

namespace App\Services;

use App\Models\Order;
use App\Models\StoreSetting;
use App\Support\BangladeshData;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Real production HTTP integrations for Bangladesh couriers: Pathao, Steadfast, RedX, CarryBee, and Paperfly.
 */
class CourierService
{
    /**
     * Dispatch an order via the real carrier API (or assign an explicit carrier consignment ID when manually provided).
     *
     * @return array{courier: string, tracking_code: string, mode: string, raw: array<string, mixed>}
     */
    public function dispatch(Order $order, string $courierKey, ?string $customTracking = null): array
    {
        if ($customTracking !== null && trim($customTracking) !== '') {
            $code = strtoupper(trim($customTracking));
            $this->persistDispatch($order, $courierKey, $code, ['manual_consignment' => $code]);

            return [
                'courier' => $courierKey,
                'tracking_code' => $code,
                'mode' => 'manual',
                'raw' => ['manual_consignment' => $code],
            ];
        }

        $result = match ($courierKey) {
            'Pathao' => $this->dispatchPathao($order),
            'Steadfast' => $this->dispatchSteadfast($order),
            'RedX' => $this->dispatchRedx($order),
            'CarryBee' => $this->dispatchCarryBee($order),
            'Paperfly' => $this->dispatchPaperfly($order),
            default => throw new RuntimeException("{$courierKey} does not support automated API dispatch. Enter an explicit tracking code instead."),
        };

        $this->persistDispatch($order, $courierKey, $result['tracking_code'], $result['raw']);

        return [
            'courier' => $courierKey,
            'tracking_code' => $result['tracking_code'],
            'mode' => 'live_api',
            'raw' => $result['raw'],
        ];
    }

    /**
     * Query real-time tracking status directly from Pathao, Steadfast, or RedX APIs.
     */
    public function fetchLiveTracking(Order $order): Order
    {
        $courier = (string) $order->courier_name;
        if ($courier === '' || ! $order->tracking_code) {
            throw new RuntimeException("Order {$order->order_number} has no assigned courier or consignment tracking code.");
        }

        $mappedStatus = match ($courier) {
            'Pathao' => $this->trackPathao($order),
            'Steadfast' => $this->trackSteadfast($order),
            'RedX' => $this->trackRedx($order),
            default => throw new RuntimeException("Live polling API is not supported for {$courier}. Use webhook or manual status sync."),
        };

        return $this->syncStatus($order, $mappedStatus['courier_status'], $mappedStatus['raw']);
    }

    /**
     * Persist granular delivery status onto the order.
     *
     * @param  array<string, mixed>|null  $rawResponse
     */
    public function syncStatus(Order $order, string $courierStatus, ?array $rawResponse = null): Order
    {
        if (! array_key_exists($courierStatus, BangladeshData::COURIER_STATUSES)) {
            $courierStatus = 'in_transit';
        }

        $nextOrderStatus = match ($courierStatus) {
            'out_for_delivery', 'rescheduled', 'in_transit' => in_array($order->order_status, ['pending', 'confirmed', 'processing'], true) ? 'shipped' : $order->order_status,
            'delivered' => 'delivered',
            'returned' => 'cancelled',
            default => $order->order_status,
        };

        $updates = [
            'courier_status' => $courierStatus,
            'courier_synced_at' => now(),
            'order_status' => $nextOrderStatus,
        ];

        if ($rawResponse !== null) {
            $updates['courier_api_response'] = $rawResponse;
        }

        $order->update($updates);

        return $order->fresh();
    }

    /**
     * Check which couriers currently have production API credentials configured.
     *
     * @return array<string, bool>
     */
    public function configuredStatuses(): array
    {
        return [
            'Pathao' => StoreSetting::getValue('pathao_client_id') !== '' && StoreSetting::getValue('pathao_client_secret') !== '' && StoreSetting::getValue('pathao_username') !== '' && StoreSetting::getValue('pathao_password') !== '' && StoreSetting::getValue('pathao_store_id') !== '',
            'Steadfast' => StoreSetting::getValue('steadfast_api_key') !== '' && StoreSetting::getValue('steadfast_secret_key') !== '',
            'RedX' => StoreSetting::getValue('redx_api_token') !== '' && StoreSetting::getValue('redx_pickup_store_id') !== '',
            'CarryBee' => StoreSetting::getValue('carrybee_client_id') !== '' && StoreSetting::getValue('carrybee_client_secret') !== '' && StoreSetting::getValue('carrybee_store_id') !== '',
            'Paperfly' => StoreSetting::getValue('paperfly_api_key') !== '' && StoreSetting::getValue('paperfly_username') !== '',
        ];
    }

    /**
     * @return array{tracking_code: string, raw: array<string, mixed>}
     */
    private function dispatchPathao(Order $order): array
    {
        $base = rtrim(StoreSetting::getValue('pathao_base_url', 'https://api-hermes.pathao.com'), '/');
        $storeId = (int) StoreSetting::getValue('pathao_store_id', '0');
        if ($storeId <= 0) {
            throw new RuntimeException('Pathao API error: Store ID is required. Configure Pathao credentials first.');
        }

        $token = $this->issuePathaoToken($base);
        $order->loadMissing('items');
        $qty = max(1, (int) $order->items->sum('quantity'));
        $codAmount = (int) round((float) ($order->due_amount > 0 ? $order->due_amount : 0));

        $response = Http::timeout(12)
            ->withToken($token)
            ->acceptJson()
            ->post("{$base}/aladdin/api/v1/orders", [
                'store_id' => $storeId,
                'merchant_order_id' => $order->order_number,
                'recipient_name' => mb_substr($order->customer_name, 0, 100),
                'recipient_phone' => $order->customer_phone,
                'recipient_address' => trim("{$order->shipping_address}, {$order->area}, {$order->district}"),
                'delivery_type' => 48,
                'item_type' => 2,
                'special_instruction' => (string) ($order->notes ?? ''),
                'item_quantity' => $qty,
                'item_weight' => '0.5',
                'item_description' => $order->items->pluck('product_name')->implode(', '),
                'amount_to_collect' => $codAmount,
            ]);

        $json = $response->json();
        if (! $response->successful() || empty($json['data']['consignment_id'])) {
            $msg = is_array($json) ? ($json['message'] ?? json_encode($json)) : $response->body();

            throw new RuntimeException("Pathao API rejected {$order->order_number} (HTTP {$response->status()}): {$msg}");
        }

        return [
            'tracking_code' => (string) $json['data']['consignment_id'],
            'raw' => is_array($json) ? $json : [],
        ];
    }

    private function issuePathaoToken(string $base): string
    {
        $clientId = StoreSetting::getValue('pathao_client_id');
        $clientSecret = StoreSetting::getValue('pathao_client_secret');
        $username = StoreSetting::getValue('pathao_username');
        $password = StoreSetting::getValue('pathao_password');

        if ($clientId === '' || $clientSecret === '' || $username === '' || $password === '') {
            throw new RuntimeException('Pathao API error: Missing Client ID, Client Secret, Username, or Password.');
        }

        $cacheKey = 'pathao_token_'.md5($base.$clientId.$username);
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $res = Http::timeout(12)->acceptJson()->post("{$base}/aladdin/api/v1/issue-token", [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'grant_type' => 'password',
            'username' => $username,
            'password' => $password,
        ]);

        $json = $res->json();
        if (! $res->successful() || empty($json['access_token'])) {
            $err = is_array($json) ? ($json['message'] ?? json_encode($json)) : $res->body();

            throw new RuntimeException("Pathao OAuth token failed (HTTP {$res->status()}): {$err}");
        }

        $token = (string) $json['access_token'];
        $ttl = max(300, min(86400, (int) ($json['expires_in'] ?? 3600) - 120));
        Cache::put($cacheKey, $token, now()->addSeconds($ttl));

        return $token;
    }

    /**
     * @return array{courier_status: string, raw: array<string, mixed>}
     */
    private function trackPathao(Order $order): array
    {
        $base = rtrim(StoreSetting::getValue('pathao_base_url', 'https://api-hermes.pathao.com'), '/');
        $token = $this->issuePathaoToken($base);

        $res = Http::timeout(12)->withToken($token)->acceptJson()
            ->get("{$base}/aladdin/api/v1/orders/".urlencode((string) $order->tracking_code).'/info');

        $json = $res->json();
        if (! $res->successful() || ! is_array($json)) {
            throw new RuntimeException("Pathao tracking error (HTTP {$res->status()}): ".$res->body());
        }

        $rawStatus = strtolower((string) ($json['data']['order_status_slug'] ?? $json['data']['order_status'] ?? 'in_transit'));

        return [
            'courier_status' => $this->mapCarrierStatus($rawStatus),
            'raw' => $json,
        ];
    }

    /**
     * @return array{tracking_code: string, raw: array<string, mixed>}
     */
    private function dispatchSteadfast(Order $order): array
    {
        $base = rtrim(StoreSetting::getValue('steadfast_base_url', 'https://portal.packzy.com/api/v1'), '/');
        $apiKey = StoreSetting::getValue('steadfast_api_key');
        $secretKey = StoreSetting::getValue('steadfast_secret_key');

        if ($apiKey === '' || $secretKey === '') {
            throw new RuntimeException('Steadfast API error: Missing Api-Key or Secret-Key.');
        }

        $codAmount = (float) ($order->due_amount > 0 ? $order->due_amount : 0);

        $response = Http::timeout(12)
            ->withHeaders([
                'Api-Key' => $apiKey,
                'Secret-Key' => $secretKey,
            ])
            ->acceptJson()
            ->post("{$base}/create_order", [
                'invoice' => $order->order_number,
                'recipient_name' => mb_substr($order->customer_name, 0, 100),
                'recipient_phone' => $order->customer_phone,
                'recipient_address' => trim("{$order->shipping_address}, {$order->area}, {$order->district}"),
                'cod_amount' => $codAmount,
                'note' => (string) ($order->notes ?? ''),
            ]);

        $json = $response->json();
        if (! $response->successful() || empty($json['consignment']['tracking_code'])) {
            $msg = is_array($json) ? ($json['message'] ?? json_encode($json)) : $response->body();

            throw new RuntimeException("Steadfast API rejected {$order->order_number} (HTTP {$response->status()}): {$msg}");
        }

        return [
            'tracking_code' => (string) $json['consignment']['tracking_code'],
            'raw' => is_array($json) ? $json : [],
        ];
    }

    /**
     * @return array{courier_status: string, raw: array<string, mixed>}
     */
    private function trackSteadfast(Order $order): array
    {
        $base = rtrim(StoreSetting::getValue('steadfast_base_url', 'https://portal.packzy.com/api/v1'), '/');
        $apiKey = StoreSetting::getValue('steadfast_api_key');
        $secretKey = StoreSetting::getValue('steadfast_secret_key');

        if ($apiKey === '' || $secretKey === '') {
            throw new RuntimeException('Steadfast API error: Missing Api-Key or Secret-Key.');
        }

        $res = Http::timeout(12)
            ->withHeaders(['Api-Key' => $apiKey, 'Secret-Key' => $secretKey])
            ->acceptJson()
            ->get("{$base}/status_by_invoice/".urlencode($order->order_number));

        $json = $res->json();
        if (! $res->successful() || ! is_array($json)) {
            throw new RuntimeException("Steadfast tracking error (HTTP {$res->status()}): ".$res->body());
        }

        $rawStatus = strtolower((string) ($json['delivery_status'] ?? 'pending'));

        return [
            'courier_status' => $this->mapCarrierStatus($rawStatus),
            'raw' => $json,
        ];
    }

    /**
     * @return array{tracking_code: string, raw: array<string, mixed>}
     */
    private function dispatchRedx(Order $order): array
    {
        $base = rtrim(StoreSetting::getValue('redx_base_url', 'https://openapi.redx.com.bd/v1.0.0-beta'), '/');
        $token = StoreSetting::getValue('redx_api_token');
        $pickupStoreId = (int) StoreSetting::getValue('redx_pickup_store_id', '0');

        if ($token === '' || $pickupStoreId <= 0) {
            throw new RuntimeException('RedX API error: Missing API-ACCESS-TOKEN JWT or Pickup Store ID.');
        }

        $areaId = $this->resolveRedxAreaId($base, $token, (string) $order->area, (string) $order->district);
        $codAmount = (float) ($order->due_amount > 0 ? $order->due_amount : 0);

        $response = Http::timeout(12)
            ->withHeaders(['API-ACCESS-TOKEN' => 'Bearer '.$token])
            ->acceptJson()
            ->post("{$base}/parcel", [
                'pickup_store_id' => $pickupStoreId,
                'merchant_invoice_id' => $order->order_number,
                'cash_collection_amount' => $codAmount,
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'customer_address' => trim("{$order->shipping_address}, {$order->area}, {$order->district}"),
                'delivery_area' => $order->area ?: $order->district,
                'delivery_area_id' => $areaId,
                'parcel_weight' => 500,
                'value' => (float) $order->total,
                'instruction' => (string) ($order->notes ?? ''),
            ]);

        $json = $response->json();
        if (! $response->successful() || empty($json['tracking_id'])) {
            $msg = is_array($json) ? ($json['message'] ?? json_encode($json)) : $response->body();

            throw new RuntimeException("RedX API rejected {$order->order_number} (HTTP {$response->status()}): {$msg}");
        }

        return [
            'tracking_code' => (string) $json['tracking_id'],
            'raw' => is_array($json) ? $json : [],
        ];
    }

    private function resolveRedxAreaId(string $base, string $token, string $areaName, string $district): int
    {
        $areas = Cache::remember('redx_areas_'.md5($base), now()->addHours(12), function () use ($base, $token): array {
            $res = Http::timeout(10)->withHeaders(['API-ACCESS-TOKEN' => 'Bearer '.$token])->get("{$base}/areas");

            return $res->successful() ? (array) ($res->json('areas') ?? []) : [];
        });

        $needle = strtolower(trim($areaName));
        foreach ($areas as $area) {
            if (! is_array($area)) {
                continue;
            }
            $name = strtolower((string) ($area['name'] ?? ''));
            if ($needle !== '' && ($name === $needle || str_contains($name, $needle))) {
                return (int) ($area['id'] ?? 1);
            }
        }

        $distNeedle = strtolower(trim($district));
        foreach ($areas as $area) {
            if (! is_array($area)) {
                continue;
            }
            if (strtolower((string) ($area['district_name'] ?? '')) === $distNeedle) {
                return (int) ($area['id'] ?? 1);
            }
        }

        return max(1, StoreSetting::intVal('redx_default_area_id', 1));
    }

    /**
     * @return array{courier_status: string, raw: array<string, mixed>}
     */
    private function trackRedx(Order $order): array
    {
        $base = rtrim(StoreSetting::getValue('redx_base_url', 'https://openapi.redx.com.bd/v1.0.0-beta'), '/');
        $token = StoreSetting::getValue('redx_api_token');
        if ($token === '') {
            throw new RuntimeException('RedX API error: Missing API-ACCESS-TOKEN.');
        }

        $res = Http::timeout(12)
            ->withHeaders(['API-ACCESS-TOKEN' => 'Bearer '.$token])
            ->acceptJson()
            ->get("{$base}/parcel/info/".urlencode((string) $order->tracking_code));

        $json = $res->json();
        if (! $res->successful() || ! is_array($json)) {
            throw new RuntimeException("RedX tracking error (HTTP {$res->status()}): ".$res->body());
        }

        $rawStatus = strtolower((string) ($json['parcel']['status'] ?? 'in_transit'));

        return [
            'courier_status' => $this->mapCarrierStatus($rawStatus),
            'raw' => $json,
        ];
    }

    /**
     * @return array{tracking_code: string, raw: array<string, mixed>}
     */
    private function dispatchCarryBee(Order $order): array
    {
        $base = rtrim(StoreSetting::getValue('carrybee_base_url', 'https://merchant-api.carrybee.com'), '/');
        $clientId = StoreSetting::getValue('carrybee_client_id');
        $clientSecret = StoreSetting::getValue('carrybee_client_secret');
        $clientContext = StoreSetting::getValue('carrybee_client_context');
        $storeId = StoreSetting::getValue('carrybee_store_id');

        if ($clientId === '' || $clientSecret === '' || $storeId === '') {
            throw new RuntimeException('CarryBee API error: Missing Client ID, Client Secret, or Store ID.');
        }

        $response = Http::timeout(12)
            ->withHeaders([
                'Client-ID' => $clientId,
                'Client-Secret' => $clientSecret,
                'Client-Context' => $clientContext,
            ])
            ->acceptJson()
            ->post("{$base}/api/v2/orders", [
                'store_id' => $storeId,
                'merchant_order_id' => $order->order_number,
                'recipient_name' => $order->customer_name,
                'recipient_phone' => $order->customer_phone,
                'recipient_address' => trim("{$order->shipping_address}, {$order->area}, {$order->district}"),
                'collectable_amount' => (float) ($order->due_amount > 0 ? $order->due_amount : 0),
                'delivery_type' => 1,
                'product_type' => 1,
            ]);

        $json = $response->json();
        $code = $json['data']['consignment_id'] ?? $json['consignment_id'] ?? null;
        if (! $response->successful() || ! $code) {
            $msg = is_array($json) ? ($json['message'] ?? json_encode($json)) : $response->body();

            throw new RuntimeException("CarryBee API rejected {$order->order_number} (HTTP {$response->status()}): {$msg}");
        }

        return [
            'tracking_code' => (string) $code,
            'raw' => is_array($json) ? $json : [],
        ];
    }

    /**
     * @return array{tracking_code: string, raw: array<string, mixed>}
     */
    private function dispatchPaperfly(Order $order): array
    {
        $base = rtrim(StoreSetting::getValue('paperfly_base_url', 'https://api.paperfly.com.bd'), '/');
        $user = StoreSetting::getValue('paperfly_username');
        $pass = StoreSetting::getValue('paperfly_password');
        $key = StoreSetting::getValue('paperfly_api_key');

        if ($key === '' || $user === '' || $pass === '') {
            throw new RuntimeException('Paperfly API error: Missing paperflykey, username, or password.');
        }

        $response = Http::timeout(12)
            ->withBasicAuth($user, $pass)
            ->withHeaders(['paperflykey' => $key])
            ->acceptJson()
            ->post("{$base}/merchant/api/service/new_order.php", [
                'merOrderRef' => $order->order_number,
                'pickMerchantName' => StoreSetting::getValue('store_name', 'DeshiBazar'),
                'pickMerchantAddress' => StoreSetting::getValue('store_address', 'Dhaka'),
                'pickMerchantThana' => 'Banani',
                'pickMerchantDistrict' => 'Dhaka',
                'pickupMerchantPhone' => StoreSetting::getValue('support_phone', '01711000888'),
                'productSizeWeight' => 'standard',
                'ProductBrief' => 'Retail order '.$order->order_number,
                'packagePrice' => (string) ($order->due_amount > 0 ? $order->due_amount : 0),
                'deliveryOption' => 'regular',
                'custname' => $order->customer_name,
                'custaddress' => trim("{$order->shipping_address}, {$order->area}"),
                'customerThana' => $order->area ?: $order->district,
                'customerDistrict' => $order->district,
                'custPhone' => $order->customer_phone,
                'max_weight' => '0.5',
            ]);

        $json = $response->json();
        $code = $json['success']['tracking_number'] ?? $json['tracking_number'] ?? null;
        if (! $response->successful() || ! $code) {
            $msg = is_array($json) ? json_encode($json) : $response->body();

            throw new RuntimeException("Paperfly API rejected {$order->order_number} (HTTP {$response->status()}): {$msg}");
        }

        return [
            'tracking_code' => (string) $code,
            'raw' => is_array($json) ? $json : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    private function persistDispatch(Order $order, string $courierKey, string $trackingCode, array $raw): void
    {
        $nextOrderStatus = in_array($order->order_status, ['pending', 'confirmed', 'processing'], true)
            ? 'shipped'
            : $order->order_status;

        $order->update([
            'courier_name' => $courierKey,
            'tracking_code' => $trackingCode,
            'courier_status' => 'in_transit',
            'courier_synced_at' => now(),
            'courier_api_response' => $raw,
            'order_status' => $nextOrderStatus,
        ]);
    }

    private function mapCarrierStatus(string $raw): string
    {
        return match (true) {
            str_contains($raw, 'delivered') && ! str_contains($raw, 'partial') => 'delivered',
            str_contains($raw, 'out_for_delivery') || str_contains($raw, 'assigned_for_delivery') || str_contains($raw, 'delivery_ongoing') => 'out_for_delivery',
            str_contains($raw, 'return') => 'returned',
            str_contains($raw, 'cancel') || str_contains($raw, 'fail') => 'failed',
            str_contains($raw, 'hold') || str_contains($raw, 'reschedule') => 'rescheduled',
            str_contains($raw, 'pending') || str_contains($raw, 'review') || str_contains($raw, 'pickup') => 'pending',
            default => 'in_transit',
        };
    }
}
