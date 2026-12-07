@extends('layouts.store')

@section('title', 'Checkout — DeshiBazar Bangladesh')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
    <h1 class="text-2xl sm:text-3xl font-black text-slate-900">Secure Bangladesh Checkout</h1>
    <p class="mt-1 text-sm text-slate-500">Fast Cash on Delivery, bKash, Nagad &amp; Card across all 64 districts.</p>

    @if($errors->any())
        <div role="alert" class="mt-5 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('checkout.place') }}" method="POST" enctype="multipart/form-data" class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-8" id="checkout-form"
          data-capture-url="{{ route('checkout.capture-lead') }}">
        @csrf

        <div class="lg:col-span-7 space-y-6">
            {{-- Contact & Delivery Address (District + Thana / Area only) --}}
            <div class="reveal-card rounded-3xl border border-slate-200 bg-white p-5 sm:p-8 shadow-sm space-y-5">
                <h2 class="text-lg font-extrabold text-slate-900">1. Shipping Details</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="customer_name" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Full Name *</label>
                        <input id="customer_name" type="text" name="customer_name" autocomplete="name" required
                            value="{{ old('customer_name', $user->name ?? '') }}"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm">
                    </div>
                    <div>
                        <label for="customer_phone" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Mobile Number (BD) *</label>
                        <input id="customer_phone" type="tel" name="customer_phone" autocomplete="tel" inputmode="tel" required
                            placeholder="017XXXXXXXX" value="{{ old('customer_phone', $user->phone ?? '') }}"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm">
                    </div>
                </div>

                <div>
                    <label for="customer_email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Email (Optional, for invoice)</label>
                    <input id="customer_email" type="email" name="customer_email" autocomplete="email"
                        value="{{ old('customer_email', $user->email ?? '') }}"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="district-select" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">District *</label>
                        @php $selectedDistrict = old('district', $user->district ?? ''); @endphp
                        <select id="district-select" name="district" required class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm bg-white">
                            <option value="">Select District...</option>
                            @foreach($districts as $dist)
                                <option value="{{ $dist }}" @selected($selectedDistrict === $dist)>{{ $dist }}</option>
                            @endforeach
                        </select>
                        <p id="district-error" class="mt-1 hidden text-xs font-semibold text-rose-600">⚠️ Please select a District.</p>
                    </div>
                    <div>
                        <label for="area" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Thana / Area *</label>
                        <select id="area" name="area" required class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm bg-white"></select>
                        <p id="area-error" class="mt-1 hidden text-xs font-semibold text-rose-600">⚠️ Please select a Thana / Area before confirming order.</p>
                    </div>
                </div>

                <div>
                    <label for="shipping_address" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Full Street / House / Flat Address *</label>
                    <textarea id="shipping_address" name="shipping_address" rows="2" autocomplete="street-address" required
                        placeholder="House, Road, Block/Sector, Landmark..."
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm">{{ old('shipping_address', $user->address ?? '') }}</textarea>
                </div>

                <div>
                    <label for="notes" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Delivery Note (Optional)</label>
                    <input id="notes" type="text" name="notes" value="{{ old('notes') }}" placeholder="e.g. Call before delivery"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm">
                </div>
            </div>

            {{-- Delivery Zone --}}
            <fieldset class="reveal-card rounded-3xl border border-slate-200 bg-white p-5 sm:p-8 shadow-sm space-y-4">
                <legend class="text-lg font-extrabold text-slate-900 px-1">2. Delivery Zone</legend>
                <div class="space-y-3">
                    @foreach($deliveryZones as $zoneKey => $zone)
                        @php
                            $fee = \App\Support\BangladeshData::calculateShipping($zoneKey, $summary['subtotal']);
                        @endphp
                        <label class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200 p-4 cursor-pointer hover:border-emerald-500 has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50/60 transition">
                            <span class="flex items-center gap-3">
                                <input type="radio" name="delivery_zone" value="{{ $zoneKey }}"
                                    data-fee="{{ $fee }}"
                                    @checked(old('delivery_zone', 'inside_dhaka') === $zoneKey)
                                    class="accent-emerald-700 h-4 w-4">
                                <span>
                                    <span class="block text-sm font-bold text-slate-900">{{ $zone['label'] }}</span>
                                    <span class="block text-xs text-slate-500">ETA: {{ $zone['eta'] }} &bull; Free over @bdt($zone['free_over'])</span>
                                </span>
                            </span>
                            <span class="shrink-0 text-sm font-extrabold text-emerald-800">{{ $fee > 0 ? \App\Support\BangladeshData::formatBdt($fee) : 'FREE' }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            {{-- Payment Method --}}
            <fieldset class="reveal-card rounded-3xl border border-slate-200 bg-white p-5 sm:p-8 shadow-sm space-y-4">
                <legend class="text-lg font-extrabold text-slate-900 px-1">3. Payment Method</legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($paymentMethods as $methodKey => $method)
                        <label class="rounded-2xl border border-slate-200 p-4 cursor-pointer hover:border-emerald-500 has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50/60 transition">
                            <div class="flex items-center gap-2.5">
                                <input type="radio" name="payment_method" value="{{ $methodKey }}"
                                    data-requires-trx="{{ $method['requires_trx'] ? '1' : '0' }}"
                                    @checked(old('payment_method', 'cod') === $methodKey)
                                    class="accent-emerald-700 h-4 w-4">
                                <span class="text-sm font-bold text-slate-900">{{ $method['label'] }}</span>
                            </div>
                            <p class="mt-1.5 pl-6 text-xs text-slate-500">{{ $method['subtitle'] }}</p>
                        </label>
                    @endforeach
                </div>

                <div id="trx-box" class="hidden rounded-2xl border border-amber-200 bg-amber-50 p-4 space-y-3">
                    <p class="text-xs font-bold text-amber-900">
                        📱 Send payment to our Merchant Wallet (bKash: {{ $storeSettings['bkash_merchant'] ?? '01711-000888' }}, Nagad: {{ $storeSettings['nagad_merchant'] ?? '01811-000999' }}, Rocket: {{ $storeSettings['rocket_merchant'] ?? '01611-000777' }}, Upay: {{ $storeSettings['upay_merchant'] ?? '01911-000666' }}) and enter your TrxID below:
                    </p>
                    <div>
                        <label for="payment_trx_id" class="block text-xs font-bold text-slate-700 mb-1">bKash / Nagad / Rocket / Upay TrxID *</label>
                        <input id="payment_trx_id" type="text" name="payment_trx_id" value="{{ old('payment_trx_id') }}"
                            placeholder="e.g. BK9X42MPL7"
                            class="w-full rounded-xl border border-amber-300 bg-white px-3.5 py-2.5 text-sm uppercase">
                    </div>
                    <div>
                        <label for="payment_screenshot" class="block text-xs font-bold text-slate-700 mb-1">Payment Screenshot (Optional — speeds up verification)</label>
                        <input id="payment_screenshot" type="file" name="payment_screenshot" accept="image/*"
                            class="w-full rounded-xl border border-amber-300 bg-white px-3 py-2 text-xs">
                    </div>
                </div>

                <div id="cod-advance-box" class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 space-y-3">
                    <label class="flex items-center gap-2 text-xs font-extrabold text-emerald-900 cursor-pointer">
                        <input id="cod_advance_enabled" type="checkbox" name="cod_advance_enabled" value="1" @checked(old('cod_advance_enabled')) class="h-4 w-4 accent-emerald-700">
                        Optional: Pay a partial Advance now (bKash/Nagad) &amp; pay the rest Due on Delivery
                    </label>
                    <div id="cod-advance-fields" class="{{ old('cod_advance_enabled') ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="advance_amount" class="block text-[11px] font-bold text-slate-700 mb-1">Advance Amount (BDT)</label>
                            <input id="advance_amount" type="number" min="50" step="1" name="advance_amount" value="{{ old('advance_amount', 200) }}" class="w-full rounded-xl border border-emerald-300 bg-white px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label for="advance_trx_id" class="block text-[11px] font-bold text-slate-700 mb-1">Advance TrxID</label>
                            <input id="advance_trx_id" type="text" name="advance_trx_id" value="{{ old('advance_trx_id') }}" placeholder="e.g. BK8219XP" class="w-full rounded-xl border border-emerald-300 bg-white px-3 py-2 text-xs uppercase">
                        </div>
                    </div>
                </div>
            </fieldset>
        </div>

        {{-- Order Review --}}
        <div class="lg:col-span-5">
            <div class="sticky top-24 rounded-3xl border border-slate-200 bg-white p-5 sm:p-7 shadow-sm space-y-5">
                <h2 class="text-lg font-extrabold text-slate-900">Order Review</h2>
                <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto pr-1">
                    @foreach($summary['items'] as $row)
                        <div class="py-3 flex items-center gap-3">
                            <img src="{{ $row['product']->imageUrl() }}" alt="" class="h-14 w-14 rounded-xl object-cover border border-slate-200">
                            <div class="flex-1 min-w-0">
                                <p class="truncate text-sm font-bold text-slate-900">{{ $row['product']->name }}</p>
                                @if(!empty($row['variant']))
                                    <p class="text-[11px] font-bold text-emerald-700">{{ $row['variant'] }}</p>
                                @endif
                                @if(!empty($row['custom_note']))
                                    <p class="text-[11px] text-slate-500">Note: {{ $row['custom_note'] }}</p>
                                @endif
                                <p class="text-xs text-slate-500">@bdt($row['unit_price']) × {{ $row['quantity'] }}</p>
                            </div>
                            <span class="text-sm font-bold text-slate-900">@bdt($row['line_total'])</span>
                        </div>
                    @endforeach
                </div>

                <dl class="border-t border-slate-200 pt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Subtotal</dt>
                        <dd class="font-bold text-slate-900">@bdt($summary['subtotal'])</dd>
                    </div>
                    @if($summary['discount'] > 0)
                        <div class="flex justify-between text-emerald-700">
                            <dt>Promo ({{ $summary['coupon_code'] }})</dt>
                            <dd class="font-bold">-@bdt($summary['discount'])</dd>
                        </div>
                    @endif
                    @if(($summary['vat_amount'] ?? 0) > 0)
                        <div class="flex justify-between">
                            <dt class="text-slate-500">VAT ({{ $summary['vat_rate'] }}%)</dt>
                            <dd class="font-bold text-slate-900">@bdt($summary['vat_amount'])</dd>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Delivery Fee</dt>
                        <dd id="summary-shipping" class="font-bold text-slate-900">@bdt($summary['shipping'])</dd>
                    </div>
                    <div class="border-t border-slate-200 pt-3 flex justify-between text-base">
                        <dt class="font-extrabold text-slate-900">Payable Total</dt>
                        <dd id="summary-total" class="text-xl font-black text-emerald-800">@bdt($summary['total'])</dd>
                    </div>
                </dl>

                <p id="location-confirm-hint" class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-center text-xs font-bold text-amber-800">
                    ⚠️ Select District &amp; Thana / Area to confirm your order.
                </p>

                <button type="submit" id="place-order-btn"
                    class="w-full rounded-2xl bg-emerald-800 py-4 text-sm font-extrabold text-white shadow-xl shadow-emerald-900/20 hover:bg-emerald-700 transition active:scale-95 cursor-pointer">
                    {{ __('store.confirm_order') }} (<span id="btn-total">@bdt($summary['total'])</span>)
                </button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const districtThanas = @json($districtThanas);
    const initialArea = @json(old('area', $user->area ?? ''));
    const subtotalAfterDiscount = {{ max(0, $summary['subtotal'] - $summary['discount'] + ($summary['vat_amount'] ?? 0)) }};
    const subDhakaDistricts = new Set(['Gazipur', 'Narayanganj', 'Manikganj', 'Munshiganj']);

    const distSelect = document.getElementById('district-select');
    const areaSelect = document.getElementById('area');
    const distError = document.getElementById('district-error');
    const areaError = document.getElementById('area-error');
    const locationHint = document.getElementById('location-confirm-hint');
    const placeOrderBtn = document.getElementById('place-order-btn');
    const shippingEl = document.getElementById('summary-shipping');
    const totalEl = document.getElementById('summary-total');
    const btnTotalEl = document.getElementById('btn-total');
    const trxBox = document.getElementById('trx-box');

    function syncLocationReadiness() {
        const hasDist = Boolean(distSelect?.value);
        const hasArea = Boolean(areaSelect?.value);
        const ready = hasDist && hasArea;

        if (hasDist) {
            distSelect.classList.remove('border-rose-500', 'ring-2', 'ring-rose-200');
            distError?.classList.add('hidden');
        }
        if (hasArea) {
            areaSelect.classList.remove('border-rose-500', 'ring-2', 'ring-rose-200');
            areaError?.classList.add('hidden');
        }
        if (locationHint) {
            locationHint.classList.toggle('hidden', ready);
        }
        if (placeOrderBtn) {
            placeOrderBtn.classList.toggle('opacity-70', !ready);
        }
    }

    function populateThanas(selectedValue = '') {
        if (!areaSelect || !distSelect) return;
        const dist = distSelect.value;
        const list = dist ? (districtThanas[dist] || []) : [];
        areaSelect.innerHTML = '';

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = dist ? `Select ${dist} Thana / Area *` : 'Select District first...';
        areaSelect.appendChild(placeholder);

        list.forEach((thana) => {
            const opt = document.createElement('option');
            opt.value = thana;
            opt.textContent = thana;
            if (thana === selectedValue) opt.selected = true;
            areaSelect.appendChild(opt);
        });

        areaSelect.disabled = !dist;
        syncLocationReadiness();
    }

    function syncTotals() {
        const checkedZone = document.querySelector('input[name="delivery_zone"]:checked');
        const fee = checkedZone ? Number(checkedZone.dataset.fee || 0) : 0;
        const grand = Math.round(subtotalAfterDiscount + fee);
        shippingEl.textContent = fee === 0 ? 'FREE' : `৳ ${fee.toLocaleString()}`;
        totalEl.textContent = `৳ ${grand.toLocaleString()}`;
        btnTotalEl.textContent = `৳ ${grand.toLocaleString()}`;
    }

    function syncZoneFromDistrict() {
        const d = distSelect.value;
        let zoneTarget = 'outside_dhaka';
        if (d === 'Dhaka') {
            zoneTarget = 'inside_dhaka';
        } else if (subDhakaDistricts.has(d)) {
            zoneTarget = 'sub_dhaka';
        }
        const radio = document.querySelector(`input[name="delivery_zone"][value="${zoneTarget}"]`);
        if (radio) {
            radio.checked = true;
            syncTotals();
        }
    }

    function syncTrx() {
        const checkedPay = document.querySelector('input[name="payment_method"]:checked');
        const needsTrx = checkedPay && checkedPay.dataset.requiresTrx === '1';
        const isCod = checkedPay && checkedPay.value === 'cod';
        trxBox.classList.toggle('hidden', !needsTrx);
        const codAdvBox = document.getElementById('cod-advance-box');
        if (codAdvBox) codAdvBox.classList.toggle('hidden', !isCod);
    }

    const codAdvCheck = document.getElementById('cod_advance_enabled');
    const codAdvFields = document.getElementById('cod-advance-fields');
    codAdvCheck?.addEventListener('change', () => {
        codAdvFields?.classList.toggle('hidden', !codAdvCheck.checked);
    });

    distSelect.addEventListener('change', () => {
        populateThanas();
        syncZoneFromDistrict();
        scheduleLeadCapture();
    });
    document.querySelectorAll('input[name="delivery_zone"]').forEach((r) => r.addEventListener('change', () => {
        syncTotals();
        scheduleLeadCapture();
    }));
    document.querySelectorAll('input[name="payment_method"]').forEach((r) => r.addEventListener('change', () => {
        syncTrx();
        scheduleLeadCapture();
    }));

    // Auto-save checkout lead as soon as an 11-digit BD mobile number (013-019) is typed
    const form = document.getElementById('checkout-form');
    const captureUrl = form?.dataset.captureUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const phoneInput = document.getElementById('customer_phone');
    const nameInput = document.getElementById('customer_name');
    const emailInput = document.getElementById('customer_email');
    const areaInput = document.getElementById('area');
    const addressInput = document.getElementById('shipping_address');

    let captureTimer = null;
    let captureAbort = null;
    let isSubmitting = false;

    function normalizeBdPhone(raw) {
        let digits = String(raw || '').replace(/\D+/g, '');
        if (digits.startsWith('8801') && digits.length === 13) {
            digits = digits.slice(2);
        }
        return /^01[3-9]\d{8}$/.test(digits) ? digits : null;
    }

    async function sendLeadCapture() {
        if (isSubmitting || !captureUrl || !phoneInput) return;
        const phone = normalizeBdPhone(phoneInput.value);
        if (!phone) return;

        if (captureAbort) captureAbort.abort();
        captureAbort = new AbortController();

        const checkedZone = document.querySelector('input[name="delivery_zone"]:checked')?.value || 'inside_dhaka';
        const checkedPayment = document.querySelector('input[name="payment_method"]:checked')?.value || 'cod';

        try {
            await fetch(captureUrl, {
                method: 'POST',
                signal: captureAbort.signal,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    customer_phone: phone,
                    customer_name: nameInput?.value || '',
                    customer_email: emailInput?.value || '',
                    district: distSelect?.value || '',
                    area: areaInput?.value || '',
                    shipping_address: addressInput?.value || '',
                    delivery_zone: checkedZone,
                    payment_method: checkedPayment,
                }),
            });
        } catch {
            // Silent ignore on abort or network hiccup
        }
    }

    function scheduleLeadCapture(immediate = false) {
        if (isSubmitting || !phoneInput || !normalizeBdPhone(phoneInput.value)) return;
        clearTimeout(captureTimer);
        if (immediate) {
            sendLeadCapture();
        } else {
            captureTimer = setTimeout(sendLeadCapture, 350);
        }
    }

    if (phoneInput) {
        phoneInput.addEventListener('input', () => {
            if (normalizeBdPhone(phoneInput.value)) {
                scheduleLeadCapture(true);
            }
        });
        phoneInput.addEventListener('blur', () => scheduleLeadCapture(true));
    }

    [nameInput, emailInput, addressInput].forEach((el) => {
        el?.addEventListener('input', () => scheduleLeadCapture(false));
        el?.addEventListener('blur', () => scheduleLeadCapture(true));
    });
    areaInput?.addEventListener('change', () => {
        syncLocationReadiness();
        scheduleLeadCapture(true);
    });

    form?.addEventListener('submit', (e) => {
        if (!distSelect?.value) {
            e.preventDefault();
            distSelect?.classList.add('border-rose-500', 'ring-2', 'ring-rose-200');
            distError?.classList.remove('hidden');
            distSelect?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            distSelect?.focus();
            distSelect?.reportValidity();
            return;
        }
        if (!areaSelect?.value) {
            e.preventDefault();
            areaSelect?.classList.add('border-rose-500', 'ring-2', 'ring-rose-200');
            areaError?.classList.remove('hidden');
            areaSelect?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            areaSelect?.focus();
            areaSelect?.reportValidity();
            return;
        }

        isSubmitting = true;
        clearTimeout(captureTimer);
        if (captureAbort) captureAbort.abort();
    });

    populateThanas(initialArea);
    if (distSelect.value) {
        syncZoneFromDistrict();
    }
    syncLocationReadiness();
    syncTrx();
    scheduleLeadCapture(true);
});
</script>
@endsection
