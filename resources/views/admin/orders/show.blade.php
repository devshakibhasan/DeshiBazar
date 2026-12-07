@extends('layouts.admin')

@section('title', 'Order ' . $order->order_number . ' — Admin')
@section('heading', 'Order ' . $order->order_number)

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 space-y-6">
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4 mb-4">
                    <div class="flex items-start gap-3">
                        @if(!empty($storeSettings['invoice_logo']))
                            <img src="{{ $storeSettings['invoice_logo'] }}" alt="{{ $storeSettings['store_name'] ?? 'DeshiBazar' }}" class="h-11 w-auto rounded-lg object-contain border border-slate-200 p-1 bg-white">
                        @endif
                        <div>
                            <p class="text-sm font-black text-emerald-900">{{ $storeSettings['store_name'] ?? 'DeshiBazar' }}</p>
                            <p class="text-xs text-slate-500">{{ $storeSettings['store_address'] ?? 'Dhaka, Bangladesh' }} &bull; {{ $storeSettings['support_phone'] ?? '' }}</p>
                            @if(!empty($storeSettings['vat_bin']))
                                <p class="text-[11px] font-semibold text-slate-600">VAT / BIN: {{ $storeSettings['vat_bin'] }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="text-right">
                        <h2 class="text-base font-extrabold text-slate-900">Invoice &amp; Line Items ({{ $order->items->count() }})</h2>
                        <p class="text-xs text-slate-500">Order {{ $order->order_number }} &bull; {{ $order->created_at->format('d M Y, h:i A') }}</p>
                        <div class="print:hidden mt-2 flex flex-wrap justify-end gap-2">
                            <a href="{{ route('admin.orders.thermal', $order) }}" target="_blank" class="inline-flex items-center gap-1 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800 hover:bg-emerald-100">
                                🧾 80mm Receipt
                            </a>
                            <a href="{{ route('admin.shipping.labels', ['ids' => $order->id]) }}" target="_blank" class="inline-flex items-center gap-1 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                🏷️ Label
                            </a>
                            <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                🖨️ Print Invoice
                            </button>
                        </div>
                    </div>
                </div>
                <div class="divide-y divide-slate-100 text-sm">
                    @foreach($order->items as $item)
                        <div class="py-3 flex items-center justify-between gap-4">
                            <div>
                                <p class="font-bold text-slate-900">{{ $item->product_name }}</p>
                                @if($item->variant)
                                    <p class="text-xs font-bold text-emerald-700">{{ $item->variant }}</p>
                                @endif
                                @if($item->custom_note)
                                    <p class="text-xs text-slate-600">Customer Note: {{ $item->custom_note }}</p>
                                @endif
                                <p class="text-xs text-slate-500">@bdt($item->unit_price) × {{ $item->quantity }}</p>
                            </div>
                            <span class="font-extrabold">@bdt($item->line_total)</span>
                        </div>
                    @endforeach
                </div>

                <dl class="mt-4 border-t border-slate-200 pt-4 space-y-1.5 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="font-bold">@bdt($order->subtotal)</dd></div>
                    @if($order->discount_amount > 0)
                        <div class="flex justify-between text-emerald-700"><dt>Discount ({{ $order->coupon_code }})</dt><dd class="font-bold">-@bdt($order->discount_amount)</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-slate-500">Shipping ({{ str_replace('_', ' ', $order->delivery_zone) }})</dt><dd class="font-bold">@bdt($order->shipping_cost)</dd></div>
                    @if(($order->vat_amount ?? 0) > 0)
                        <div class="flex justify-between"><dt class="text-slate-500">VAT ({{ rtrim(rtrim(number_format((float) ($order->vat_rate ?? 0), 2), '0'), '.') }}%)</dt><dd class="font-bold">@bdt($order->vat_amount)</dd></div>
                    @endif
                    <div class="flex justify-between text-base border-t border-slate-200 pt-2"><dt class="font-black">Total</dt><dd class="font-black text-emerald-800">@bdt($order->total)</dd></div>
                    <div class="flex justify-between text-xs text-emerald-700"><dt>Paid Amount</dt><dd class="font-bold">@bdt($order->paid_amount)</dd></div>
                    <div class="flex justify-between text-xs text-amber-700"><dt>Due on Delivery</dt><dd class="font-bold">@bdt($order->due_amount)</dd></div>
                </dl>
                @if(!empty($storeSettings['invoice_footer_terms']))
                    <p class="mt-4 pt-3 border-t border-slate-100 text-xs text-slate-500">{{ $storeSettings['invoice_footer_terms'] }}</p>
                @endif
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm text-sm space-y-2">
                <h2 class="text-base font-extrabold text-slate-900 mb-2">Customer &amp; BD Shipping Address</h2>
                <p><strong>Name:</strong> {{ $order->customer_name }}</p>
                @php
                    $digitsOnlyPhone = preg_replace('/\D+/', '', (string) $order->customer_phone);
                    $waPhone = str_starts_with($digitsOnlyPhone, '880') ? $digitsOnlyPhone : '88'.$digitsOnlyPhone;
                @endphp
                <p><strong>Phone:</strong> {{ $order->customer_phone }}</p>
                <div class="print:hidden flex flex-wrap gap-2 pt-1 pb-1">
                    <a href="tel:{{ $order->customer_phone }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100">
                        📞 Call
                    </a>
                    <a href="https://wa.me/{{ $waPhone }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 border border-emerald-200 px-2.5 py-1 text-xs font-bold text-emerald-800 hover:bg-emerald-100">
                        💬 WhatsApp
                    </a>
                </div>
                <p><strong>Email:</strong> {{ $order->customer_email ?? '—' }}</p>
                <p><strong>Location:</strong> {{ $order->area ? $order->area . ', ' : '' }}{{ $order->district }}, {{ $order->division }}</p>
                <p><strong>Address:</strong> {{ $order->shipping_address }}</p>
                <p><strong>Payment:</strong> <span class="uppercase font-bold">{{ $order->payment_method }}</span> &bull; Status: <span class="uppercase font-bold">{{ str_replace('_', ' ', $order->payment_status) }}</span> @if($order->payment_trx_id) &bull; TrxID: <code class="font-mono bg-amber-50 px-2 py-0.5 rounded">{{ $order->payment_trx_id }}</code> @endif</p>
                @if($order->payment_screenshot)
                    <p class="print:hidden"><strong>Payment Proof:</strong> <a href="{{ $order->payment_screenshot }}" target="_blank" rel="noopener noreferrer" class="font-bold text-emerald-700 hover:underline">🖼️ View Customer Payment Screenshot</a></p>
                @endif
                @if($order->cod_reconciled)
                    <p><strong>COD Reconciled:</strong> Collected @bdt($order->cod_collected_amount) (Ref: <code class="font-mono">{{ $order->cod_settlement_ref }}</code>)</p>
                @endif
                @if($order->courier_name || $order->tracking_code)
                    @php $courierUrl = $order->courierTrackingUrl(); @endphp
                    <p>
                        <strong>Courier Dispatch:</strong> {{ $order->courier_name ?? '—' }}
                        @if($order->tracking_code)
                            &bull; Consignment: <code class="font-mono bg-emerald-50 text-emerald-800 px-2 py-0.5 rounded">{{ $order->tracking_code }}</code>
                        @endif
                        @if($courierUrl)
                            <a href="{{ $courierUrl }}" target="_blank" rel="noopener noreferrer" class="print:hidden ml-2 text-xs font-bold text-emerald-700 hover:underline">Track Live ↗</a>
                        @endif
                    </p>
                @endif
                @if($order->notes)
                    <p><strong>Customer Note:</strong> {{ $order->notes }}</p>
                @endif
                @if($order->admin_notes)
                    <p class="print:hidden"><strong>Staff Note:</strong> {{ $order->admin_notes }}</p>
                @endif
            </div>

            {{-- COD Fraud & Customer Order History --}}
            <div class="print:hidden rounded-3xl border {{ $order->isRisky() ? 'border-rose-300 bg-rose-50/50' : 'border-slate-200 bg-white' }} p-6 shadow-sm space-y-3 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-extrabold text-slate-900">COD Fraud Check &amp; Customer History</h2>
                    <span class="rounded-full px-3 py-0.5 text-xs font-black uppercase {{ $order->risk_level === 'high' ? 'bg-rose-600 text-white' : ($order->risk_level === 'medium' ? 'bg-amber-500 text-emerald-950' : 'bg-emerald-100 text-emerald-800') }}">
                        Risk {{ $order->risk_score }}/100 ({{ $order->risk_level }}) &bull; {{ $order->fraud_status }}
                    </span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="rounded-xl bg-white border border-slate-200 p-3"><span class="text-slate-500 block">Prior Orders</span><strong>{{ $phoneHistory['total_orders'] }}</strong></div>
                    <div class="rounded-xl bg-white border border-slate-200 p-3"><span class="text-emerald-700 block">Delivered</span><strong class="text-emerald-800">{{ $phoneHistory['delivered'] }}</strong></div>
                    <div class="rounded-xl bg-white border border-slate-200 p-3"><span class="text-rose-700 block">Failed / Cancelled</span><strong class="text-rose-800">{{ $phoneHistory['failed_or_cancelled'] }}</strong></div>
                    <div class="rounded-xl bg-white border border-slate-200 p-3"><span class="text-slate-500 block">Delivery Rate</span><strong>{{ $phoneHistory['success_rate'] }}%</strong></div>
                </div>
                @if(!empty($order->risk_flags))
                    <ul class="list-disc pl-5 text-xs font-bold text-rose-800 space-y-0.5">
                        @foreach($order->risk_flags as $flag)
                            <li>{{ $flag }}</li>
                        @endforeach
                    </ul>
                @endif
                @if(auth()->user()->hasPermission('fraud'))
                    <div class="flex flex-wrap gap-2 pt-1">
                        <form action="{{ route('admin.fraud.external-check', $order) }}" method="POST">
                            @csrf
                            <button type="submit" class="rounded-xl border border-sky-300 bg-sky-50 px-3.5 py-1.5 text-xs font-bold text-sky-900 cursor-pointer">🔎 Sync Live Courier Fraud API</button>
                        </form>
                        <form action="{{ route('admin.fraud.review', $order) }}" method="POST" class="flex flex-wrap gap-2">
                            @csrf
                            @method('PATCH')
                            <button type="submit" name="decision" value="verified" class="rounded-xl bg-emerald-700 px-3.5 py-1.5 text-xs font-bold text-white cursor-pointer">✓ Clear Fraud Flag</button>
                            <button type="submit" name="decision" value="blocked" class="rounded-xl bg-rose-700 px-3.5 py-1.5 text-xs font-bold text-white cursor-pointer">⛔ Block Order</button>
                        </form>
                    </div>
                @endif
                @if(is_array($order->external_fraud_report) && ($order->external_fraud_report['ok'] ?? false))
                    <div class="rounded-xl border border-emerald-200 bg-white p-3 text-xs">
                        <strong>External Courier Parcel History:</strong>
                        {{ $order->external_fraud_report['total_delivered'] ?? 0 }} delivered / {{ $order->external_fraud_report['total_cancelled'] ?? 0 }} cancelled of {{ $order->external_fraud_report['total_parcels'] ?? 0 }} ({{ $order->external_fraud_report['success_ratio'] ?? 100 }}% success)
                    </div>
                @endif
            </div>
        </div>

        <div class="lg:col-span-4 print:hidden space-y-6">
            <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                @csrf
                @method('PATCH')
                <h2 class="text-base font-extrabold text-slate-900">Update Order Status &amp; Courier</h2>

                <div>
                    <label for="st-order" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Order Status</label>
                    <select id="st-order" name="order_status" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                        @foreach($statuses as $k => $label)
                            <option value="{{ $k }}" @selected($order->order_status === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="st-pay" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Payment Status</label>
                    <select id="st-pay" name="payment_status" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                        <option value="unpaid" @selected($order->payment_status === 'unpaid')>Unpaid (COD)</option>
                        <option value="pending_verification" @selected($order->payment_status === 'pending_verification')>Pending Verification (MFS)</option>
                        <option value="partially_paid" @selected($order->payment_status === 'partially_paid')>Partially Paid (Advance + COD)</option>
                        <option value="paid" @selected($order->payment_status === 'paid')>Paid</option>
                        <option value="refunded" @selected($order->payment_status === 'refunded')>Refunded</option>
                    </select>
                </div>

                <div class="border-t border-slate-200 pt-3 space-y-3">
                    <p class="text-xs font-extrabold uppercase tracking-wider text-emerald-800">🚚 Bangladesh Courier Dispatch</p>
                    <div>
                        <label for="st-courier" class="block text-xs font-bold uppercase text-slate-600 mb-1">Courier Partner</label>
                        <select id="st-courier" name="courier_name" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                            <option value="">Not Assigned Yet</option>
                            @foreach($couriers as $courierKey => $courierMeta)
                                <option value="{{ $courierKey }}" @selected(old('courier_name', $order->courier_name) === $courierKey)>{{ $courierMeta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="st-tracking" class="block text-xs font-bold uppercase text-slate-600 mb-1">Consignment / Tracking Code</label>
                        <input id="st-tracking" type="text" name="tracking_code" value="{{ old('tracking_code', $order->tracking_code) }}" placeholder="e.g. SF-92837412"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono">
                    </div>
                    <div>
                        <label for="st-courier-sync" class="block text-xs font-bold uppercase text-slate-600 mb-1">Courier Delivery Stage</label>
                        <select id="st-courier-sync" name="courier_status" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                            <option value="">— Keep Unchanged —</option>
                            @foreach($courierStatuses as $csKey => $csLabel)
                                <option value="{{ $csKey }}" @selected(old('courier_status', $order->courier_status) === $csKey)>{{ $csLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="st-notes" class="block text-xs font-bold uppercase text-slate-600 mb-1">Internal Staff Note</label>
                        <textarea id="st-notes" name="admin_notes" rows="2" placeholder="Delivery instructions or verification remarks..."
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs">{{ old('admin_notes', $order->admin_notes) }}</textarea>
                    </div>
                </div>

                <button type="submit" class="w-full rounded-xl bg-emerald-800 py-3 text-sm font-extrabold text-white hover:bg-emerald-700 cursor-pointer">
                    Update Status &amp; Courier
                </button>
            </form>

            {{-- Edit Customer & Shipping Details --}}
            <form action="{{ route('admin.orders.update-details', $order) }}" method="POST" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-3">
                @csrf
                @method('PUT')
                <h2 class="text-base font-extrabold text-slate-900">Edit Customer &amp; Shipping</h2>
                <div>
                    <label for="ord-ed-name" class="block text-xs font-bold uppercase text-slate-600 mb-1">Customer Name *</label>
                    <input id="ord-ed-name" type="text" name="customer_name" value="{{ old('customer_name', $order->customer_name) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="ord-ed-phone" class="block text-xs font-bold uppercase text-slate-600 mb-1">Phone *</label>
                        <input id="ord-ed-phone" type="tel" name="customer_phone" value="{{ old('customer_phone', $order->customer_phone) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label for="ord-ed-email" class="block text-xs font-bold uppercase text-slate-600 mb-1">Email</label>
                        <input id="ord-ed-email" type="email" name="customer_email" value="{{ old('customer_email', $order->customer_email) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="ord-ed-dist" class="block text-xs font-bold uppercase text-slate-600 mb-1">District *</label>
                        <select id="ord-ed-dist" name="district" required class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white">
                            @foreach($districts as $dist)
                                <option value="{{ $dist }}" @selected(old('district', $order->district) === $dist)>{{ $dist }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ord-ed-area" class="block text-xs font-bold uppercase text-slate-600 mb-1">Thana / Area *</label>
                        <select id="ord-ed-area" name="area" required class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white"></select>
                    </div>
                </div>
                <div>
                    <label for="ord-ed-addr" class="block text-xs font-bold uppercase text-slate-600 mb-1">Shipping Address *</label>
                    <textarea id="ord-ed-addr" name="shipping_address" rows="2" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">{{ old('shipping_address', $order->shipping_address) }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="ord-ed-zone" class="block text-xs font-bold uppercase text-slate-600 mb-1">Zone</label>
                        <select id="ord-ed-zone" name="delivery_zone" class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white">
                            @foreach($deliveryZones as $zk => $zv)
                                <option value="{{ $zk }}" @selected(old('delivery_zone', $order->delivery_zone) === $zk)>{{ $zv['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ord-ed-pay" class="block text-xs font-bold uppercase text-slate-600 mb-1">Method</label>
                        <select id="ord-ed-pay" name="payment_method" class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white">
                            @foreach($paymentMethods as $pk => $pv)
                                <option value="{{ $pk }}" @selected(old('payment_method', $order->payment_method) === $pk)>{{ strtoupper($pk) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="ord-ed-trx" class="block text-xs font-bold uppercase text-slate-600 mb-1">TrxID (Optional)</label>
                    <input id="ord-ed-trx" type="text" name="payment_trx_id" value="{{ old('payment_trx_id', $order->payment_trx_id) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
                </div>
                <div>
                    <label for="ord-ed-cust-note" class="block text-xs font-bold uppercase text-slate-600 mb-1">Customer Note</label>
                    <input id="ord-ed-cust-note" type="text" name="notes" value="{{ old('notes', $order->notes) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                </div>
                <button type="submit" class="w-full rounded-xl bg-slate-900 py-2.5 text-xs font-extrabold text-white hover:bg-emerald-800 cursor-pointer">
                    Save Order Details
                </button>
            </form>

            <form action="{{ route('admin.orders.destroy', $order) }}" method="POST" onsubmit="return confirm('Permanently delete order {{ $order->order_number }}?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="w-full rounded-2xl border border-rose-200 bg-rose-50 py-2.5 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                    🗑️ Delete Order
                </button>
            </form>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const thanas = @json($districtThanas);
        const distEl = document.getElementById('ord-ed-dist');
        const areaEl = document.getElementById('ord-ed-area');
        function fill(selected = '') {
            if (!distEl || !areaEl) return;
            const list = thanas[distEl.value] || [];
            areaEl.innerHTML = '<option value="">Select Thana...</option>';
            list.forEach((t) => {
                const o = document.createElement('option');
                o.value = t;
                o.textContent = t;
                if (t === selected) o.selected = true;
                areaEl.appendChild(o);
            });
        }
        distEl?.addEventListener('change', () => fill(''));
        fill(@json(old('area', $order->area ?? '')));
    });
    </script>
@endsection
