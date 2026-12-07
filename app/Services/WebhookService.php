<?php

namespace App\Services;

use App\Models\StoreSetting;
use App\Models\WebhookLog;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Signed outbound webhook dispatcher with delivery logging for third-party integrations.
 */
class WebhookService
{
    public const EVENTS = [
        'order.created' => 'Order Created',
        'order.status_updated' => 'Order Status Changed',
        'payment.verified' => 'Payment Verified / Reconciled',
        'fraud.flagged' => 'Suspicious COD Order Flagged',
    ];

    /**
     * @param  array<string, mixed>  $payload
     */
    public function dispatch(string $event, array $payload): ?WebhookLog
    {
        $enabledEvents = array_filter(explode(',', StoreSetting::getValue('webhook_events', '')));
        if ($event !== 'webhook.test' && ! in_array($event, $enabledEvents, true)) {
            return null;
        }

        $targetUrl = match (true) {
            str_starts_with($event, 'payment.') => StoreSetting::getValue('webhook_payments_url') ?: StoreSetting::getValue('webhook_orders_url'),
            default => StoreSetting::getValue('webhook_orders_url'),
        };

        if (! $targetUrl || ! filter_var($targetUrl, FILTER_VALIDATE_URL)) {
            return null;
        }

        $body = json_encode([
            'event' => $event,
            'timestamp' => now()->toIso8601String(),
            'data' => $payload,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        $secret = StoreSetting::getValue('webhook_secret', '');
        $signature = $secret !== '' ? hash_hmac('sha256', $body, $secret) : '';
        $start = microtime(true);

        try {
            $response = Http::timeout(4)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-DeshiBazar-Event' => $event,
                    'X-DeshiBazar-Signature' => $signature,
                ])
                ->withBody($body, 'application/json')
                ->post($targetUrl);

            $durationMs = (int) round((microtime(true) - $start) * 1000);

            return WebhookLog::create([
                'event' => $event,
                'url' => $targetUrl,
                'status_code' => $response->status(),
                'success' => $response->successful(),
                'duration_ms' => $durationMs,
                'payload_summary' => mb_substr($body, 0, 500),
                'response_body' => mb_substr($response->body(), 0, 500),
            ]);
        } catch (Throwable $e) {
            $durationMs = (int) round((microtime(true) - $start) * 1000);

            return WebhookLog::create([
                'event' => $event,
                'url' => $targetUrl,
                'status_code' => 0,
                'success' => false,
                'duration_ms' => $durationMs,
                'payload_summary' => mb_substr($body, 0, 500),
                'response_body' => mb_substr($e->getMessage(), 0, 500),
            ]);
        }
    }
}
