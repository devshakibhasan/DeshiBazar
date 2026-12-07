<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\LandingPage;
use App\Models\LostCustomer;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\StockAlert;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\VariantOption;
use App\Models\Wishlist;
use App\Observers\AdminAuditObserver;
use App\Services\CartService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Blade::directive('bdt', function (string $expression): string {
            return "<?php echo \\App\\Support\\BangladeshData::formatBdt({$expression}); ?>";
        });

        foreach ([
            Order::class,
            Product::class,
            Category::class,
            VariantOption::class,
            Coupon::class,
            LandingPage::class,
            Review::class,
            LostCustomer::class,
            StockAlert::class,
            ReturnRequest::class,
            PaymentTransaction::class,
            StoreSetting::class,
            User::class,
            Wishlist::class,
        ] as $auditedModel) {
            $auditedModel::observe(AdminAuditObserver::class);
        }

        View::composer(['layouts.store', 'store.order-success', 'admin.orders.show', 'store.checkout', 'store.cart'], function ($view): void {
            $storeSettings = Schema::hasTable('store_settings')
                ? StoreSetting::allSettings()
                : StoreSetting::DEFAULTS;

            $view->with('storeSettings', $storeSettings);
        });

        View::composer(['layouts.store', 'partials.cart-drawer'], function ($view): void {
            $cartService = app(CartService::class);
            $categories = Schema::hasTable('categories')
                ? Category::orderBy('sort_order')->take(6)->get()
                : collect();

            $wishlistIds = [];
            if (Auth::check() && Schema::hasTable('wishlists')) {
                $wishlistIds = Wishlist::where('user_id', Auth::id())->pluck('product_id')->all();
            }

            $view->with([
                'navCategories' => $categories,
                'cartSummary' => $cartService->summary(),
                'wishlistProductIds' => $wishlistIds,
            ]);
        });
    }
}
