<?php

namespace App\Services;

use App\Models\LostCustomer;
use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Real-time Cash-on-Delivery fraud analyzer combining live external BD Courier API lookups with local order history.
 */
class FraudDetectionService
{
    /**
     * Summarize prior delivery performance from the store database for a Bangladeshi mobile number.
     *
     * @return array{
     *     total_orders: int,
     *     delivered: int,
     *     failed_or_cancelled: int,
     *     recent_orders_count: int,
     *     success_rate: int
     * }
     */
    public function customerPhoneStats(string $phone, ?int $excludeOrderId = null): array
    {
        $normalized = LostCustomer::normalizeBdPhone($phone) ?? trim($phone);
        $repeatHours = max(1, StoreSetting::intVal('fraud_repeat_hours', 24));

        $query = Order::query()->where(function ($q) use ($normalized, $phone): void {
            $q->where('customer_phone', $normalized)->orWhere('customer_phone', trim($phone));
            if (strlen($normalized) === 11) {
                $q->orWhere('customer_phone', '+88'.$normalized);
            }
        });

        if ($excludeOrderId !== null) {
            $query->where('id', '!=', $excludeOrderId);
        }

        $orders = $query->get(['id', 'order_status', 'courier_status', 'created_at']);
        $delivered = $orders->filter(fn (Order $o): bool => $o->order_status === 'delivered' || $o->courier_status === 'delivered')->count();
        $failedOrCancelled = $orders->filter(fn (Order $o): bool => $o->order_status === 'cancelled' || in_array($o->courier_status, ['failed', 'returned'], true))->count();
        $cutoff = now()->subHours($repeatHours);
        $recent = $orders->filter(fn (Order $o): bool => $o->created_at !== null && $o->created_at->gte($cutoff))->count();

        $decided = $delivered + $failedOrCancelled;
        $successRate = $decided > 0 ? (int) round(($delivered / $decided) * 100) : 100;

        return [
            'total_orders' => $orders->count(),
            'delivered' => $delivered,
            'failed_or_cancelled' => $failedOrCancelled,
            'recent_orders_count' => $recent,
            'success_rate' => $successRate,
        ];
    }

    /**
     * Query external nationwide Bangladesh courier fraud check API (BD Courier / FraudBD / Custom) using real HTTP request.
     *
     * @return array{
     *     ok: bool,
     *     configured: bool,
     *     provider: string,
     *     phone: string,
     *     total_parcels: int,
     *     total_delivered: int,
     *     total_cancelled: int,
     *     success_ratio: float,
     *     couriers: array<string, array{name: string, total: int, delivered: int, cancelled: int, ratio: float}>,
     *     error: ?string,
     *     checked_at: string
     * }
     */
    public function queryExternalCourierApi(string $phone): array
    {
        $normalized = LostCustomer::normalizeBdPhone($phone) ?? trim($phone);
        $provider = StoreSetting::getValue('fraud_api_provider', 'bdcourier');
        $apiKey = trim(StoreSetting::getValue('fraud_api_key'));
        $apiUrl = trim(StoreSetting::getValue('fraud_api_url', 'https://bdcourier.com/api/courier-check'));

        $baseResult = [
            'ok' => false,
            'configured' => $apiKey !== '' && $apiUrl !== '',
            'provider' => $provider,
            'phone' => $normalized,
            'total_parcels' => 0,
            'total_delivered' => 0,
            'total_cancelled' => 0,
            'success_ratio' => 0.0,
            'couriers' => [],
            'error' => null,
            'checked_at' => now()->toDateTimeString(),
        ];

        if ($apiKey === '' || $apiUrl === '') {
            $baseResult['error'] = 'Real Fraud Checker API key is not configured. Save your BD Courier or FraudBD API Key to enable cross-courier parcel verification.';

            return $baseResult;
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Authorization' => 'Bearer '.$apiKey,
                    'api_key' => $apiKey,
                ])
                ->acceptJson()
                ->post($apiUrl, [
                    'phone' => $normalized,
                    'phone_number' => $normalized,
                ]);

            $json = $response->json();
            if (! $response->successful() || ! is_array($json)) {
                $errMsg = is_array($json) ? ($json['message'] ?? json_encode($json)) : $response->body();
                $baseResult['error'] = "Courier Fraud API HTTP {$response->status()}: ".mb_substr((string) $errMsg, 0, 200);

                return $baseResult;
            }

            $data = is_array($json['data'] ?? null) ? $json['data'] : $json;
            $rawCouriers = is_array($data['courierData'] ?? null)
                ? $data['courierData']
                : (is_array($data['couriers'] ?? null) ? $data['couriers'] : []);

            $couriers = [];
            $sumTotal = 0;
            $sumDelivered = 0;
            $sumCancelled = 0;

            foreach ($rawCouriers as $key => $row) {
                if (! is_array($row)) {
                    continue;
                }
                $total = (int) ($row['total_parcel'] ?? $row['total'] ?? 0);
                $delivered = (int) ($row['success_parcel'] ?? $row['delivered'] ?? 0);
                $cancelled = (int) ($row['cancelled_parcel'] ?? $row['cancel_parcel'] ?? $row['cancelled'] ?? 0);
                $ratio = isset($row['success_ratio'])
                    ? (float) $row['success_ratio']
                    : ($total > 0 ? round(($delivered / $total) * 100, 1) : 0.0);

                $couriers[(string) $key] = [
                    'name' => (string) ($row['name'] ?? ucfirst((string) $key)),
                    'total' => $total,
                    'delivered' => $delivered,
                    'cancelled' => $cancelled,
                    'ratio' => $ratio,
                ];

                $sumTotal += $total;
                $sumDelivered += $delivered;
                $sumCancelled += $cancelled;
            }

            $summary = is_array($data['summary'] ?? null) ? $data['summary'] : [];
            $totalParcels = (int) ($summary['total_parcels'] ?? $sumTotal);
            $totalDelivered = (int) ($summary['total_delivered'] ?? $sumDelivered);
            $totalCancelled = (int) ($summary['total_cancelled'] ?? $sumCancelled);
            $successRatio = isset($summary['overall_success_ratio'])
                ? (float) $summary['overall_success_ratio']
                : ($totalParcels > 0 ? round(($totalDelivered / $totalParcels) * 100, 1) : 100.0);

            $baseResult['ok'] = true;
            $baseResult['total_parcels'] = $totalParcels;
            $baseResult['total_delivered'] = $totalDelivered;
            $baseResult['total_cancelled'] = $totalCancelled;
            $baseResult['success_ratio'] = $successRatio;
            $baseResult['couriers'] = $couriers;

            return $baseResult;
        } catch (Throwable $e) {
            $baseResult['error'] = 'Courier Fraud API connection failed: '.$e->getMessage();

            return $baseResult;
        }
    }

    /**
     * Evaluate and persist risk score, local signals, and optional external courier API report on an order.
     *
     * @return array{score: int, level: string, flags: list<string>, status: string, external: ?array}
     */
    public function assessOrder(Order $order, bool $preserveReviewed = true, bool $forceExternal = false): array
    {
        $stats = $this->customerPhoneStats((string) $order->customer_phone, $order->id);
        $score = 0;
        $flags = [];

        if ($stats['recent_orders_count'] >= 1) {
            $score += 30;
            $flags[] = "Repeated order from same phone ({$stats['recent_orders_count']} other recent order(s))";
        }

        if ($stats['failed_or_cancelled'] >= 1) {
            $penalty = min(50, $stats['failed_or_cancelled'] * 30);
            $score += $penalty;
            $flags[] = "Prior failed/cancelled deliveries ({$stats['failed_or_cancelled']})";
        }

        $addressLen = mb_strlen(trim((string) $order->shipping_address));
        if ($addressLen < 15 || ! preg_match('/\d/', (string) $order->shipping_address)) {
            $score += 25;
            $flags[] = 'Incomplete street/house/road address details';
        }

        if (trim((string) $order->area) === '') {
            $score += 20;
            $flags[] = 'Missing Thana / Area selection';
        }

        $highCodThreshold = max(500.0, StoreSetting::floatVal('fraud_high_cod_threshold', 5000.0));
        $dueCod = (float) ($order->due_amount > 0 ? $order->due_amount : $order->total);
        if ($order->payment_method === 'cod' && (float) $order->paid_amount <= 0 && $dueCod >= $highCodThreshold) {
            $score += 25;
            $flags[] = 'High-value unpaid COD order (over '.number_format($highCodThreshold, 0).')';
        }

        if ($stats['delivered'] >= 2 && $stats['failed_or_cancelled'] === 0) {
            $score = max(0, $score - 20);
        }

        $externalReport = $order->external_fraud_report;
        $externalCheckedAt = $order->external_fraud_checked_at;
        $autoExternal = StoreSetting::bool('fraud_api_auto_check') && StoreSetting::getValue('fraud_api_key') !== '';

        if ($forceExternal || ($autoExternal && $externalReport === null)) {
            $externalReport = $this->queryExternalCourierApi((string) $order->customer_phone);
            $externalCheckedAt = now();
        }

        if (is_array($externalReport) && ($externalReport['ok'] ?? false)) {
            $extCancelled = (int) ($externalReport['total_cancelled'] ?? 0);
            $extTotal = (int) ($externalReport['total_parcels'] ?? 0);
            $extRatio = (float) ($externalReport['success_ratio'] ?? 100.0);

            if ($extTotal > 0 && ($extCancelled >= 2 || $extRatio < 75.0)) {
                $score += $extRatio < 50.0 ? 45 : 30;
                $flags[] = "External Courier History Warning: {$extCancelled} cancelled/returned of {$extTotal} parcel(s) ({$extRatio}% delivery rate)";
            } elseif ($extTotal >= 3 && $extRatio >= 90.0) {
                $score = max(0, $score - 15);
            }
        }

        $level = match (true) {
            $score >= 50 => 'high',
            $score >= 25 => 'medium',
            default => 'low',
        };

        $fraudStatus = $order->fraud_status;
        if (! $preserveReviewed || ! in_array($order->fraud_status, ['verified', 'blocked'], true)) {
            $fraudStatus = $level === 'low' ? 'clear' : 'flagged';
        }

        $order->update([
            'risk_score' => min(100, $score),
            'risk_level' => $level,
            'risk_flags' => $flags,
            'fraud_status' => $fraudStatus,
            'external_fraud_report' => $externalReport,
            'external_fraud_checked_at' => $externalCheckedAt,
        ]);

        return [
            'score' => min(100, $score),
            'level' => $level,
            'flags' => $flags,
            'status' => $fraudStatus,
            'external' => $externalReport,
        ];
    }
}
