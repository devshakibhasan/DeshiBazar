<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Persistent key-value store settings for VAT/tax, invoices, currency, locale, inventory rules, and store policies.
 */
#[Fillable(['key', 'value'])]
class StoreSetting extends Model
{
    public const DEFAULTS = [
        'store_name' => 'DeshiBazar Bangladesh',
        'store_tagline' => 'Curated Bangladeshi Craft, Fashion & Smart Tech',
        'support_phone' => '01711-000888',
        'support_email' => 'support@deshibazar.com',
        'store_address' => 'House 24, Road 11, Banani, Dhaka-1213, Bangladesh',
        'whatsapp_number' => '8801711000888',
        'facebook_url' => 'https://facebook.com/deshibazarbd',
        'instagram_url' => 'https://instagram.com/deshibazarbd',
        'return_policy' => '7-day easy return or size exchange for unused items with original packaging.',
        'privacy_policy' => 'Customer phone numbers and addresses are strictly protected and used only for parcel delivery.',
        'terms_conditions' => 'Cash on Delivery, bKash, and Nagad orders are confirmed prior to courier dispatch across all 64 districts.',
        'vat_enabled' => '0',
        'vat_rate' => '5',
        'vat_bin' => 'BIN-004519823-0102',
        'invoice_logo' => '',
        'invoice_footer_terms' => 'Thank you for shopping with DeshiBazar! Retain this invoice for 7-day easy exchange or warranty claims.',
        'currency_code' => 'BDT',
        'currency_symbol' => '৳',
        'default_locale' => 'en',
        'auto_hide_out_of_stock' => '0',
        'low_stock_threshold' => '10',
        'shipping_inside_dhaka_fee' => '60',
        'shipping_inside_dhaka_free_over' => '3000',
        'shipping_sub_dhaka_fee' => '90',
        'shipping_sub_dhaka_free_over' => '4000',
        'shipping_outside_dhaka_fee' => '120',
        'shipping_outside_dhaka_free_over' => '5000',
        'default_courier' => 'Steadfast',
        'courier_sandbox_mode' => '0',
        'pathao_base_url' => 'https://api-hermes.pathao.com',
        'pathao_client_id' => '',
        'pathao_client_secret' => '',
        'pathao_username' => '',
        'pathao_password' => '',
        'pathao_store_id' => '',
        'steadfast_base_url' => 'https://portal.packzy.com/api/v1',
        'steadfast_api_key' => '',
        'steadfast_secret_key' => '',
        'redx_base_url' => 'https://openapi.redx.com.bd/v1.0.0-beta',
        'redx_api_token' => '',
        'redx_pickup_store_id' => '',
        'redx_default_area_id' => '1',
        'carrybee_base_url' => 'https://merchant-api.carrybee.com',
        'carrybee_client_id' => '',
        'carrybee_client_secret' => '',
        'carrybee_client_context' => '',
        'carrybee_store_id' => '',
        'paperfly_base_url' => 'https://api.paperfly.com.bd',
        'paperfly_username' => '',
        'paperfly_password' => '',
        'paperfly_api_key' => '',
        'fraud_high_cod_threshold' => '5000',
        'fraud_repeat_hours' => '24',
        'fraud_auto_hold_high_risk' => '1',
        'fraud_api_provider' => 'bdcourier',
        'fraud_api_url' => 'https://bdcourier.com/api/courier-check',
        'fraud_api_key' => '',
        'fraud_api_auto_check' => '1',
        'bkash_merchant' => '01711-000888',
        'nagad_merchant' => '01811-000999',
        'rocket_merchant' => '01611-000777',
        'upay_merchant' => '01911-000666',
        'sslcommerz_enabled' => '0',
        'sslcommerz_store_id' => '',
        'sslcommerz_store_passwd' => '',
        'sslcommerz_live' => '1',
        'bkash_api_enabled' => '0',
        'bkash_app_key' => '',
        'bkash_app_secret' => '',
        'bkash_username' => '',
        'bkash_password' => '',
        'bkash_live' => '1',
        'two_factor_enforce_admin' => '0',
        'fb_pixel_enabled' => '0',
        'fb_pixel_id' => '',
        'ga_enabled' => '0',
        'ga_measurement_id' => '',
        'api_access_token' => '',
        'webhook_orders_url' => '',
        'webhook_payments_url' => '',
        'webhook_secret' => '',
        'webhook_events' => 'order.created,order.status_updated,payment.verified,fraud.flagged',
    ];

    /** @var array<string, string>|null */
    private static ?array $cache = null;

    public static function flushCache(): void
    {
        self::$cache = null;
    }

    /**
     * @return array<string, string>
     */
    public static function allSettings(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $merged = self::DEFAULTS;
        if (Schema::hasTable('store_settings')) {
            foreach (self::query()->pluck('value', 'key')->all() as $k => $v) {
                $merged[$k] = (string) ($v ?? '');
            }
        }

        self::$cache = $merged;

        return $merged;
    }

    public static function getValue(string $key, ?string $fallback = null): string
    {
        $all = self::allSettings();

        return $all[$key] ?? ($fallback ?? '');
    }

    public static function bool(string $key): bool
    {
        return self::getValue($key, '0') === '1';
    }

    public static function intVal(string $key, int $default = 0): int
    {
        return (int) self::getValue($key, (string) $default);
    }

    public static function floatVal(string $key, float $default = 0.0): float
    {
        return (float) self::getValue($key, (string) $default);
    }

    /**
     * @param  array<string, string|int|float|null>  $pairs
     */
    public static function setMany(array $pairs): void
    {
        foreach ($pairs as $k => $v) {
            self::updateOrCreate(
                ['key' => $k],
                ['value' => $v === null ? '' : (string) $v]
            );
        }

        self::flushCache();
    }
}
