@extends('layouts.store')

@section('title', 'Track Order — DeshiBazar')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="text-center">
        <p class="text-xs font-extrabold uppercase tracking-widest text-emerald-700">Real-Time Status</p>
        <h1 class="mt-1 text-3xl font-black text-slate-900">Track Your DeshiBazar Order</h1>
        <p class="mt-2 text-sm text-slate-500">Enter your order number (e.g., <span class="font-mono font-bold">DB-2026-1001</span>) to check delivery progress.</p>
    </div>

    <search class="mt-8">
        <form action="{{ route('order.track') }}" method="GET" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-5">
                <label for="track-num" class="block text-xs font-bold text-slate-600 mb-1">Order Number *</label>
                <input id="track-num" type="text" name="order_number" value="{{ request('order_number') }}" required placeholder="DB-2026-1001"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase font-mono">
            </div>
            <div class="sm:col-span-4">
                <label for="track-phone" class="block text-xs font-bold text-slate-600 mb-1">
                    Mobile Number @guest * @else (Optional) @endguest
                </label>
                <input id="track-phone" type="tel" name="phone" value="{{ request('phone') }}" placeholder="017XXXXXXXX"
                    @guest required @endguest
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div class="sm:col-span-3 flex items-end">
                <button type="submit" class="w-full rounded-xl bg-emerald-800 py-2.5 text-sm font-bold text-white hover:bg-emerald-700 transition cursor-pointer">
                    Track Now
                </button>
            </div>
        </form>
    </search>

    @if($searched)
        @if($order)
            @php
                $steps = ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
                $currentIndex = array_search($order->order_status, $steps, true);
            @endphp
            <div class="mt-8 rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
                    <div>
                        <span class="font-mono text-lg font-black text-emerald-800">{{ $order->order_number }}</span>
                        <p class="text-xs text-slate-500">Placed on {{ $order->created_at->format('d M Y, h:i A') }}</p>
                    </div>
                    <span class="rounded-full bg-emerald-100 px-4 py-1.5 text-xs font-extrabold uppercase text-emerald-800">
                        {{ $order->order_status }}
                    </span>
                </div>

                @if($order->order_status === 'cancelled')
                    <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-sm font-bold text-rose-800">
                        This order has been cancelled.
                    </div>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 sm:gap-2 text-center">
                        @foreach($steps as $idx => $step)
                            @php $done = $currentIndex !== false && $idx <= $currentIndex; @endphp
                            <div>
                                <div class="mx-auto flex h-9 w-9 items-center justify-center rounded-full text-xs font-bold {{ $done ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-400' }}">
                                    {{ $done ? '✓' : $idx + 1 }}
                                </div>
                                <p class="mt-2 text-[11px] font-bold capitalize {{ $done ? 'text-emerald-800' : 'text-slate-400' }}">{{ $step }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="rounded-2xl bg-slate-50 p-4 text-sm flex flex-wrap justify-between gap-4">
                    <span><strong>Destination:</strong> {{ $order->area ? $order->area . ', ' : '' }}{{ $order->district }}, {{ $order->division }}</span>
                    <span><strong>Total:</strong> @bdt($order->total) ({{ strtoupper($order->payment_method) }})</span>
                </div>

                @if($order->courier_name || $order->tracking_code)
                    @php $trackUrl = $order->courierTrackingUrl(); @endphp
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <div>
                            <p class="text-xs font-extrabold uppercase tracking-wider text-emerald-700">🚚 Courier Dispatch Details</p>
                            <p class="mt-1 font-bold text-slate-900">
                                {{ $order->courier_name ?: 'Assigned Courier' }}
                                @if($order->tracking_code)
                                    &bull; Tracking Code: <span class="font-mono text-emerald-800">{{ $order->tracking_code }}</span>
                                @endif
                            </p>
                        </div>
                        @if($trackUrl)
                            <a href="{{ $trackUrl }}" target="_blank" rel="noopener noreferrer"
                                class="rounded-xl bg-emerald-800 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 transition">
                                Track on {{ $order->courier_name }} ↗
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        @elseif($verificationRequired)
            <div class="mt-8 rounded-3xl border border-amber-200 bg-amber-50 p-6 text-center text-sm font-semibold text-amber-900">
                Please enter the 11-digit mobile number used at checkout to verify and view this order.
            </div>
        @else
            <div class="mt-8 rounded-3xl border border-rose-200 bg-rose-50 p-6 text-center text-sm font-semibold text-rose-900">
                No order found matching that Order Number and Mobile Number. Please check and try again.
            </div>
        @endif
    @endif
</div>
@endsection
