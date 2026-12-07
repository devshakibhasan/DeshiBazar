@extends('layouts.admin')

@section('title', 'Admin Dashboard — DeshiBazar')
@section('heading', 'Store Overview & Analytics')

@section('content')
    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Revenue</p>
            <p class="mt-2 text-3xl font-black text-emerald-800">@bdt($totalRevenue)</p>
            <p class="mt-1 text-xs text-slate-500">Excludes cancelled orders</p>
        </div>
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Pending Orders</p>
            <p class="mt-2 text-3xl font-black text-amber-600">{{ $pendingOrders }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $todayOrders }} placed today</p>
        </div>
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Catalog Products</p>
            <p class="mt-2 text-3xl font-black text-slate-900">{{ $totalProducts }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $lowStockProducts->count() }} low stock alerts</p>
        </div>
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Registered Customers</p>
            <p class="mt-2 text-3xl font-black text-slate-900">{{ $totalCustomers }}</p>
            <p class="mt-1 text-xs text-slate-500">Across Bangladesh</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- 7-Day Revenue Bar Chart --}}
        <div class="lg:col-span-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Last 7 Days Revenue (৳)</h2>
                    <p class="text-xs text-slate-500">Daily sales trend in Asia/Dhaka time</p>
                </div>
            </div>

            <div class="grid grid-cols-7 gap-3 items-end h-52 pt-4">
                @foreach($dailyChart as $day)
                    @php
                        $pct = $day['amount'] > 0 ? max(10, round(($day['amount'] / $maxChartAmount) * 100)) : 4;
                    @endphp
                    <div class="flex flex-col items-center gap-2 h-full justify-end">
                        <span class="text-[10px] font-bold text-slate-600">@bdt($day['amount'])</span>
                        <div class="w-full max-w-12 rounded-t-xl bg-gradient-to-t from-emerald-800 to-emerald-500 transition-all duration-500 hover:from-amber-500 hover:to-amber-400"
                             style="height: {{ $pct }}%" title="{{ $day['date'] }}: {{ \App\Support\BangladeshData::formatBdt($day['amount']) }}"></div>
                        <span class="text-xs font-bold text-slate-500">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Payment Split & Low Stock --}}
        <div class="lg:col-span-4 space-y-6">
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-extrabold text-slate-900 mb-4">Payment Channels</h2>
                <div class="space-y-3 text-sm">
                    @forelse($paymentSplit as $row)
                        <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3.5 py-2.5">
                            <span class="font-bold uppercase text-slate-700">{{ $row->payment_method }}</span>
                            <span class="text-xs text-slate-500">{{ $row->total_orders }} orders</span>
                            <span class="font-extrabold text-emerald-800">@bdt($row->total_amount)</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">No orders recorded yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-extrabold text-slate-900 mb-3">Low Stock Alerts (&le; 10)</h2>
                <div class="space-y-2.5 text-xs">
                    @forelse($lowStockProducts as $low)
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ route('admin.products.edit', $low) }}" class="truncate font-semibold text-slate-700 hover:text-emerald-700">{{ $low->name }}</a>
                            <span class="shrink-0 rounded-full bg-rose-100 px-2.5 py-0.5 font-bold text-rose-700">{{ $low->stock }} left</span>
                        </div>
                    @empty
                        <p class="text-emerald-700 font-semibold">All products well-stocked!</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Top Sellers & Lead Recovery Funnel --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-extrabold text-slate-900">Top Selling Products</h2>
                <a href="{{ route('admin.products.index') }}" class="text-xs font-bold text-emerald-700 hover:underline">Catalog →</a>
            </div>
            <div class="space-y-3 text-sm">
                @forelse($topProducts as $idx => $top)
                    <div class="flex items-center justify-between gap-3 rounded-2xl bg-slate-50 px-4 py-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-800 text-xs font-black text-white">{{ $idx + 1 }}</span>
                            <span class="truncate font-bold text-slate-900">{{ $top->product_name }}</span>
                        </div>
                        <div class="shrink-0 text-right">
                            <span class="block text-xs font-extrabold text-emerald-800">@bdt($top->gross_sales)</span>
                            <span class="text-[11px] text-slate-500">{{ $top->units_sold }} units sold</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No sales recorded yet.</p>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <h2 class="text-base font-extrabold text-slate-900">Lead Recovery &amp; Demand</h2>
            <div class="grid grid-cols-2 gap-3 text-sm">
                <a href="{{ route('admin.lost-customers.index', ['status' => 'new']) }}" class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4 hover:border-amber-400 transition">
                    <p class="text-[11px] font-bold uppercase text-amber-800">Open Leads</p>
                    <p class="mt-1 text-2xl font-black text-amber-900">{{ $newLostLeads }}</p>
                    <p class="text-[11px] text-amber-800/80">Ready for call follow-up</p>
                </a>
                <a href="{{ route('admin.lost-customers.index', ['status' => 'recovered']) }}" class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 hover:border-emerald-400 transition">
                    <p class="text-[11px] font-bold uppercase text-emerald-800">Recovered</p>
                    <p class="mt-1 text-2xl font-black text-emerald-900">{{ $recoveredLeads }}</p>
                    <p class="text-[11px] text-emerald-700">@bdt($recoveredRevenue)</p>
                </a>
            </div>
            <a href="{{ route('admin.stock-alerts.index') }}" class="flex items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 hover:border-emerald-400 transition">
                <div>
                    <p class="text-xs font-extrabold text-slate-900">🔔 Back-in-Stock Requests</p>
                    <p class="text-[11px] text-slate-500">Waiting shoppers on out-of-stock SKUs</p>
                </div>
                <span class="rounded-full bg-amber-400 px-3 py-1 text-xs font-black text-emerald-950">{{ $pendingStockAlerts }}</span>
            </a>
        </div>
    </div>

    {{-- Recent Orders --}}
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-extrabold text-slate-900">Recent Orders</h2>
            <a href="{{ route('admin.orders.index') }}" class="text-xs font-bold text-emerald-700 hover:underline">Manage All →</a>
        </div>

        <div class="table-wrapper" tabindex="0" role="region" aria-label="Recent Orders">
            <table class="responsive-table text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                    <tr>
                        <th class="p-3">Order #</th>
                        <th class="p-3">Customer</th>
                        <th class="p-3">District</th>
                        <th class="p-3">Payment</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Total</th>
                        <th class="p-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($recentOrders as $order)
                        <tr class="hover:bg-slate-50/80">
                            <td data-label="Order #" class="p-3 font-mono font-bold text-emerald-800">{{ $order->order_number }}</td>
                            <td data-label="Customer" class="p-3">
                                <span class="font-semibold">{{ $order->customer_name }}</span>
                                <span class="block text-xs text-slate-400">{{ $order->customer_phone }}</span>
                            </td>
                            <td data-label="District" class="p-3 text-slate-600">{{ $order->district }}</td>
                            <td data-label="Payment" class="p-3 uppercase text-xs font-bold">{{ $order->payment_method }}</td>
                            <td data-label="Status" class="p-3">
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold capitalize">{{ $order->order_status }}</span>
                            </td>
                            <td data-label="Total" class="p-3 font-bold">@bdt($order->total)</td>
                            <td data-label="Action" class="p-3 text-right">
                                <a href="{{ route('admin.orders.show', $order) }}" class="text-xs font-bold text-emerald-700 hover:underline">View →</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
