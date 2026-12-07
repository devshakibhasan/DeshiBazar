@extends('layouts.admin')

@section('title', 'COD Fraud Detection — Admin')
@section('heading', 'Bangladesh Live Courier Fraud Detection & Order Risk Shield')

@section('content')
    <div class="space-y-6">
        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-3xl border border-amber-200 bg-amber-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-amber-800">Flagged Awaiting Review</p>
                <p class="mt-1.5 text-2xl font-black text-amber-900">{{ $stats['flagged'] }}</p>
            </div>
            <div class="rounded-3xl border border-rose-200 bg-rose-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-rose-800">High-Risk Orders</p>
                <p class="mt-1.5 text-2xl font-black text-rose-900">{{ $stats['high_risk'] }}</p>
            </div>
            <div class="rounded-3xl border border-emerald-200 bg-emerald-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-emerald-800">Verified Clear</p>
                <p class="mt-1.5 text-2xl font-black text-emerald-900">{{ $stats['verified'] }}</p>
            </div>
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-slate-500">Blocked / Cancelled</p>
                <p class="mt-1.5 text-2xl font-black text-slate-900">{{ $stats['blocked'] }}</p>
            </div>
        </div>

        {{-- Live Multi-Courier Phone Number Checker --}}
        <div class="rounded-3xl border border-emerald-200 bg-white p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Live BD Phone Courier Fraud Checker (Pathao, Steadfast, RedX, CarryBee)</h2>
                    <p class="text-xs text-slate-500">Check any customer mobile number against our store order history + your live BD Courier / FraudBD API.</p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-extrabold {{ !empty($settings['fraud_api_key']) ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">
                    {{ !empty($settings['fraud_api_key']) ? '🟢 Live External API Connected ('.strtoupper($settings['fraud_api_provider'] ?? 'bdcourier').')' : '⚠️ External API Key Required' }}
                </span>
            </div>

            <form action="{{ route('admin.fraud.lookup') }}" method="POST" class="flex flex-wrap items-center gap-3">
                @csrf
                <input type="tel" name="phone" value="{{ old('phone', session('fraud_lookup.phone')) }}" placeholder="Enter 11-digit BD mobile (e.g. 01712345678)" required class="flex-1 min-w-[240px] rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-mono">
                <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2.5 text-xs font-extrabold text-white hover:bg-emerald-900 cursor-pointer">
                    🔎 Run Live Courier Fraud Check
                </button>
            </form>

            @if($lookup = session('fraud_lookup'))
                @php $ext = $lookup['external']; $loc = $lookup['local']; @endphp
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <strong class="text-sm text-slate-900">Phone Report: {{ $lookup['phone'] }}</strong>
                        <span>Local Store History: <strong>{{ $loc['delivered'] }}</strong> delivered, <strong class="text-rose-700">{{ $loc['failed_or_cancelled'] }}</strong> failed/cancelled ({{ $loc['success_rate'] }}%)</span>
                    </div>

                    @if(!empty($ext['ok']))
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="rounded-xl bg-white border border-slate-200 p-3"><span class="text-slate-500 block">Nationwide Parcels</span><strong class="text-base">{{ $ext['total_parcels'] }}</strong></div>
                            <div class="rounded-xl bg-white border border-slate-200 p-3"><span class="text-emerald-700 block">Total Delivered</span><strong class="text-base text-emerald-800">{{ $ext['total_delivered'] }}</strong></div>
                            <div class="rounded-xl bg-white border border-slate-200 p-3"><span class="text-rose-700 block">Total Cancelled</span><strong class="text-base text-rose-800">{{ $ext['total_cancelled'] }}</strong></div>
                            <div class="rounded-xl bg-white border border-slate-200 p-3"><span class="text-slate-500 block">Delivery Success</span><strong class="text-base">{{ $ext['success_ratio'] }}%</strong></div>
                        </div>
                        @if(!empty($ext['couriers']))
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5">
                                @foreach($ext['couriers'] as $cData)
                                    <div class="rounded-xl bg-white border border-slate-200 p-2.5">
                                        <p class="font-extrabold text-slate-900">{{ $cData['name'] }}</p>
                                        <p class="text-slate-600">Delivered {{ $cData['delivered'] }}/{{ $cData['total'] }} &bull; Cancel: <strong class="text-rose-700">{{ $cData['cancelled'] }}</strong></p>
                                        <p class="font-bold text-emerald-700">Ratio: {{ $cData['ratio'] }}%</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @else
                        <div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-rose-900 font-semibold">
                            ⚠️ {{ $ext['error'] ?? 'External Courier Fraud API did not return data.' }}
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- Threshold Config, External Fraud API Keys & Re-scan --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <form action="{{ route('admin.fraud.rules') }}" method="POST" class="lg:col-span-2 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                @csrf
                <h2 class="text-base font-extrabold text-slate-900">External Fraud Checker API &amp; COD Risk Rules</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="fr-prov" class="block text-xs font-bold uppercase text-slate-600 mb-1">API Provider</label>
                        <select id="fr-prov" name="fraud_api_provider" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="bdcourier" @selected(($settings['fraud_api_provider'] ?? 'bdcourier') === 'bdcourier')>BD Courier (bdcourier.com)</option>
                            <option value="fraudbd" @selected(($settings['fraud_api_provider'] ?? '') === 'fraudbd')>FraudBD (fraudbd.com)</option>
                            <option value="custom" @selected(($settings['fraud_api_provider'] ?? '') === 'custom')>Custom Fraud API URL</option>
                        </select>
                    </div>
                    <div>
                        <label for="fr-url" class="block text-xs font-bold uppercase text-slate-600 mb-1">Fraud Check API URL</label>
                        <input id="fr-url" type="url" name="fraud_api_url" value="{{ $settings['fraud_api_url'] ?? 'https://bdcourier.com/api/courier-check' }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="fr-key" class="block text-xs font-bold uppercase text-slate-600 mb-1">Merchant Fraud API Key</label>
                        <input id="fr-key" type="password" name="fraud_api_key" value="{{ $settings['fraud_api_key'] ?? '' }}" placeholder="Paste BD Courier / FraudBD key" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="fr-cod" class="block text-xs font-bold uppercase text-slate-600 mb-1">High-Risk Unpaid COD Threshold (BDT)</label>
                        <input id="fr-cod" type="number" min="500" step="100" name="fraud_high_cod_threshold" value="{{ $settings['fraud_high_cod_threshold'] ?? 5000 }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label for="fr-hrs" class="block text-xs font-bold uppercase text-slate-600 mb-1">Repeated Phone Window (Hours)</label>
                        <input id="fr-hrs" type="number" min="1" max="168" name="fraud_repeat_hours" value="{{ $settings['fraud_repeat_hours'] ?? 24 }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-1.5">
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                            <input type="checkbox" name="fraud_api_auto_check" value="1" @checked(($settings['fraud_api_auto_check'] ?? '1') === '1') class="h-4 w-4 accent-emerald-700">
                            Auto-query live Courier Fraud API when COD orders are placed
                        </label>
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                            <input type="checkbox" name="fraud_auto_hold_high_risk" value="1" @checked(($settings['fraud_auto_hold_high_risk'] ?? '1') === '1') class="h-4 w-4 accent-rose-600">
                            Hold flagged orders from Courier Auto-Dispatch until staff verify
                        </label>
                    </div>
                    <button type="submit" class="rounded-xl bg-emerald-800 px-4 py-2 text-xs font-extrabold text-white hover:bg-emerald-900 cursor-pointer">
                        Save API &amp; Fraud Rules
                    </button>
                </div>
            </form>

            <div class="rounded-3xl border border-amber-200 bg-amber-50/50 p-6 shadow-sm flex flex-col justify-between space-y-4">
                <div>
                    <h2 class="text-base font-extrabold text-amber-950">Re-Scan Active COD Queue</h2>
                    <p class="mt-1 text-xs text-amber-900/80">Recalculates store customer delivery history, repeat-phone velocity, address completeness, and external courier risk ratios.</p>
                </div>
                <form action="{{ route('admin.fraud.rescan') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full rounded-xl bg-amber-500 px-4 py-2.5 text-xs font-extrabold text-emerald-950 hover:bg-amber-400 cursor-pointer">
                        🔍 Re-Scan All Active Orders
                    </button>
                </form>
            </div>
        </div>

        {{-- Flagged Orders & Phone History Table --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2 text-xs font-bold">
                    @foreach(['flagged' => 'Flagged Queue', 'high' => 'High Risk', 'verified' => 'Cleared', 'blocked' => 'Blocked', 'all' => 'All Orders'] as $fk => $fl)
                        <a href="{{ route('admin.fraud.index', ['filter' => $fk]) }}"
                           class="rounded-xl px-3 py-1.5 {{ $filter === $fk ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                            {{ $fl }}
                        </a>
                    @endforeach
                </div>

                <form action="{{ route('admin.fraud.index') }}" method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="filter" value="all">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search phone or order #..." class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                    <button type="submit" class="rounded-xl bg-slate-900 px-3.5 py-1.5 text-xs font-bold text-white cursor-pointer">Search</button>
                </form>
            </div>

            @if($orders->isEmpty())
                <p class="py-6 text-sm text-slate-500">No orders found in this fraud filter.</p>
            @else
                <div class="space-y-3">
                    @foreach($orders as $order)
                        @php
                            $hist = $phoneHistories[$order->id] ?? ['delivered' => 0, 'failed_or_cancelled' => 0, 'total_orders' => 0, 'success_rate' => 100];
                            $extReport = $order->external_fraud_report;
                        @endphp
                        <div class="rounded-2xl border p-4 space-y-3 {{ $order->risk_level === 'high' ? 'border-rose-300 bg-rose-50/40' : ($order->risk_level === 'medium' ? 'border-amber-300 bg-amber-50/30' : 'border-slate-200') }}">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="space-y-1 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-sm font-black text-emerald-900 hover:underline">{{ $order->order_number }}</a>
                                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-black uppercase {{ $order->risk_level === 'high' ? 'bg-rose-600 text-white' : ($order->risk_level === 'medium' ? 'bg-amber-500 text-emerald-950' : 'bg-emerald-100 text-emerald-800') }}">
                                            Score {{ $order->risk_score }}/100 ({{ $order->risk_level }})
                                        </span>
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold uppercase text-slate-700">
                                            {{ $order->fraud_status }}
                                        </span>
                                    </div>
                                    <p class="text-sm font-bold text-slate-900">
                                        {{ $order->customer_name }} &bull; {{ $order->customer_phone }} &bull; {{ strtoupper($order->payment_method) }} (@bdt($order->total))
                                    </p>
                                    <p class="text-xs text-slate-600">{{ $order->shipping_address }} ({{ $order->area }}, {{ $order->district }})</p>
                                    @if(!empty($order->risk_flags))
                                        <ul class="mt-2 list-disc pl-5 text-xs font-semibold text-rose-800 space-y-0.5">
                                            @foreach($order->risk_flags as $flag)
                                                <li>{{ $flag }}</li>
                                            @endforeach
                                        </ul>
                                    @endif

                                    @if(is_array($extReport) && ($extReport['ok'] ?? false))
                                        <div class="mt-2 rounded-xl border border-emerald-200 bg-white p-2.5 text-xs">
                                            <strong>Live Courier API ({{ $extReport['checked_at'] ?? '' }}):</strong>
                                            {{ $extReport['total_delivered'] ?? 0 }} delivered / {{ $extReport['total_cancelled'] ?? 0 }} cancelled of {{ $extReport['total_parcels'] ?? 0 }} parcels ({{ $extReport['success_ratio'] ?? 100 }}% success)
                                        </div>
                                    @elseif(is_array($extReport) && !empty($extReport['error']))
                                        <p class="mt-1 text-[11px] text-amber-800">API Notice: {{ $extReport['error'] }}</p>
                                    @endif
                                </div>

                                <div class="rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-xs space-y-1 min-w-[210px]">
                                    <p class="font-extrabold text-slate-700 uppercase text-[10px]">Store Order History</p>
                                    <p>Prior Orders: <strong>{{ $hist['total_orders'] }}</strong></p>
                                    <p class="text-emerald-700">Delivered: <strong>{{ $hist['delivered'] }}</strong></p>
                                    <p class="text-rose-700">Failed / Cancelled: <strong>{{ $hist['failed_or_cancelled'] }}</strong></p>
                                    <p>Success Rate: <strong>{{ $hist['success_rate'] }}%</strong></p>
                                    <form action="{{ route('admin.fraud.external-check', $order) }}" method="POST" class="pt-1">
                                        @csrf
                                        <button type="submit" class="w-full rounded-lg border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-900 hover:bg-emerald-100 cursor-pointer">
                                            🔎 Sync Live Courier API
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <form action="{{ route('admin.fraud.review', $order) }}" method="POST" class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-200/70">
                                @csrf
                                @method('PATCH')
                                <input type="text" name="admin_notes" placeholder="Call confirmation note (e.g. Verified customer over phone)..." class="flex-1 min-w-[220px] rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                                <button type="submit" name="decision" value="verified" class="rounded-xl bg-emerald-700 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-800 cursor-pointer">
                                    ✓ Verify &amp; Clear to Ship
                                </button>
                                <button type="submit" name="decision" value="blocked" class="rounded-xl bg-rose-700 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-rose-800 cursor-pointer">
                                    ⛔ Block &amp; Cancel Order
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>

                <div>{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
@endsection
