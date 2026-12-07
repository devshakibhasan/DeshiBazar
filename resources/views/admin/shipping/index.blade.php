@extends('layouts.admin')

@section('title', 'Shipping & Courier Integration — Admin')
@section('heading', 'Shipping, Live Bangladesh Couriers, Tracking Sync & Labels')

@section('content')
    <div class="space-y-6">
        {{-- Carrier Connection Strip --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Live Courier API Integrations (Production Endpoints)</p>
                <p class="text-xs text-slate-500">Only couriers with valid merchant API credentials can auto-dispatch real consignments.</p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs font-bold">
                @foreach($configuredCouriers as $carrier => $isReady)
                    <span class="rounded-xl border px-3 py-1.5 {{ $isReady ? 'border-emerald-300 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-slate-50 text-slate-500' }}">
                        {{ $isReady ? '🟢' : '⚪' }} {{ $carrier }} {{ $isReady ? 'API Connected' : 'Credentials Needed' }}
                    </span>
                @endforeach
            </div>
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-3xl border border-amber-200 bg-amber-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-amber-800">Ready for Courier Dispatch</p>
                <p class="mt-1.5 text-2xl font-black text-amber-900">{{ $stats['unassigned'] }}</p>
            </div>
            <div class="rounded-3xl border border-sky-200 bg-sky-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-sky-800">Out for Delivery</p>
                <p class="mt-1.5 text-2xl font-black text-sky-900">{{ $stats['out_for_delivery'] }}</p>
            </div>
            <div class="rounded-3xl border border-emerald-200 bg-emerald-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-emerald-800">Courier Delivered</p>
                <p class="mt-1.5 text-2xl font-black text-emerald-900">{{ $stats['delivered'] }}</p>
            </div>
            <div class="rounded-3xl border border-rose-200 bg-rose-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-rose-800">Failed / Returned</p>
                <p class="mt-1.5 text-2xl font-black text-rose-900">{{ $stats['failed_or_returned'] }}</p>
            </div>
        </div>

        {{-- Bulk Dispatch & Bulk Printing --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <form action="{{ route('admin.shipping.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Order #, Tracking, Phone..." class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                    <select name="courier" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        <option value="">All Couriers</option>
                        <option value="unassigned" @selected(request('courier') === 'unassigned')>Not Dispatched Yet</option>
                        @foreach($couriers as $cKey => $cMeta)
                            <option value="{{ $cKey }}" @selected(request('courier') === $cKey)>{{ $cMeta['label'] }}</option>
                        @endforeach
                    </select>
                    <select name="courier_status" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        <option value="">All Tracking States</option>
                        @foreach($courierStatuses as $csKey => $csLabel)
                            <option value="{{ $csKey }}" @selected(request('courier_status') === $csKey)>{{ $csLabel }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-1.5 text-xs font-bold text-white cursor-pointer">Filter</button>
                </form>

                <button type="button" id="bulk-print-labels-btn" class="rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2 text-xs font-extrabold text-slate-800 hover:bg-slate-100 cursor-pointer">
                    🏷️ Bulk Print Labels &amp; Invoices
                </button>
            </div>

            <form id="bulk-dispatch-form" action="{{ route('admin.shipping.dispatch') }}" method="POST"
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/70 px-4 py-3">
                @csrf
                <label class="inline-flex items-center gap-2 text-xs font-bold text-emerald-950 cursor-pointer">
                    <input id="ship-select-all" type="checkbox" class="h-4 w-4 accent-emerald-700">
                    Select All Visible Orders
                </label>
                <div class="flex flex-wrap items-center gap-2.5">
                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="override_risk" value="1" class="h-3.5 w-3.5 accent-amber-600">
                        Override Fraud Hold
                    </label>
                    <input type="text" name="manual_tracking_code" placeholder="Optional manual tracking #" class="rounded-xl border border-emerald-300 bg-white px-3 py-1.5 text-xs font-mono">
                    <select name="courier_name" class="rounded-xl border border-emerald-300 bg-white px-3 py-1.5 text-xs font-bold">
                        @foreach($couriers as $cKey => $cMeta)
                            <option value="{{ $cKey }}" @selected(($settings['default_courier'] ?? 'Steadfast') === $cKey)>
                                {{ $cMeta['label'] }} {{ ($configuredCouriers[$cKey] ?? false) ? '(Live API Ready)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-xl bg-emerald-800 px-4 py-1.5 text-xs font-extrabold text-white hover:bg-emerald-900 cursor-pointer">
                        🚚 Dispatch via Live Courier API
                    </button>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="py-2.5 pr-2 text-left"><span class="sr-only">Select</span></th>
                            <th class="py-2.5 text-left">Order &amp; Destination</th>
                            <th class="py-2.5 text-left">Courier &amp; Tracking</th>
                            <th class="py-2.5 text-left">Live Tracking Sync</th>
                            <th class="py-2.5 text-right">Labels &amp; 80mm Receipt</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($orders as $order)
                            <tr class="align-top">
                                <td class="py-3 pr-2">
                                    <input type="checkbox" form="bulk-dispatch-form" name="order_ids[]" value="{{ $order->id }}" class="js-ship-check h-4 w-4 accent-emerald-700">
                                </td>
                                <td class="py-3">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-bold text-emerald-800 hover:underline">{{ $order->order_number }}</a>
                                        @if($order->isRisky())
                                            <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-black text-rose-800 uppercase">Risk: {{ $order->risk_level }}</span>
                                        @endif
                                    </div>
                                    <p class="text-xs font-semibold text-slate-900">{{ $order->customer_name }} ({{ $order->customer_phone }})</p>
                                    <p class="text-[11px] text-slate-500">{{ $order->area }}, {{ $order->district }} &bull; Due: @bdt($order->due_amount)</p>
                                </td>
                                <td class="py-3 text-xs">
                                    @if($order->courier_name)
                                        <p class="font-extrabold text-slate-900">{{ $order->courier_name }}</p>
                                        <p class="font-mono text-emerald-700">{{ $order->tracking_code ?? 'No Tracking #' }}</p>
                                        @if($order->courierTrackingUrl())
                                            <a href="{{ $order->courierTrackingUrl() }}" target="_blank" rel="noopener noreferrer" class="text-[11px] font-bold text-sky-700 hover:underline">Carrier Page ↗</a>
                                        @endif
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-600">Unassigned</span>
                                    @endif
                                </td>
                                <td class="py-3 space-y-1.5">
                                    <form action="{{ route('admin.shipping.sync', $order) }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <select name="courier_status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs bg-white">
                                            @foreach($courierStatuses as $csKey => $csLabel)
                                                <option value="{{ $csKey }}" @selected(($order->courier_status ?? 'pending') === $csKey)>{{ $csLabel }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-800 cursor-pointer">
                                            Set
                                        </button>
                                    </form>
                                    @if($order->courier_name && $order->tracking_code && in_array($order->courier_name, ['Pathao', 'Steadfast', 'RedX'], true))
                                        <form action="{{ route('admin.shipping.poll', $order) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 text-[11px] font-bold text-sky-800 hover:bg-sky-100 cursor-pointer">
                                                🔄 Poll Live {{ $order->courier_name }} API
                                            </button>
                                        </form>
                                    @endif
                                    @if($order->courier_synced_at)
                                        <p class="text-[10px] text-slate-400">Synced {{ $order->courier_synced_at->diffForHumans() }}</p>
                                    @endif
                                </td>
                                <td class="py-3 text-right whitespace-nowrap space-x-1">
                                    <a href="{{ route('admin.shipping.labels', ['ids' => $order->id]) }}" target="_blank" class="inline-block rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                        🏷️ Label
                                    </a>
                                    <a href="{{ route('admin.orders.thermal', $order) }}" target="_blank" class="inline-block rounded-lg bg-emerald-50 border border-emerald-200 px-2.5 py-1 text-xs font-bold text-emerald-800 hover:bg-emerald-100">
                                        🧾 80mm POS
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>{{ $orders->links() }}</div>
        </div>

        {{-- Shipping Zones & Real Courier Credentials Config --}}
        <form action="{{ route('admin.shipping.zones') }}" method="POST" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Bangladesh Shipping Zones &amp; Live Courier API Credentials</h2>
                    <p class="text-xs text-slate-500">Enter your real merchant API credentials from Pathao, Steadfast, RedX, CarryBee, and Paperfly.</p>
                </div>
                <div>
                    <label class="text-[11px] font-bold text-slate-600 mr-2">Default Courier</label>
                    <select name="default_courier" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-bold bg-white">
                        @foreach($couriers as $cKey => $cMeta)
                            <option value="{{ $cKey }}" @selected(($settings['default_courier'] ?? 'Steadfast') === $cKey)>{{ $cKey }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="rounded-2xl border border-slate-200 p-4 space-y-2">
                    <h3 class="text-xs font-extrabold uppercase text-emerald-900">Inside Dhaka Metro</h3>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600">Delivery Charge (BDT)</label>
                        <input type="number" name="shipping_inside_dhaka_fee" value="{{ $zones['inside_dhaka']['fee'] }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600">Free Shipping Over (BDT)</label>
                        <input type="number" name="shipping_inside_dhaka_free_over" value="{{ $zones['inside_dhaka']['free_over'] }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 p-4 space-y-2">
                    <h3 class="text-xs font-extrabold uppercase text-emerald-900">Dhaka Sub-urban</h3>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600">Delivery Charge (BDT)</label>
                        <input type="number" name="shipping_sub_dhaka_fee" value="{{ $zones['sub_dhaka']['fee'] }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600">Free Shipping Over (BDT)</label>
                        <input type="number" name="shipping_sub_dhaka_free_over" value="{{ $zones['sub_dhaka']['free_over'] }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 p-4 space-y-2">
                    <h3 class="text-xs font-extrabold uppercase text-emerald-900">Outside Dhaka (64 Districts)</h3>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600">Delivery Charge (BDT)</label>
                        <input type="number" name="shipping_outside_dhaka_fee" value="{{ $zones['outside_dhaka']['fee'] }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600">Free Shipping Over (BDT)</label>
                        <input type="number" name="shipping_outside_dhaka_free_over" value="{{ $zones['outside_dhaka']['free_over'] }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                </div>
            </div>

            {{-- Pathao, Steadfast, RedX, CarryBee, Paperfly Real Merchant API Credential Cards --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                <div class="rounded-2xl border border-slate-200 p-4 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between">
                        <h3 class="font-extrabold text-slate-900">1. Pathao Courier (Hermes Merchant API v1)</h3>
                        <span class="font-bold {{ ($configuredCouriers['Pathao'] ?? false) ? 'text-emerald-700' : 'text-slate-400' }}">{{ ($configuredCouriers['Pathao'] ?? false) ? 'Configured' : 'Unconfigured' }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="url" name="pathao_base_url" value="{{ $settings['pathao_base_url'] ?? 'https://api-hermes.pathao.com' }}" placeholder="Base URL" class="col-span-2 rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="pathao_client_id" value="{{ $settings['pathao_client_id'] ?? '' }}" placeholder="Client ID" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="password" name="pathao_client_secret" value="{{ $settings['pathao_client_secret'] ?? '' }}" placeholder="Client Secret" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="pathao_username" value="{{ $settings['pathao_username'] ?? '' }}" placeholder="Merchant Email" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="password" name="pathao_password" value="{{ $settings['pathao_password'] ?? '' }}" placeholder="Merchant Password" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="pathao_store_id" value="{{ $settings['pathao_store_id'] ?? '' }}" placeholder="Pathao Store ID (e.g. 55876)" class="col-span-2 rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 p-4 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between">
                        <h3 class="font-extrabold text-slate-900">2. Steadfast Courier (Packzy API v1)</h3>
                        <span class="font-bold {{ ($configuredCouriers['Steadfast'] ?? false) ? 'text-emerald-700' : 'text-slate-400' }}">{{ ($configuredCouriers['Steadfast'] ?? false) ? 'Configured' : 'Unconfigured' }}</span>
                    </div>
                    <div class="grid grid-cols-1 gap-2">
                        <input type="url" name="steadfast_base_url" value="{{ $settings['steadfast_base_url'] ?? 'https://portal.packzy.com/api/v1' }}" placeholder="Base URL" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="steadfast_api_key" value="{{ $settings['steadfast_api_key'] ?? '' }}" placeholder="Steadfast Api-Key" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="password" name="steadfast_secret_key" value="{{ $settings['steadfast_secret_key'] ?? '' }}" placeholder="Steadfast Secret-Key" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 p-4 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between">
                        <h3 class="font-extrabold text-slate-900">3. RedX Delivery (OpenAPI JWT)</h3>
                        <span class="font-bold {{ ($configuredCouriers['RedX'] ?? false) ? 'text-emerald-700' : 'text-slate-400' }}">{{ ($configuredCouriers['RedX'] ?? false) ? 'Configured' : 'Unconfigured' }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="url" name="redx_base_url" value="{{ $settings['redx_base_url'] ?? 'https://openapi.redx.com.bd/v1.0.0-beta' }}" placeholder="Base URL" class="col-span-2 rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="redx_api_token" value="{{ $settings['redx_api_token'] ?? '' }}" placeholder="JWT API-ACCESS-TOKEN" class="col-span-2 rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="redx_pickup_store_id" value="{{ $settings['redx_pickup_store_id'] ?? '' }}" placeholder="Pickup Store ID" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="number" name="redx_default_area_id" value="{{ $settings['redx_default_area_id'] ?? 1 }}" placeholder="Fallback Area ID" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 p-4 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between">
                        <h3 class="font-extrabold text-slate-900">4. CarryBee &amp; 5. Paperfly Merchant APIs</h3>
                        <span class="font-bold text-slate-500">Live Production</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="url" name="carrybee_base_url" value="{{ $settings['carrybee_base_url'] ?? 'https://merchant-api.carrybee.com' }}" placeholder="CarryBee URL" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="carrybee_store_id" value="{{ $settings['carrybee_store_id'] ?? '' }}" placeholder="CarryBee Store ID" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="carrybee_client_id" value="{{ $settings['carrybee_client_id'] ?? '' }}" placeholder="CarryBee Client ID" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="password" name="carrybee_client_secret" value="{{ $settings['carrybee_client_secret'] ?? '' }}" placeholder="CarryBee Secret" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="carrybee_client_context" value="{{ $settings['carrybee_client_context'] ?? '' }}" placeholder="CarryBee Client-Context" class="col-span-2 rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="url" name="paperfly_base_url" value="{{ $settings['paperfly_base_url'] ?? 'https://api.paperfly.com.bd' }}" placeholder="Paperfly URL" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="paperfly_api_key" value="{{ $settings['paperfly_api_key'] ?? '' }}" placeholder="Paperfly paperflykey" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="paperfly_username" value="{{ $settings['paperfly_username'] ?? '' }}" placeholder="Paperfly Username" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="password" name="paperfly_password" value="{{ $settings['paperfly_password'] ?? '' }}" placeholder="Paperfly Password" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2.5 text-xs font-extrabold text-white hover:bg-emerald-900 cursor-pointer">
                    💾 Save Shipping Rates &amp; Live Courier API Keys
                </button>
            </div>
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const master = document.getElementById('ship-select-all');
        const checks = document.querySelectorAll('.js-ship-check');
        master?.addEventListener('change', () => checks.forEach((cb) => cb.checked = master.checked));

        document.getElementById('bulk-print-labels-btn')?.addEventListener('click', () => {
            const ids = Array.from(checks).filter((c) => c.checked).map((c) => c.value);
            const base = @json(route('admin.shipping.labels'));
            const url = ids.length > 0 ? `${base}?ids=${ids.join(',')}` : base;
            window.open(url, '_blank');
        });
    });
    </script>
@endsection
