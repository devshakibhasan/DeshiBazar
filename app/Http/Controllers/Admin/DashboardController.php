<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LostCustomer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockAlert;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Admin overview dashboard with revenue analytics, order KPIs, top sellers, lead recovery, and stock alerts.
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        $totalRevenue = (float) Order::where('order_status', '!=', 'cancelled')->sum('total');
        $todayOrders = Order::whereDate('created_at', today())->count();
        $pendingOrders = Order::where('order_status', 'pending')->count();
        $totalProducts = Product::count();
        $totalCustomers = User::where('role', 'customer')->count();
        $lowStockProducts = Product::with('category')->where('stock', '<=', 10)->orderBy('stock')->take(5)->get();
        $recentOrders = Order::withCount('items')->latest()->take(8)->get();

        $dailyChart = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $dayTotal = (float) Order::whereDate('created_at', $date->toDateString())
                ->where('order_status', '!=', 'cancelled')
                ->sum('total');
            $dailyChart[] = [
                'label' => $date->format('D'),
                'date' => $date->format('d M'),
                'amount' => $dayTotal,
            ];
        }

        $maxChartAmount = max(1, (int) collect($dailyChart)->max('amount'));

        $paymentSplit = Order::select('payment_method', DB::raw('COUNT(*) as total_orders'), DB::raw('SUM(total) as total_amount'))
            ->where('order_status', '!=', 'cancelled')
            ->groupBy('payment_method')
            ->get();

        $topProducts = OrderItem::select(
            'order_items.product_id',
            'order_items.product_name',
            DB::raw('SUM(order_items.quantity) as units_sold'),
            DB::raw('SUM(order_items.line_total) as gross_sales')
        )
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.order_status', '!=', 'cancelled')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('units_sold')
            ->take(5)
            ->get();

        $newLostLeads = LostCustomer::whereIn('status', ['new', 'contacted'])->count();
        $recoveredLeads = LostCustomer::where('status', 'recovered')->count();
        $recoveredRevenue = (float) LostCustomer::where('status', 'recovered')->sum('cart_total');
        $pendingStockAlerts = StockAlert::where('status', 'pending')->count();

        return view('admin.dashboard', compact(
            'totalRevenue',
            'todayOrders',
            'pendingOrders',
            'totalProducts',
            'totalCustomers',
            'lowStockProducts',
            'recentOrders',
            'dailyChart',
            'maxChartAmount',
            'paymentSplit',
            'topProducts',
            'newLostLeads',
            'recoveredLeads',
            'recoveredRevenue',
            'pendingStockAlerts'
        ));
    }
}
