<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\BangladeshData;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin sales, profit, CLV, repeat purchase rate, top entities, daily/monthly summary, and CSV report controller.
 */
class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $fromDate = $request->filled('from')
            ? Carbon::parse((string) $request->input('from'))->startOfDay()
            : now()->subDays(29)->startOfDay();
        $toDate = $request->filled('to')
            ? Carbon::parse((string) $request->input('to'))->endOfDay()
            : now()->endOfDay();

        if ($fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate->copy()->startOfDay(), $fromDate->copy()->endOfDay()];
        }

        $ordersQuery = Order::where('order_status', '!=', 'cancelled')
            ->whereBetween('created_at', [$fromDate, $toDate]);

        $rangeOrders = (clone $ordersQuery)->get();
        $totalOrders = $rangeOrders->count();
        $totalSales = (float) $rangeOrders->sum('total');
        $totalVat = (float) $rangeOrders->sum('vat_amount');
        $totalShipping = (float) $rangeOrders->sum('shipping_cost');
        $totalDiscounts = (float) $rangeOrders->sum('discount_amount');

        $itemFinancials = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.order_status', '!=', 'cancelled')
            ->whereBetween('orders.created_at', [$fromDate, $toDate])
            ->select(
                'order_items.product_id',
                'order_items.product_name',
                'products.category_id',
                'order_items.quantity',
                'order_items.line_total',
                DB::raw('COALESCE(products.cost_price, order_items.unit_price * 0.70) as effective_cost'),
                'orders.created_at as order_created_at'
            )
            ->get();

        $totalCost = (float) $itemFinancials->sum(fn ($r): float => (float) $r->effective_cost * (int) $r->quantity);
        $netMerchandiseSales = (float) $itemFinancials->sum('line_total') - $totalDiscounts;
        $estimatedProfit = round($netMerchandiseSales - $totalCost, 2);
        $profitMargin = $netMerchandiseSales > 0 ? round(($estimatedProfit / $netMerchandiseSales) * 100, 1) : 0.0;

        $topProducts = $itemFinancials
            ->groupBy('product_name')
            ->map(function ($rows, string $name): array {
                $units = (int) $rows->sum('quantity');
                $revenue = (float) $rows->sum('line_total');
                $cost = (float) $rows->sum(fn ($r): float => (float) $r->effective_cost * (int) $r->quantity);

                return [
                    'name' => $name,
                    'units' => $units,
                    'revenue' => round($revenue, 2),
                    'profit' => round($revenue - $cost, 2),
                ];
            })
            ->sortByDesc('revenue')
            ->take(8)
            ->values();

        $categoriesMap = DB::table('categories')->pluck('name', 'id');
        $topCategories = $itemFinancials
            ->groupBy(fn ($r): string => (string) ($categoriesMap[$r->category_id] ?? 'Uncategorized'))
            ->map(function ($rows, string $catName): array {
                $units = (int) $rows->sum('quantity');
                $revenue = (float) $rows->sum('line_total');
                $cost = (float) $rows->sum(fn ($r): float => (float) $r->effective_cost * (int) $r->quantity);

                return [
                    'name' => $catName,
                    'units' => $units,
                    'revenue' => round($revenue, 2),
                    'profit' => round($revenue - $cost, 2),
                ];
            })
            ->sortByDesc('revenue')
            ->take(6)
            ->values();

        // Customer Lifetime Value (CLV) & Repeat Purchase Rate across all non-cancelled orders (grouped by phone)
        $allValidOrders = Order::where('order_status', '!=', 'cancelled')
            ->get(['customer_phone', 'customer_name', 'total', 'created_at']);

        $customerGroups = $allValidOrders->groupBy(fn (Order $o): string => trim((string) $o->customer_phone) ?: 'unknown');
        $distinctCustomers = $customerGroups->count();
        $repeatCustomers = $customerGroups->filter(fn ($orders): bool => $orders->count() >= 2)->count();
        $repeatPurchaseRate = $distinctCustomers > 0 ? round(($repeatCustomers / $distinctCustomers) * 100, 1) : 0.0;
        $avgClv = $distinctCustomers > 0 ? round((float) $allValidOrders->sum('total') / $distinctCustomers, 2) : 0.0;

        $topCustomers = $customerGroups
            ->map(fn ($orders, string $phone): array => [
                'phone' => $phone,
                'name' => (string) ($orders->last()->customer_name ?? 'Customer'),
                'orders_count' => $orders->count(),
                'clv' => round((float) $orders->sum('total'), 2),
                'last_order' => optional($orders->max('created_at'))->format('d M Y') ?? '—',
            ])
            ->sortByDesc('clv')
            ->take(10)
            ->values();

        $dailySummary = $rangeOrders
            ->groupBy(fn (Order $o): string => $o->created_at->format('Y-m-d'))
            ->map(fn ($orders, string $day): array => [
                'day' => $day,
                'label' => Carbon::parse($day)->format('d M Y'),
                'orders' => $orders->count(),
                'sales' => round((float) $orders->sum('total'), 2),
            ])
            ->sortKeysDesc()
            ->values();

        $monthlySummary = $allValidOrders
            ->groupBy(fn (Order $o): string => $o->created_at->format('Y-m'))
            ->map(fn ($orders, string $ym): array => [
                'month' => Carbon::parse($ym.'-01')->format('F Y'),
                'orders' => $orders->count(),
                'sales' => round((float) $orders->sum('total'), 2),
                'avg_order' => round((float) $orders->avg('total'), 2),
            ])
            ->sortKeysDesc()
            ->take(12)
            ->values();

        $from = $fromDate->toDateString();
        $to = $toDate->toDateString();

        return view('admin.reports.index', compact(
            'from',
            'to',
            'totalOrders',
            'totalSales',
            'estimatedProfit',
            'profitMargin',
            'totalVat',
            'totalShipping',
            'totalDiscounts',
            'topProducts',
            'topCategories',
            'topCustomers',
            'distinctCustomers',
            'repeatCustomers',
            'repeatPurchaseRate',
            'avgClv',
            'dailySummary',
            'monthlySummary'
        ));
    }

    public function exportOrders(Request $request): StreamedResponse
    {
        $query = Order::latest();
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', (string) $request->input('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', (string) $request->input('to'));
        }

        $orders = $query->get();
        $filename = 'deshibazar-sales-report-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($orders): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Order #', 'Date', 'Customer', 'Phone', 'District', 'Payment', 'Status', 'Subtotal', 'Discount', 'VAT', 'Shipping', 'Total']);

            foreach ($orders as $order) {
                fputcsv($out, [
                    BangladeshData::sanitizeCsvCell($order->order_number),
                    optional($order->created_at)->format('Y-m-d H:i') ?? '',
                    BangladeshData::sanitizeCsvCell($order->customer_name),
                    BangladeshData::sanitizeCsvCell($order->customer_phone),
                    BangladeshData::sanitizeCsvCell($order->district),
                    strtoupper((string) $order->payment_method),
                    (string) $order->order_status,
                    (string) $order->subtotal,
                    (string) $order->discount_amount,
                    (string) ($order->vat_amount ?? 0),
                    (string) $order->shipping_cost,
                    (string) $order->total,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportProducts(): StreamedResponse
    {
        $products = Product::with('category')->orderBy('id')->get();
        $filename = 'deshibazar-products-report-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($products): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['SKU', 'Product Name', 'Category', 'Price', 'Cost Price', 'Compare Price', 'Stock', 'Active', 'Featured', 'Views']);

            foreach ($products as $product) {
                fputcsv($out, [
                    BangladeshData::sanitizeCsvCell($product->sku),
                    BangladeshData::sanitizeCsvCell($product->name),
                    BangladeshData::sanitizeCsvCell($product->category->name ?? ''),
                    (string) $product->price,
                    (string) ($product->cost_price ?? ''),
                    (string) ($product->compare_price ?? ''),
                    (string) $product->stock,
                    $product->is_active ? 'Yes' : 'No',
                    $product->is_featured ? 'Yes' : 'No',
                    (string) $product->views_count,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
