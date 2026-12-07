<?php

namespace App\Services;

use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Live payment gateway client for SSLCommerz v4 and bKash Tokenized Checkout v1.2.0-beta.
 */
class PaymentGatewayService
{
    public function isSslCommerzConfigured(): bool
    {
        return StoreSetting::bool('sslcommerz_enabled')
            && StoreSetting::getValue('sslcommerz_store_id') !== ''
            && StoreSetting::getValue('sslcommerz_store_passwd') !== '';
    }

    public function isBkashApiConfigured(): bool
    {
        return StoreSetting::bool('bkash_api_enabled')
            && StoreSetting::getValue('bkash_app_key') !== ''
            && StoreSetting::getValue('bkash_app_secret') !== ''
            && StoreSetting::getValue('bkash_username') !== ''
            && StoreSetting::getValue('bkash_password') !== '';
    }

    /**
     * Initiate a real SSLCommerz v4 hosted checkout session and return the GatewayPageURL.
     *
     * @return array{gateway_url: string, session_key: string}
     */
    public function initiateSslCommerz(Order $order): array
    {
        if (! $this->isSslCommerzConfigured()) {
            throw new RuntimeException('SSLCommerz gateway is not configured with live Store ID and Store Password.');
        }

        $baseUrl = StoreSetting::bool('sslcommerz_live')
            ? 'https://securepay.sslcommerz.com'
            : 'https://sandbox.sslcommerz.com';

        $response = Http::timeout(15)->asForm()->post("{$baseUrl}/gwprocess/v4/api.php", [
            'store_id' => StoreSetting::getValue('sslcommerz_store_id'),
            'store_passwd' => StoreSetting::getValue('sslcommerz_store_passwd'),
            'total_amount' => number_format((float) $order->total, 2, '.', ''),
            'currency' => StoreSetting::getValue('currency_code', 'BDT'),
            'tran_id' => $order->order_number,
            'success_url' => route('payment.sslcommerz.success'),
            'fail_url' => route('payment.sslcommerz.fail'),
            'cancel_url' => route('payment.sslcommerz.cancel'),
            'cus_name' => $order->customer_name,
            'cus_email' => $order->customer_email ?: 'customer@deshibazar.com',
            'cus_add1' => $order->shipping_address,
            'cus_city' => $order->district,
            'cus_country' => 'Bangladesh',
            'cus_phone' => $order->customer_phone,
            'shipping_method' => 'Courier',
            'product_name' => 'Order '.$order->order_number,
            'product_category' => 'Ecommerce',
            'product_profile' => 'general',
        ]);

        $json = $response->json();
        if (! $response->successful() || empty($json['GatewayPageURL'])) {
            $err = is_array($json) ? ($json['failedreason'] ?? json_encode($json)) : $response->body();

            throw new RuntimeException("SSLCommerz session error: {$err}");
        }

        $sessionKey = (string) ($json['sessionkey'] ?? '');
        if ($sessionKey !== '') {
            $order->update(['gateway_session_id' => $sessionKey]);
        }

        return [
            'gateway_url' => (string) $json['GatewayPageURL'],
            'session_key' => $sessionKey,
        ];
    }

    /**
     * Validate an SSLCommerz callback val_id against SSLCommerz validationserverAPI.php.
     *
     * @return array<string, mixed>|null
     */
    public function validateSslCommerz(string $valId): ?array
    {
        if (! $this->isSslCommerzConfigured()) {
            return null;
        }

        $baseUrl = StoreSetting::bool('sslcommerz_live')
            ? 'https://securepay.sslcommerz.com'
            : 'https://sandbox.sslcommerz.com';

        $res = Http::timeout(15)->get("{$baseUrl}/validator/api/validationserverAPI.php", [
            'val_id' => $valId,
            'store_id' => StoreSetting::getValue('sslcommerz_store_id'),
            'store_passwd' => StoreSetting::getValue('sslcommerz_store_passwd'),
            'v' => '1',
            'format' => 'json',
        ]);

        $json = $res->json();
        if (! $res->successful() || ! is_array($json)) {
            return null;
        }

        $status = strtoupper((string) ($json['status'] ?? ''));

        return in_array($status, ['VALID', 'VALIDATED'], true) ? $json : null;
    }

    /**
     * Initiate a real bKash Tokenized Checkout create call and return bkashURL.
     *
     * @return array{bkash_url: string, payment_id: string}
     */
    public function initiateBkashCheckout(Order $order): array
    {
        if (! $this->isBkashApiConfigured()) {
            throw new RuntimeException('bKash Tokenized API is not configured.');
        }

        $baseUrl = StoreSetting::bool('bkash_live')
            ? 'https://tokenized.pay.bka.sh/v1.2.0-beta/tokenized/checkout'
            : 'https://tokenized.sandbox.bka.sh/v1.2.0-beta/tokenized/checkout';

        $appKey = StoreSetting::getValue('bkash_app_key');
        $grant = Http::timeout(15)
            ->withHeaders([
                'username' => StoreSetting::getValue('bkash_username'),
                'password' => StoreSetting::getValue('bkash_password'),
            ])
            ->acceptJson()
            ->post("{$baseUrl}/token/grant", [
                'app_key' => $appKey,
                'app_secret' => StoreSetting::getValue('bkash_app_secret'),
            ]);

        $idToken = (string) ($grant->json('id_token') ?? '');
        if (! $grant->successful() || $idToken === '') {
            throw new RuntimeException('bKash Token Grant failed: '.$grant->body());
        }

        $create = Http::timeout(15)
            ->withHeaders([
                'Authorization' => $idToken,
                'X-APP-Key' => $appKey,
            ])
            ->acceptJson()
            ->post("{$baseUrl}/create", [
                'mode' => '0011',
                'payerReference' => $order->customer_phone,
                'callbackURL' => route('payment.bkash.callback'),
                'amount' => number_format((float) $order->total, 2, '.', ''),
                'currency' => 'BDT',
                'intent' => 'sale',
                'merchantInvoiceNumber' => $order->order_number,
            ]);

        $json = $create->json();
        if (! $create->successful() || empty($json['bkashURL']) || empty($json['paymentID'])) {
            $err = is_array($json) ? ($json['statusMessage'] ?? json_encode($json)) : $create->body();

            throw new RuntimeException("bKash Payment Create failed: {$err}");
        }

        $order->update(['gateway_session_id' => (string) $json['paymentID']]);

        return [
            'bkash_url' => (string) $json['bkashURL'],
            'payment_id' => (string) $json['paymentID'],
        ];
    }

    /**
     * Execute an authorized bKash paymentID after callback redirect.
     *
     * @return array<string, mixed>|null
     */
    public function executeBkashPayment(string $paymentId): ?array
    {
        if (! $this->isBkashApiConfigured()) {
            return null;
        }

        $baseUrl = StoreSetting::bool('bkash_live')
            ? 'https://tokenized.pay.bka.sh/v1.2.0-beta/tokenized/checkout'
            : 'https://tokenized.sandbox.bka.sh/v1.2.0-beta/tokenized/checkout';

        $appKey = StoreSetting::getValue('bkash_app_key');
        $grant = Http::timeout(15)
            ->withHeaders([
                'username' => StoreSetting::getValue('bkash_username'),
                'password' => StoreSetting::getValue('bkash_password'),
            ])
            ->acceptJson()
            ->post("{$baseUrl}/token/grant", [
                'app_key' => $appKey,
                'app_secret' => StoreSetting::getValue('bkash_app_secret'),
            ]);

        $idToken = (string) ($grant->json('id_token') ?? '');
        if (! $grant->successful() || $idToken === '') {
            return null;
        }

        $exec = Http::timeout(15)
            ->withHeaders([
                'Authorization' => $idToken,
                'X-APP-Key' => $appKey,
            ])
            ->acceptJson()
            ->post("{$baseUrl}/execute", ['paymentID' => $paymentId]);

        $json = $exec->json();

        return $exec->successful() && is_array($json) && (($json['transactionStatus'] ?? '') === 'Completed')
            ? $json
            : null;
    }
}
