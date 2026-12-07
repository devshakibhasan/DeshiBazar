@extends('layouts.admin')

@section('title', 'Analytics & Reports — Admin')
@section('heading', 'Analytics & Financial Reports')

@section('content')
    <div class="space-y-6">
        {{-- Date Range Filter & CSV Export Bar --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm flex flex-wrap items-end justify-between gap-4">
            <form action="{{ route('admin.reports.index') }}" method="GET" class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="rep-from" class="block text-[11px] font-bold uppercase text-slate-500 mb-1">From Date</label>
                    <input id="rep-from" type="date" name="from" value="{{ $from }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                </div>
                <div>
                    <label for="rep-to" class="block text-[11px] font-bold uppercase text-slate-500 mb-1">To Date</label>
                    <input id="rep-to" type="date" name="to" value="{{ $to }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                </div>
                <button type="submit" class="rounded-xl bg-emerald-800 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-900 cursor-pointer">
                    Apply Date Range
                </button>
                <a href="{{ route('admin.reports.index') }}" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Last 30 Days
                </a>
            </form>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.reports.orders.export', ['from' => $from, 'to' => $to]) }}" class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-2 text-xs font-extrabold text-emerald-900 hover:bg-emerald-100">
                    ⬇️ Export Orders CSV
                </a>
                <a href="{{ route('admin.reports.products.export') }}" class="rounded-xl border border-slate-300 bg-slate-50 px-4 py-2 text-xs font-extrabold text-slate-800 hover:bg-slate-100">
                    ⬇️ Export Products CSV
                </a>
            </div>
        </div>

        {{-- Primary Financial & CLV KPI Grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Gross Sales ({{ $totalOrders }} orders)</p>
                <p class="mt-2 text-2xl font-black text-emerald-900">@bdt($totalSales)</p>
                <p class="mt-1 text-xs text-slate-500">Shipping: @bdt($totalShipping) &bull; VAT: @bdt($totalVat)</p>
            </div>
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Estimated Profit ({{ $profitMargin }}%)</p>
                <p class="mt-2 text-2xl font-black {{ $estimatedProfit >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">@bdt($estimatedProfit)</p>
                <p class="mt-1 text-xs text-slate-500">Discounts given: -@bdt($totalDiscounts)</p>
            </div>
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Repeat Purchase Rate</p>
                <p class="mt-2 text-2xl font-black text-amber-600">{{ $repeatPurchaseRate }}%</p>
                <p class="mt-1 text-xs text-slate-500">{{ $repeatCustomers }} repeat of {{ $distinctCustomers }} buyers</p>
            </div>
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Avg Customer Lifetime Value</p>
                <p class="mt-2 text-2xl font-black text-slate-900">@bdt($avgClv)</p>
                <p class="mt-1 text-xs text-slate-500">Across all valid non-cancelled orders</p>
            </div>
        </div>

        {{-- Top Products & Top Categories --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-extrabold text-slate-900 mb-4">Top Products (Selected Range)</h2>
                @if($topProducts->isEmpty())
                    <p class="text-sm text-slate-500">No orders found in this date range.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="py-2 text-left">Product</th>
                                    <th class="py-2 text-right">Units</th>
                                    <th class="py-2 text-right">Revenue</th>
                                    <th class="py-2 text-right">Est. Profit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($topProducts as $prod)
                                    <tr>
                                        <td class="py-2.5 font-semibold text-slate-900">{{ $prod['name'] }}</td>
                                        <td class="py-2.5 text-right text-slate-600">{{ $prod['units'] }}</td>
                                        <td class="py-2.5 text-right font-bold">@bdt($prod['revenue'])</td>
                                        <td class="py-2.5 text-right font-bold text-emerald-700">@bdt($prod['profit'])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-extrabold text-slate-900 mb-4">Top Categories (Selected Range)</h2>
                @if($topCategories->isEmpty())
                    <p class="text-sm text-slate-500">No category sales in this date range.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="py-2 text-left">Category</th>
                                    <th class="py-2 text-right">Units</th>
                                    <th class="py-2 text-right">Revenue</th>
                                    <th class="py-2 text-right">Est. Profit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($topCategories as $cat)
                                    <tr>
                                        <td class="py-2.5 font-semibold text-slate-900">{{ $cat['name'] }}</td>
                                        <td class="py-2.5 text-right text-slate-600">{{ $cat['units'] }}</td>
                                        <td class="py-2.5 text-right font-bold">@bdt($cat['revenue'])</td>
                                        <td class="py-2.5 text-right font-bold text-emerald-700">@bdt($cat['profit'])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- Top Customers (CLV) --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-extrabold text-slate-900 mb-4">Top Customers by Lifetime Value (CLV)</h2>
            @if($topCustomers->isEmpty())
                <p class="text-sm text-slate-500">No customer orders recorded yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="py-2 text-left">Customer</th>
                                <th class="py-2 text-left">Phone</th>
                                <th class="py-2 text-right">Orders</th>
                                <th class="py-2 text-right">Lifetime Spend</th>
                                <th class="py-2 text-right">Last Order</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($topCustomers as $cust)
                                <tr>
                                    <td class="py-2.5 font-bold text-slate-900">{{ $cust['name'] }}</td>
                                    <td class="py-2.5 font-mono text-xs text-slate-600">{{ $cust['phone'] }}</td>
                                    <td class="py-2.5 text-right">
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $cust['orders_count'] >= 2 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700' }}">
                                            {{ $cust['orders_count'] }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 text-right font-extrabold text-emerald-800">@bdt($cust['clv'])</td>
                                    <td class="py-2.5 text-right text-xs text-slate-500">{{ $cust['last_order'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Daily & Monthly Business Summaries --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-extrabold text-slate-900 mb-4">Daily Business Summary ({{ $from }} to {{ $to }})</h2>
                @if($dailySummary->isEmpty())
                    <p class="text-sm text-slate-500">No daily activity in selected range.</p>
                @else
                    <div class="overflow-x-auto max-h-80 overflow-y-auto">
                        <table class="w-full text-sm">
                            <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="py-2 text-left">Date</th>
                                    <th class="py-2 text-right">Orders</th>
                                    <th class="py-2 text-right">Total Sales</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($dailySummary as $day)
                                    <tr>
                                        <td class="py-2 font-medium text-slate-800">{{ $day['label'] }}</td>
                                        <td class="py-2 text-right text-slate-600">{{ $day['orders'] }}</td>
                                        <td class="py-2 text-right font-bold text-emerald-800">@bdt($day['sales'])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-extrabold text-slate-900 mb-4">Monthly Business Summary (Last 12 Months)</h2>
                @if($monthlySummary->isEmpty())
                    <p class="text-sm text-slate-500">No monthly activity recorded yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="py-2 text-left">Month</th>
                                    <th class="py-2 text-right">Orders</th>
                                    <th class="py-2 text-right">Avg Order</th>
                                    <th class="py-2 text-right">Total Sales</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($monthlySummary as $mon)
                                    <tr>
                                        <td class="py-2 font-semibold text-slate-800">{{ $mon['month'] }}</td>
                                        <td class="py-2 text-right text-slate-600">{{ $mon['orders'] }}</td>
                                        <td class="py-2 text-right text-slate-600">@bdt($mon['avg_order'])</td>
                                        <td class="py-2 text-right font-bold text-emerald-800">@bdt($mon['sales'])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
