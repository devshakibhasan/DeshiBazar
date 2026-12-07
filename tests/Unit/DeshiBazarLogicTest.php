<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\LandingPage;
use App\Models\LostCustomer;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\VariantOption;
use App\Services\CartService;
use App\Services\TwoFactorService;
use App\Services\WebhookService;
use App\Support\BangladeshData;
use App\Support\StaffPermissions;
use PHPUnit\Framework\TestCase;

class DeshiBazarLogicTest extends TestCase
{
    public function test_bangladesh_divisions_cover_all_8_divisions_and_64_districts(): void
    {
        $divisions = BangladeshData::divisions();

        $this->assertCount(8, $divisions);

        $districtCount = collect($divisions)->flatten()->count();
        $this->assertSame(64, $districtCount);
    }

    public function test_bdt_currency_formatting(): void
    {
        $this->assertSame('৳ 2,490', BangladeshData::formatBdt(2490));
        $this->assertSame('৳ 60', BangladeshData::formatBdt(60));
    }

    public function test_delivery_zone_shipping_calculation_and_free_thresholds(): void
    {
        $this->assertSame(60.0, BangladeshData::calculateShipping('inside_dhaka', 1200));
        $this->assertSame(0.0, BangladeshData::calculateShipping('inside_dhaka', 3000));

        $this->assertSame(90.0, BangladeshData::calculateShipping('sub_dhaka', 1500));
        $this->assertSame(0.0, BangladeshData::calculateShipping('sub_dhaka', 4000));

        $this->assertSame(120.0, BangladeshData::calculateShipping('outside_dhaka', 2000));
        $this->assertSame(0.0, BangladeshData::calculateShipping('outside_dhaka', 5000));
    }

    public function test_product_discount_percentage_calculation(): void
    {
        $product = new Product([
            'price' => 2400,
            'compare_price' => 3000,
        ]);

        $this->assertSame(20, $product->discountPercent());

        $noDiscount = new Product(['price' => 1000, 'compare_price' => null]);
        $this->assertNull($noDiscount->discountPercent());
    }

    public function test_coupon_discount_calculations(): void
    {
        $percentCoupon = new Coupon([
            'code' => 'EID20',
            'type' => 'percent',
            'value' => 20,
            'min_order' => 1500,
            'is_active' => true,
        ]);

        $this->assertSame(0.0, $percentCoupon->calculateDiscount(1000));
        $this->assertSame(400.0, $percentCoupon->calculateDiscount(2000));

        $fixedCoupon = new Coupon([
            'code' => 'DHAKA100',
            'type' => 'fixed',
            'value' => 100,
            'min_order' => 800,
            'is_active' => true,
        ]);

        $this->assertSame(100.0, $fixedCoupon->calculateDiscount(900));
    }

    public function test_product_multi_image_gallery_deduplicates_and_resolves_urls(): void
    {
        $product = new Product([
            'image' => '/images/products/jamdani.svg',
            'gallery' => [
                '/images/products/jamdani.svg',
                '/images/products/jamdani-detail.svg',
                'https://cdn.example.com/jamdani-3.jpg',
            ],
        ]);

        $raw = $product->rawGalleryPaths();
        $this->assertSame([
            '/images/products/jamdani.svg',
            '/images/products/jamdani-detail.svg',
            'https://cdn.example.com/jamdani-3.jpg',
        ], $raw);

        $urls = $product->galleryUrls();
        $this->assertCount(3, $urls);
        $this->assertSame('https://cdn.example.com/jamdani-3.jpg', $urls[2]);

        $emptyProduct = new Product(['image' => '', 'gallery' => []]);
        $this->assertSame([Product::FALLBACK_IMAGE], $emptyProduct->rawGalleryPaths());
    }

    public function test_all_64_districts_and_division_lookup(): void
    {
        $districts = BangladeshData::allDistricts();

        $this->assertCount(64, $districts);
        $this->assertContains('Dhaka', $districts);
        $this->assertContains("Cox's Bazar", $districts);

        $this->assertSame('Chattogram', BangladeshData::divisionForDistrict("Cox's Bazar"));
        $this->assertSame('Sylhet', BangladeshData::divisionForDistrict('Sylhet'));
        $this->assertSame('Dhaka', BangladeshData::divisionForDistrict('Gazipur'));
    }

    public function test_lost_customer_bd_phone_normalization(): void
    {
        $this->assertSame('01712345678', LostCustomer::normalizeBdPhone('01712345678'));
        $this->assertSame('01712345678', LostCustomer::normalizeBdPhone('+8801712345678'));
        $this->assertSame('01819000111', LostCustomer::normalizeBdPhone('01819-000-111'));
        $this->assertNull(LostCustomer::normalizeBdPhone('0171234567'));
        $this->assertNull(LostCustomer::normalizeBdPhone('01212345678'));
    }

    public function test_every_64_district_has_related_thana_or_upazila_options(): void
    {
        $districts = BangladeshData::allDistricts();
        $thanaMap = BangladeshData::districtThanas();

        $this->assertCount(64, $thanaMap);

        foreach ($districts as $district) {
            $this->assertArrayHasKey($district, $thanaMap);
            $this->assertNotEmpty($thanaMap[$district], "Missing thanas for {$district}");
        }

        $this->assertContains('Banani', $thanaMap['Dhaka']);
        $this->assertContains('Mirpur Model', $thanaMap['Dhaka']);
        $this->assertContains('Kotwali (Sylhet)', $thanaMap['Sylhet']);
    }

    public function test_landing_page_youtube_embed_and_theme_helpers(): void
    {
        $lp = new LandingPage([
            'theme_color' => 'amber',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);

        $this->assertSame('https://www.youtube.com/embed/dQw4w9WgXcQ', $lp->youtubeEmbedUrl());
        $this->assertSame('Festive Amber & Gold', $lp->themeConfig()['label']);
    }

    public function test_product_safe_image_path_rejects_dangerous_schemes(): void
    {
        $this->assertTrue(Product::isSafeImagePath('/images/products/jamdani.svg'));
        $this->assertTrue(Product::isSafeImagePath('/storage/products/demo.png'));
        $this->assertTrue(Product::isSafeImagePath('https://cdn.example.com/item.webp'));

        $this->assertFalse(Product::isSafeImagePath('javascript:alert(1)'));
        $this->assertFalse(Product::isSafeImagePath('data:text/html,<script>alert(1)</script>'));
        $this->assertFalse(Product::isSafeImagePath('/images/../../.env'));
        $this->assertSame('/images/products/earbuds.svg', Product::resolveImageUrl('javascript:alert(1)'));
    }

    public function test_cart_service_variant_keys_and_product_default_variant_label(): void
    {
        $this->assertSame('12', CartService::makeKey(12));
        $this->assertSame('12', CartService::makeKey(12, '   '));
        $this->assertNotSame(
            CartService::makeKey(12, 'Size: M, Color: Black'),
            CartService::makeKey(12, 'Size: L, Color: Black')
        );
        $this->assertSame(
            CartService::makeKey(12, 'Size: M'),
            CartService::makeKey(12, ' Size: M ')
        );

        $withVariants = new Product([
            'variants' => [
                'Size' => ['M', 'L', 'XL'],
                'Color' => ['Emerald', 'Black'],
            ],
        ]);
        $this->assertSame('Size: M, Color: Emerald', $withVariants->defaultVariantLabel());

        $noVariants = new Product(['variants' => []]);
        $this->assertNull($noVariants->defaultVariantLabel());
    }

    public function test_courier_tracking_url_and_csv_formula_sanitization(): void
    {
        $this->assertSame(
            'https://steadfast.com.bd/t/SF-998877',
            BangladeshData::courierTrackingUrl('Steadfast', 'SF-998877')
        );
        $this->assertSame(
            'https://redx.com.bd/track-global-parcel/?trackingId=RX123',
            BangladeshData::courierTrackingUrl('RedX', 'RX123')
        );
        $this->assertNull(BangladeshData::courierTrackingUrl('Sundarban', 'SB-100'));
        $this->assertNull(BangladeshData::courierTrackingUrl('Steadfast', '   '));

        $order = new Order(['courier_name' => 'Pathao', 'tracking_code' => 'PT-555']);
        $this->assertSame(
            'https://merchant.pathao.com/tracking?consignment_id=PT-555',
            $order->courierTrackingUrl()
        );

        $this->assertSame("'=CMD()", BangladeshData::sanitizeCsvCell('=CMD()'));
        $this->assertSame("'+SUM(A1)", BangladeshData::sanitizeCsvCell('+SUM(A1)'));
        $this->assertSame("'-100", BangladeshData::sanitizeCsvCell('-100'));
        $this->assertSame("'@import", BangladeshData::sanitizeCsvCell('@import'));
        $this->assertSame('Rahim Uddin', BangladeshData::sanitizeCsvCell('Rahim Uddin'));
    }

    public function test_variant_unit_price_resolution_and_category_ui_kind(): void
    {
        $honey = new Product([
            'price' => 850,
            'variants' => ['Pack' => ['500g Jar', '250g Jar', '1kg Family Jar']],
            'variant_prices' => ['500g Jar' => '850', '250g Jar' => '480', '1kg Family Jar' => '1550'],
        ]);
        $this->assertSame(850.0, $honey->resolveUnitPrice());
        $this->assertSame(480.0, $honey->resolveUnitPrice('Pack: 250g Jar'));
        $this->assertSame(1550.0, $honey->resolveUnitPrice('Pack: 1kg Family Jar'));

        $jamdani = new Product([
            'price' => 6800,
            'variant_prices' => ['Tailored Blouse' => '+650', 'Eid Velvet Box' => '+250'],
        ]);
        $this->assertSame(
            7700.0,
            $jamdani->resolveUnitPrice('Weave Color: Royal Emerald, Blouse Option: Tailored Blouse, Gift Pack: Eid Velvet Box')
        );

        $elecCat = new Category(['slug' => 'electronics', 'name' => 'Electronics']);
        $earbuds = new Product(['name' => 'Earbuds']);
        $earbuds->setRelation('category', $elecCat);
        $this->assertSame('electronics', $earbuds->categoryUiKind());

        $footCat = new Category(['slug' => 'footwear', 'name' => 'Footwear']);
        $loafer = new Product(['name' => 'Handcrafted Leather Loafer']);
        $loafer->setRelation('category', $footCat);
        $this->assertSame('footwear', $loafer->categoryUiKind());

        $this->assertNotSame(
            CartService::makeKey(5, 'Color: Black', 'Gift'),
            CartService::makeKey(5, 'Color: Black', 'Work')
        );
    }

    public function test_thanas_for_district_lookup_enforces_matching_district(): void
    {
        $dhakaThanas = BangladeshData::thanasForDistrict('Dhaka');
        $this->assertContains('Banani', $dhakaThanas);
        $this->assertNotContains('Kotwali (Sylhet)', $dhakaThanas);
        $this->assertSame([], BangladeshData::thanasForDistrict(''));
        $this->assertSame([], BangladeshData::thanasForDistrict(null));
    }

    public function test_variant_option_formatting_and_category_image_resolution(): void
    {
        $opt = new VariantOption([
            'name' => 'Honey Packs',
            'group_label' => 'Pack',
            'values' => ['500g Jar', '1kg Jar'],
            'price_rules' => ['1kg Jar' => '1550'],
        ]);
        $this->assertSame('500g Jar, 1kg Jar=1550', $opt->formattedValuesString());

        $catWithImg = new Category(['image' => '/images/products/jamdani.svg']);
        $this->assertSame('/images/products/jamdani.svg', $catWithImg->imageUrl());

        $catNoImg = new Category(['image' => null]);
        $this->assertNull($catNoImg->imageUrl());
    }

    public function test_rbac_roles_default_permissions_and_custom_overrides(): void
    {
        $admin = new User(['role' => 'admin', 'is_active' => true]);
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->isSuperAdmin());
        $this->assertTrue($admin->hasPermission('staff'));
        $this->assertTrue($admin->hasPermission('orders'));

        $fulfillment = new User(['role' => 'fulfillment', 'is_active' => true]);
        $this->assertTrue($fulfillment->isAdmin());
        $this->assertFalse($fulfillment->isSuperAdmin());
        $this->assertTrue($fulfillment->hasPermission('orders'));
        $this->assertFalse($fulfillment->hasPermission('products'));
        $this->assertFalse($fulfillment->hasPermission('staff'));

        $customEditor = new User([
            'role' => 'content',
            'is_active' => true,
            'permissions' => ['dashboard', 'products', 'orders'],
        ]);
        $this->assertTrue($customEditor->hasPermission('orders'));
        $this->assertFalse($customEditor->hasPermission('categories'));

        $suspended = new User(['role' => 'manager', 'is_active' => false]);
        $this->assertFalse($suspended->isAdmin());
        $this->assertFalse($suspended->hasPermission('orders'));
        $this->assertSame('Fulfillment Staff', StaffPermissions::roleLabel('fulfillment'));
    }

    public function test_new_admin_modules_settings_defaults_and_returns_catalog(): void
    {
        foreach (['reports', 'inventory', 'returns', 'settings'] as $module) {
            $this->assertArrayHasKey($module, StaffPermissions::MODULES);
        }

        $admin = new User(['role' => 'admin', 'is_active' => true]);
        $manager = new User(['role' => 'manager', 'is_active' => true]);
        $fulfillment = new User(['role' => 'fulfillment', 'is_active' => true]);
        $content = new User(['role' => 'content', 'is_active' => true]);

        $this->assertTrue($admin->hasPermission('settings'));
        $this->assertTrue($manager->hasPermission('reports'));
        $this->assertFalse($manager->hasPermission('settings'));
        $this->assertTrue($fulfillment->hasPermission('returns'));
        $this->assertTrue($fulfillment->hasPermission('inventory'));
        $this->assertFalse($content->hasPermission('returns'));

        $this->assertSame('BDT', StoreSetting::DEFAULTS['currency_code']);
        $this->assertSame('৳', StoreSetting::DEFAULTS['currency_symbol']);
        $this->assertSame('10', StoreSetting::DEFAULTS['low_stock_threshold']);
        $this->assertArrayHasKey('vat_bin', StoreSetting::DEFAULTS);
        $this->assertArrayHasKey('invoice_footer_terms', StoreSetting::DEFAULTS);

        $this->assertArrayHasKey('wrong_size', ReturnRequest::REASONS);
        $this->assertArrayHasKey('defective', ReturnRequest::REASONS);
        $this->assertArrayHasKey('completed', ReturnRequest::STATUSES);

        // VAT math check: 5% of (subtotal 1000 - discount 100) = 45.00
        $taxable = max(0.0, 1000.0 - 100.0);
        $vatAmount = round($taxable * (5.0 / 100), 2);
        $this->assertSame(45.0, $vatAmount);
    }

    public function test_payments_couriers_and_fraud_module_definitions(): void
    {
        foreach (['payments', 'shipping', 'fraud'] as $module) {
            $this->assertArrayHasKey($module, StaffPermissions::MODULES);
        }

        foreach (['cod', 'bkash', 'nagad', 'rocket', 'upay', 'card'] as $method) {
            $this->assertArrayHasKey($method, BangladeshData::PAYMENT_METHODS);
        }

        foreach (['Pathao', 'Steadfast', 'RedX', 'CarryBee', 'Paperfly'] as $carrier) {
            $this->assertArrayHasKey($carrier, BangladeshData::COURIERS);
        }

        foreach (['out_for_delivery', 'delivered', 'failed', 'rescheduled', 'returned'] as $cs) {
            $this->assertArrayHasKey($cs, BangladeshData::COURIER_STATUSES);
        }

        $this->assertArrayHasKey('cod_settlement', PaymentTransaction::TYPES);
        $this->assertArrayHasKey('refund', PaymentTransaction::TYPES);
        $this->assertArrayHasKey('advance', PaymentTransaction::TYPES);
    }

    public function test_two_factor_totp_generation_verification_and_security_modules(): void
    {
        $this->assertArrayHasKey('security', StaffPermissions::MODULES);
        $this->assertArrayHasKey('order.created', WebhookService::EVENTS);
        $this->assertArrayHasKey('fraud.flagged', WebhookService::EVENTS);

        $twoFactor = new TwoFactorService;
        $secret = $twoFactor->generateSecret();
        $this->assertSame(16, strlen($secret));

        $code = $twoFactor->getTotpCode($secret);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertTrue($twoFactor->verifyCode($secret, $code));
        $this->assertFalse($twoFactor->verifyCode($secret, '000000'));

        $recovery = $twoFactor->generateRecoveryCodes(8);
        $this->assertCount(8, $recovery);

        $uri = $twoFactor->otpauthUri(new User(['email' => 'admin@deshibazar.com']), $secret);
        $qrSvg = $twoFactor->qrSvgDataUri($uri);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $qrSvg);

        $this->assertSame('0', StoreSetting::DEFAULTS['courier_sandbox_mode']);
        $this->assertSame('https://api-hermes.pathao.com', StoreSetting::DEFAULTS['pathao_base_url']);
        $this->assertSame('https://portal.packzy.com/api/v1', StoreSetting::DEFAULTS['steadfast_base_url']);
        $this->assertSame('https://openapi.redx.com.bd/v1.0.0-beta', StoreSetting::DEFAULTS['redx_base_url']);
        $this->assertSame('https://bdcourier.com/api/courier-check', StoreSetting::DEFAULTS['fraud_api_url']);
    }
}
