@extends('layouts.store')

@section('title', 'Order Confirmed — ' . $order->order_number)

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="rounded-3xl border border-emerald-200 bg-white p-8 sm:p-10 shadow-xl shadow-emerald-900/5">
        <div class="text-center space-y-3 border-b border-slate-200 pb-8">
            @if(!empty($storeSettings['invoice_logo']))
                <img src="{{ \App\Models\Product::resolveImageUrl($storeSettings['invoice_logo']) }}" alt="{{ $storeSettings['store_name'] ?? 'Store Logo' }}" class="mx-auto h-12 w-auto object-contain">
            @endif
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-3xl animate-bounce print:hidden">✅</div>
            <p class="text-xs font-extrabold uppercase tracking-widest text-emerald-700">{{ $storeSettings['store_name'] ?? 'DeshiBazar' }} &bull; Order Confirmed</p>
            <h1 class="text-3xl font-black text-slate-900">Thank You, {{ $order->customer_name }}!</h1>
            <p class="text-xs text-slate-500">
                {{ $storeSettings['store_address'] ?? '' }}
                @if(!empty($storeSettings['vat_bin'])) &bull; {{ $storeSettings['vat_bin'] }} @endif
            </p>
            <p class="text-sm text-slate-600">
                Your order <strong class="font-mono text-emerald-800">{{ $order->order_number }}</strong> has been received and is queued for confirmation.
            </p>
            <div class="pt-2 flex flex-wrap justify-center gap-3 print:hidden">
                <a href="{{ route('order.track', ['order_number' => $order->order_number]) }}" class="rounded-xl bg-emerald-800 px-5 py-2.5 text-xs font-bold text-white hover:bg-emerald-700">
                    Track Order Live
                </a>
                <button type="button" onclick="window.print()" class="rounded-xl border border-slate-300 px-5 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">
                    🖨️ Print Invoice
                </button>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Delivery To</h2>
                <p class="mt-1 font-bold text-slate-900">{{ $order->customer_name }}</p>
                <p class="text-slate-600">{{ $order->customer_phone }}</p>
                <p class="text-slate-600">{{ $order->shipping_address }}</p>
                <p class="text-slate-600">{{ $order->area ? $order->area . ', ' : '' }}{{ $order->district }}, {{ $order->division }}</p>
            </div>
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Payment Summary</h2>
                <p class="mt-1 font-bold text-slate-900">Method: {{ strtoupper($order->payment_method) }}</p>
                @if($order->payment_trx_id)
                    <p class="text-slate-600 font-mono">TrxID: {{ $order->payment_trx_id }}</p>
                @endif
                <p class="text-slate-600">Payment Status: <span class="font-semibold">{{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}</span></p>
                <p class="text-slate-600">Order Status: <span class="font-semibold text-emerald-700">{{ ucfirst($order->order_status) }}</span></p>
                @if($order->courier_name)
                    <p class="text-slate-600">Courier: <span class="font-semibold">{{ $order->courier_name }}</span> @if($order->tracking_code) (<code class="font-mono text-xs">{{ $order->tracking_code }}</code>) @endif</p>
                @endif
            </div>
        </div>

        <div class="mt-8 border-t border-slate-200 pt-6">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-700 mb-3">Items Ordered</h2>
            <div class="divide-y divide-slate-100 text-sm">
                @foreach($order->items as $item)
                    <div class="py-3 flex justify-between gap-4">
                        <div>
                            <p class="font-bold text-slate-900">{{ $item->product_name }}</p>
                            @if($item->variant)
                                <p class="text-xs font-semibold text-emerald-700">{{ $item->variant }}</p>
                            @endif
                            @if($item->custom_note)
                                <p class="text-xs text-slate-500">Note: {{ $item->custom_note }}</p>
                            @endif
                            <p class="text-xs text-slate-500">@bdt($item->unit_price) × {{ $item->quantity }}</p>
                        </div>
                        <span class="font-bold text-slate-900">@bdt($item->line_total)</span>
                    </div>
                @endforeach
            </div>

            <dl class="mt-4 border-t border-slate-200 pt-4 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="font-bold">@bdt($order->subtotal)</dd></div>
                @if($order->discount_amount > 0)
                    <div class="flex justify-between text-emerald-700"><dt>Discount</dt><dd class="font-bold">-@bdt($order->discount_amount)</dd></div>
                @endif
                @if(($order->vat_amount ?? 0) > 0)
                    <div class="flex justify-between"><dt class="text-slate-500">VAT ({{ $order->vat_rate }}%)</dt><dd class="font-bold">@bdt($order->vat_amount)</dd></div>
                @endif
                <div class="flex justify-between"><dt class="text-slate-500">Shipping</dt><dd class="font-bold">@bdt($order->shipping_cost)</dd></div>
                <div class="flex justify-between text-base border-t border-slate-200 pt-2"><dt class="font-black">Grand Total</dt><dd class="font-black text-emerald-800">@bdt($order->total)</dd></div>
                @if($order->paid_amount > 0)
                    <div class="flex justify-between text-xs text-emerald-700"><dt>Paid Amount</dt><dd class="font-bold">@bdt($order->paid_amount)</dd></div>
                @endif
                @if($order->due_amount > 0)
                    <div class="flex justify-between text-xs text-amber-700"><dt>Due on Delivery</dt><dd class="font-bold">@bdt($order->due_amount)</dd></div>
                @endif
            </dl>
            @if(!empty($storeSettings['invoice_footer_terms']))
                <p class="mt-6 border-t border-slate-100 pt-4 text-center text-xs text-slate-500">{{ $storeSettings['invoice_footer_terms'] }}</p>
            @endif
        </div>
    </div>
</div>
@if(($storeSettings['fb_pixel_enabled'] ?? '0') === '1' && !empty($storeSettings['fb_pixel_id']))
<script>
    if (typeof fbq === 'function') {
        fbq('track', 'Purchase', { value: {{ (float) $order->total }}, currency: @json($storeSettings['currency_code'] ?? 'BDT') });
    }
</script>
@endif
@if(($storeSettings['ga_enabled'] ?? '0') === '1' && !empty($storeSettings['ga_measurement_id']))
<script>
    if (typeof gtag === 'function') {
        gtag('event', 'purchase', {
            transaction_id: @json($order->order_number),
            value: {{ (float) $order->total }},
            currency: @json($storeSettings['currency_code'] ?? 'BDT')
        });
    }
</script>
@endif
@endsection
