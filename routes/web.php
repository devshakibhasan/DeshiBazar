<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FraudController as AdminFraudController;
use App\Http\Controllers\Admin\InventoryController as AdminInventoryController;
use App\Http\Controllers\Admin\LandingPageController as AdminLandingPageController;
use App\Http\Controllers\Admin\LostCustomerController as AdminLostCustomerController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ReturnController as AdminReturnController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SecurityController as AdminSecurityController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\SliderController as AdminSliderController;
use App\Http\Controllers\Admin\ShippingController as AdminShippingController;
use App\Http\Controllers\Admin\StaffController as AdminStaffController;
use App\Http\Controllers\Admin\StockAlertController as AdminStockAlertController;
use App\Http\Controllers\Admin\VariantOptionController as AdminVariantOptionController;
use App\Http\Controllers\Api\IntegrationApiController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Store\AccountController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\LandingPageController as StoreLandingPageController;
use App\Http\Controllers\Store\ProductController;
use App\Http\Controllers\Store\WishlistController;

use Illuminate\Support\Facades\Route;

// Storefront routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/shop', [ProductController::class, 'shop'])->name('shop');
Route::get('/search/suggestions', [ProductController::class, 'suggestions'])->name('search.suggestions');
Route::get('/lang/{locale}', function (string $locale) {
    if (in_array($locale, ['en', 'bn'], true)) {
        session(['locale' => $locale]);
    }

    return back();
})->name('lang.switch');
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('product.show');
Route::post('/product/{product}/reviews', [ProductController::class, 'storeReview'])->middleware('throttle:5,1')->name('product.reviews.store');
Route::post('/product/{product}/stock-alert', [ProductController::class, 'storeStockAlert'])->middleware('throttle:5,1')->name('product.stock-alert.store');

// Cart & Coupon routes
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::get('/cart/drawer', [CartController::class, 'drawer'])->name('cart.drawer');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->name('cart.coupon.apply');
Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');

// Checkout & Order Tracking
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout/capture-lead', [CheckoutController::class, 'captureLead'])->middleware('throttle:60,1')->name('checkout.capture-lead');
Route::post('/checkout', [CheckoutController::class, 'placeOrder'])->middleware('throttle:10,1')->name('checkout.place');
Route::post('/payment/sslcommerz/success', [CheckoutController::class, 'sslcommerzSuccess'])->name('payment.sslcommerz.success');
Route::post('/payment/sslcommerz/fail', [CheckoutController::class, 'sslcommerzFail'])->name('payment.sslcommerz.fail');
Route::post('/payment/sslcommerz/cancel', [CheckoutController::class, 'sslcommerzFail'])->name('payment.sslcommerz.cancel');
Route::get('/payment/bkash/callback', [CheckoutController::class, 'bkashCallback'])->name('payment.bkash.callback');
Route::get('/order/success/{orderNumber}', [CheckoutController::class, 'success'])->name('order.success');
Route::get('/track-order', [CheckoutController::class, 'track'])->middleware('throttle:20,1')->name('order.track');
Route::get('/lp/{slug}', [StoreLandingPageController::class, 'show'])->name('landing.show');
Route::post('/lp/{slug}/order', [StoreLandingPageController::class, 'placeOrder'])->middleware('throttle:10,1')->name('landing.order');

// Authentication
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    Route::get('/two-factor-challenge', [AuthController::class, 'showTwoFactorChallenge'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [AuthController::class, 'verifyTwoFactorChallenge'])->middleware('throttle:10,1')->name('two-factor.verify');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.submit');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Customer Account & Wishlist
Route::middleware('auth')->group(function (): void {
    Route::get('/account', [AccountController::class, 'index'])->name('account.index');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password.update');
    Route::post('/account/orders/{order}/cancel', [AccountController::class, 'cancelOrder'])->name('account.orders.cancel');
    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
});

// Admin Panel (protected by auth, staff role, and per-module RBAC permissions)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/', [AdminDashboardController::class, 'index'])->middleware('permission:dashboard')->name('dashboard');

    Route::middleware('permission:categories')->group(function (): void {
        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::patch('/categories/{category}/toggle-featured', [AdminCategoryController::class, 'toggleFeatured'])->name('categories.toggle-featured');
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');
    });

    Route::middleware('permission:options')->group(function (): void {
        Route::get('/options', [AdminVariantOptionController::class, 'index'])->name('options.index');
        Route::post('/options', [AdminVariantOptionController::class, 'store'])->name('options.store');
        Route::put('/options/{variantOption}', [AdminVariantOptionController::class, 'update'])->name('options.update');
        Route::patch('/options/{variantOption}/toggle', [AdminVariantOptionController::class, 'toggle'])->name('options.toggle');
        Route::delete('/options/{variantOption}', [AdminVariantOptionController::class, 'destroy'])->name('options.destroy');
    });

    Route::middleware('permission:products')->group(function (): void {
        Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [AdminProductController::class, 'create'])->name('products.create');
        Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [AdminProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])->name('products.destroy');
        Route::patch('/products/{product}/toggle-active', [AdminProductController::class, 'toggleActive'])->name('products.toggle-active');
        Route::patch('/products/{product}/toggle-featured', [AdminProductController::class, 'toggleFeatured'])->name('products.toggle-featured');
    });

    Route::middleware('permission:orders')->group(function (): void {
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/create', [AdminOrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [AdminOrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/export', [AdminOrderController::class, 'export'])->name('orders.export');
        Route::post('/orders/bulk-status', [AdminOrderController::class, 'bulkStatus'])->name('orders.bulk-status');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::put('/orders/{order}', [AdminOrderController::class, 'updateDetails'])->name('orders.update-details');
        Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
        Route::delete('/orders/{order}', [AdminOrderController::class, 'destroy'])->name('orders.destroy');
    });

    Route::middleware('permission:coupons')->group(function (): void {
        Route::get('/coupons', [AdminCouponController::class, 'index'])->name('coupons.index');
        Route::post('/coupons', [AdminCouponController::class, 'store'])->name('coupons.store');
        Route::put('/coupons/{coupon}', [AdminCouponController::class, 'update'])->name('coupons.update');
        Route::patch('/coupons/{coupon}/toggle', [AdminCouponController::class, 'toggle'])->name('coupons.toggle');
        Route::delete('/coupons/{coupon}', [AdminCouponController::class, 'destroy'])->name('coupons.destroy');
    });

    Route::middleware('permission:customers')->group(function (): void {
        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::post('/customers', [AdminCustomerController::class, 'store'])->name('customers.store');
        Route::get('/customers/{customer}', [AdminCustomerController::class, 'show'])->name('customers.show');
        Route::put('/customers/{customer}', [AdminCustomerController::class, 'update'])->name('customers.update');
        Route::delete('/customers/{customer}', [AdminCustomerController::class, 'destroy'])->name('customers.destroy');
        Route::post('/customers/{customer}/wishlists', [AdminCustomerController::class, 'storeWishlist'])->name('customers.wishlists.store');
        Route::delete('/customers/{customer}/wishlists/{wishlist}', [AdminCustomerController::class, 'destroyWishlist'])->name('customers.wishlists.destroy');
    });

    Route::middleware('permission:lost_customers')->group(function (): void {
        Route::get('/lost-customers', [AdminLostCustomerController::class, 'index'])->name('lost-customers.index');
        Route::post('/lost-customers', [AdminLostCustomerController::class, 'store'])->name('lost-customers.store');
        Route::get('/lost-customers/export', [AdminLostCustomerController::class, 'export'])->name('lost-customers.export');
        Route::post('/lost-customers/{lostCustomer}/convert', [AdminLostCustomerController::class, 'convert'])->name('lost-customers.convert');
        Route::patch('/lost-customers/{lostCustomer}', [AdminLostCustomerController::class, 'update'])->name('lost-customers.update');
        Route::delete('/lost-customers/clear-dismissed', [AdminLostCustomerController::class, 'clearDismissed'])->name('lost-customers.clear-dismissed');
        Route::delete('/lost-customers/{lostCustomer}', [AdminLostCustomerController::class, 'destroy'])->name('lost-customers.destroy');
    });

    Route::middleware('permission:stock_alerts')->group(function (): void {
        Route::get('/stock-alerts', [AdminStockAlertController::class, 'index'])->name('stock-alerts.index');
        Route::post('/stock-alerts', [AdminStockAlertController::class, 'store'])->name('stock-alerts.store');
        Route::patch('/stock-alerts/{stockAlert}/notified', [AdminStockAlertController::class, 'markNotified'])->name('stock-alerts.notified');
        Route::delete('/stock-alerts/{stockAlert}', [AdminStockAlertController::class, 'destroy'])->name('stock-alerts.destroy');
    });

    Route::middleware('permission:landing_pages')->group(function (): void {
        Route::get('/landing-pages', [AdminLandingPageController::class, 'index'])->name('landing-pages.index');
        Route::get('/landing-pages/create', [AdminLandingPageController::class, 'create'])->name('landing-pages.create');
        Route::post('/landing-pages', [AdminLandingPageController::class, 'store'])->name('landing-pages.store');
        Route::get('/landing-pages/{landingPage}/edit', [AdminLandingPageController::class, 'edit'])->name('landing-pages.edit');
        Route::put('/landing-pages/{landingPage}', [AdminLandingPageController::class, 'update'])->name('landing-pages.update');
        Route::patch('/landing-pages/{landingPage}/toggle', [AdminLandingPageController::class, 'toggle'])->name('landing-pages.toggle');
        Route::delete('/landing-pages/{landingPage}', [AdminLandingPageController::class, 'destroy'])->name('landing-pages.destroy');
    });
    Route::middleware('permission:landing_pages')->group(function (): void {
        Route::get('/sliders', [AdminSliderController::class, 'index'])->name('sliders.index');
        Route::get('/sliders/create', [AdminSliderController::class, 'create'])->name('sliders.create');
        Route::post('/sliders', [AdminSliderController::class, 'store'])->name('sliders.store');
        Route::get('/sliders/{slider}/edit', [AdminSliderController::class, 'edit'])->name('sliders.edit');
        Route::put('/sliders/{slider}', [AdminSliderController::class, 'update'])->name('sliders.update');
        Route::patch('/sliders/{slider}/toggle', [AdminSliderController::class, 'toggle'])->name('sliders.toggle');
        Route::patch('/sliders/{slider}/move/{direction}', [AdminSliderController::class, 'move'])->name('sliders.move');
        Route::delete('/sliders/{slider}', [AdminSliderController::class, 'destroy'])->name('sliders.destroy');
    });
    Route::middleware('permission:reviews')->group(function (): void {
        Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
        Route::post('/reviews', [AdminReviewController::class, 'store'])->name('reviews.store');
        Route::put('/reviews/{review}', [AdminReviewController::class, 'update'])->name('reviews.update');
        Route::patch('/reviews/{review}/toggle', [AdminReviewController::class, 'toggle'])->name('reviews.toggle');
        Route::delete('/reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');
    });

    Route::middleware('permission:staff')->group(function (): void {
        Route::get('/staff', [AdminStaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [AdminStaffController::class, 'store'])->name('staff.store');
        Route::put('/staff/{staff}', [AdminStaffController::class, 'update'])->name('staff.update');
        Route::patch('/staff/{staff}/toggle', [AdminStaffController::class, 'toggle'])->name('staff.toggle');
        Route::delete('/staff/{staff}', [AdminStaffController::class, 'destroy'])->name('staff.destroy');
    });

    Route::middleware('permission:reports')->group(function (): void {
        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/orders/export', [AdminReportController::class, 'exportOrders'])->name('reports.orders.export');
        Route::get('/reports/products/export', [AdminReportController::class, 'exportProducts'])->name('reports.products.export');
    });

    Route::middleware('permission:inventory')->group(function (): void {
        Route::get('/inventory', [AdminInventoryController::class, 'index'])->name('inventory.index');
        Route::post('/inventory/{product}/adjust', [AdminInventoryController::class, 'adjust'])->name('inventory.adjust');
        Route::post('/inventory/rules', [AdminInventoryController::class, 'updateRules'])->name('inventory.rules');
        Route::get('/inventory/export', [AdminInventoryController::class, 'exportCsv'])->name('inventory.export');
        Route::post('/inventory/import', [AdminInventoryController::class, 'importCsv'])->name('inventory.import');
    });

    Route::middleware('permission:returns')->group(function (): void {
        Route::get('/returns', [AdminReturnController::class, 'index'])->name('returns.index');
        Route::post('/returns', [AdminReturnController::class, 'store'])->name('returns.store');
        Route::patch('/returns/{returnRequest}/status', [AdminReturnController::class, 'updateStatus'])->name('returns.status');
        Route::delete('/returns/{returnRequest}', [AdminReturnController::class, 'destroy'])->name('returns.destroy');
    });

    Route::middleware('permission:settings')->group(function (): void {
        Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
    });

    Route::middleware('permission:payments')->group(function (): void {
        Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/gateways', [AdminPaymentController::class, 'updateGateways'])->name('payments.gateways');
        Route::post('/payments/{order}/verify', [AdminPaymentController::class, 'verify'])->name('payments.verify');
        Route::post('/payments/{order}/record', [AdminPaymentController::class, 'recordPayment'])->name('payments.record');
        Route::post('/payments/reconcile-cod', [AdminPaymentController::class, 'reconcileCod'])->name('payments.reconcile-cod');
        Route::post('/payments/{order}/refund', [AdminPaymentController::class, 'refund'])->name('payments.refund');
    });

    Route::middleware('permission:shipping')->group(function (): void {
        Route::get('/shipping', [AdminShippingController::class, 'index'])->name('shipping.index');
        Route::post('/shipping/dispatch', [AdminShippingController::class, 'dispatch'])->name('shipping.dispatch');
        Route::patch('/shipping/{order}/sync', [AdminShippingController::class, 'sync'])->name('shipping.sync');
        Route::post('/shipping/{order}/poll', [AdminShippingController::class, 'pollTracking'])->name('shipping.poll');
        Route::get('/shipping/labels', [AdminShippingController::class, 'labels'])->name('shipping.labels');
        Route::post('/shipping/zones', [AdminShippingController::class, 'updateZones'])->name('shipping.zones');
        Route::get('/orders/{order}/thermal', [AdminShippingController::class, 'thermal'])->name('orders.thermal');
    });

    Route::middleware('permission:fraud')->group(function (): void {
        Route::get('/fraud', [AdminFraudController::class, 'index'])->name('fraud.index');
        Route::post('/fraud/lookup', [AdminFraudController::class, 'lookupPhone'])->name('fraud.lookup');
        Route::post('/fraud/{order}/external-check', [AdminFraudController::class, 'externalCheck'])->name('fraud.external-check');
        Route::post('/fraud/rescan', [AdminFraudController::class, 'rescan'])->name('fraud.rescan');
        Route::patch('/fraud/{order}/review', [AdminFraudController::class, 'review'])->name('fraud.review');
        Route::post('/fraud/rules', [AdminFraudController::class, 'updateRules'])->name('fraud.rules');
    });

    Route::middleware('permission:security')->group(function (): void {
        Route::get('/security', [AdminSecurityController::class, 'index'])->name('security.index');
        Route::post('/security/two-factor/enable', [AdminSecurityController::class, 'enableTwoFactor'])->name('security.2fa.enable');
        Route::post('/security/two-factor/confirm', [AdminSecurityController::class, 'confirmTwoFactor'])->name('security.2fa.confirm');
        Route::delete('/security/two-factor', [AdminSecurityController::class, 'disableTwoFactor'])->name('security.2fa.disable');
        Route::post('/security/policy', [AdminSecurityController::class, 'updateSecurityPolicy'])->name('security.policy');
        Route::post('/security/analytics', [AdminSecurityController::class, 'updateAnalytics'])->name('security.analytics');
        Route::post('/security/integrations', [AdminSecurityController::class, 'updateIntegrations'])->name('security.integrations');
        Route::post('/security/webhooks/test', [AdminSecurityController::class, 'testWebhook'])->name('security.webhooks.test');
        Route::post('/security/backups', [AdminSecurityController::class, 'createBackup'])->name('security.backups.create');
        Route::get('/security/backups/{filename}', [AdminSecurityController::class, 'downloadBackup'])->name('security.backups.download');
        Route::post('/security/backups/restore', [AdminSecurityController::class, 'restoreBackup'])->name('security.backups.restore');
        Route::delete('/security/backups/{filename}', [AdminSecurityController::class, 'deleteBackup'])->name('security.backups.delete');
    });
});



// Third-party API & Inbound Webhooks (CSRF-exempt via bootstrap/app.php)
Route::prefix('/api/v1')->group(function (): void {
    Route::get('/orders/{orderNumber}', [IntegrationApiController::class, 'showOrder'])->name('api.orders.show');
    Route::post('/webhooks/courier', [IntegrationApiController::class, 'courierWebhook'])->name('api.webhooks.courier');
});
