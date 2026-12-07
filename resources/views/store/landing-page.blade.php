@extends('layouts.store')

@section('title', $landingPage->title . ' — DeshiBazar')

@section('content')
@php
    $theme = $landingPage->themeConfig();
    $heroImage = $landingPage->heroImageUrl($primaryProduct);
    $embedUrl = $landingPage->youtubeEmbedUrl();
    $features = (array) ($landingPage->features ?? []);
@endphp

{{-- Hero Banner --}}
<section class="relative overflow-hidden bg-gradient-to-br {{ $theme['hero_bg'] }} text-white">
    <div class="pointer-events-none absolute -top-24 -right-24 h-96 w-96 rounded-full bg-white/10 blur-3xl"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-20 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center relative">
        <div class="lg:col-span-7 space-y-5">
            @if($landingPage->badge_text)
                <span class="hero-enter inline-flex items-center gap-2 rounded-full border px-4 py-1.5 text-xs font-extrabold uppercase tracking-wider {{ $theme['badge'] }}">
                    {{ $landingPage->badge_text }}
                </span>
            @endif

            <h1 class="hero-enter stagger-1 text-3xl sm:text-5xl font-black tracking-tight leading-[1.1]">
                {{ $landingPage->headline }}
            </h1>

            @if($landingPage->subheadline)
                <p class="hero-enter stagger-2 max-w-2xl text-base sm:text-lg text-white/85 leading-relaxed">
                    {{ $landingPage->subheadline }}
                </p>
            @endif

            @if($landingPage->countdown_ends_at && $landingPage->countdown_ends_at->isFuture())
                <div class="hero-enter stagger-2 inline-flex items-center gap-3 rounded-2xl bg-black/30 backdrop-blur border border-white/15 px-5 py-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-amber-300">Offer Ends In</span>
                    <span id="lp-countdown" data-ends-at="{{ $landingPage->countdown_ends_at->toIso8601String() }}" class="font-mono text-lg font-black text-white">--:--:--</span>
                </div>
            @endif

            <div class="hero-enter stagger-3 flex flex-wrap items-center gap-4 pt-2">
                @if($landingPage->show_checkout_form)
                    <a href="#lp-order-section" class="inline-flex items-center gap-2 rounded-2xl px-7 py-4 text-sm font-extrabold shadow-xl transition active:scale-95 {{ $theme['accent_bg'] }}">
                        {{ $landingPage->cta_text }} ↓
                    </a>
                @endif
                @if($landingPage->mode === 'single')
                    <span class="rounded-2xl border border-white/25 bg-white/10 px-5 py-3.5 text-sm font-black">
                        Special Price: @bdt($primaryProduct->price)
                        @if($primaryProduct->compare_price && $primaryProduct->compare_price > $primaryProduct->price)
                            <span class="ml-2 text-xs line-through opacity-70">@bdt($primaryProduct->compare_price)</span>
                        @endif
                    </span>
                @endif
            </div>
        </div>

        <div class="lg:col-span-5">
            <div class="animate-float-slow overflow-hidden rounded-3xl border border-white/20 bg-white/10 p-3 shadow-2xl backdrop-blur">
                <img src="{{ $heroImage }}" alt="{{ $landingPage->title }}" class="aspect-square w-full rounded-2xl object-cover bg-white">
            </div>
        </div>
    </div>
</section>

{{-- Features / Benefits --}}
@if($features !== [])
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-7 relative z-10">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($features as $feat)
                <div class="reveal-card rounded-2xl border border-slate-200 bg-white p-4 shadow-md flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800 font-black">✓</span>
                    <p class="text-sm font-bold text-slate-800">{{ $feat }}</p>
                </div>
            @endforeach
        </div>
    </section>
@endif

{{-- Product Showcase (Single vs Multi) --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-14">
    @if($landingPage->mode === 'single')
        @php $gallery = $primaryProduct->galleryUrls(); @endphp
        <div class="reveal-card rounded-3xl border border-slate-200 bg-white p-6 sm:p-10 shadow-sm grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-6 space-y-3">
                <div class="aspect-square overflow-hidden rounded-3xl border border-slate-200 bg-slate-50">
                    <img id="lp-main-img" src="{{ $gallery[0] }}" alt="{{ $primaryProduct->name }}" class="h-full w-full object-contain">
                </div>
                @if(count($gallery) > 1)
                    <div class="flex gap-3 overflow-x-auto pb-1">
                        @foreach($gallery as $idx => $url)
                            <button type="button" onclick="document.getElementById('lp-main-img').src='{{ $url }}'"
                                class="h-18 w-18 shrink-0 overflow-hidden rounded-2xl border-2 border-slate-200 hover:border-emerald-700 cursor-pointer">
                                <img src="{{ $url }}" alt="" class="h-full w-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="lg:col-span-6 space-y-5">
                <span class="inline-block rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-bold text-emerald-800">
                    {{ $primaryProduct->category->name ?? 'Featured Offer' }}
                </span>
                <h2 class="text-2xl sm:text-3xl font-black text-slate-900">{{ $primaryProduct->name }}</h2>
                <p class="text-sm sm:text-base text-slate-600 leading-relaxed">{{ $primaryProduct->short_description }}</p>

                <div class="flex items-baseline gap-4">
                    <span class="text-3xl font-black text-emerald-800">@bdt($primaryProduct->price)</span>
                    @if($primaryProduct->compare_price && $primaryProduct->compare_price > $primaryProduct->price)
                        <span class="text-lg text-slate-400 line-through">@bdt($primaryProduct->compare_price)</span>
                    @endif
                </div>

                @if(!empty($primaryProduct->specs))
                    <dl class="divide-y divide-slate-100 border-t border-b border-slate-100 text-sm">
                        @foreach($primaryProduct->specs as $k => $v)
                            <div class="py-2 flex justify-between gap-4">
                                <dt class="text-slate-500">{{ $k }}</dt>
                                <dd class="font-bold text-slate-900">{{ $v }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                <div class="flex flex-wrap gap-3">
                    @if($landingPage->show_checkout_form)
                        <a href="#lp-order-section" class="rounded-2xl px-6 py-3.5 text-sm font-extrabold shadow-lg transition {{ $theme['primary_btn'] }}">
                            {{ $landingPage->cta_text }} ↓
                        </a>
                    @endif
                    <form action="{{ route('cart.add') }}" method="POST" class="js-add-to-cart">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $primaryProduct->id }}">
                        <button type="submit" class="rounded-2xl border border-slate-300 bg-white px-5 py-3.5 text-sm font-bold text-slate-800 hover:bg-slate-100 cursor-pointer">
                            🛒 Add to Cart
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @else
        <div class="space-y-6">
            <div class="text-center max-w-2xl mx-auto">
                <p class="text-xs font-extrabold uppercase tracking-widest text-emerald-700">Campaign Products</p>
                <h2 class="mt-1 text-2xl sm:text-3xl font-black text-slate-900">Choose Your Favorite Items</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($products as $prod)
                    @include('partials.product-card', ['product' => $prod])
                @endforeach
            </div>
        </div>
    @endif
</section>

{{-- Optional Video Demo --}}
@if($embedUrl)
    <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 mt-14">
        <div class="reveal-card overflow-hidden rounded-3xl border border-slate-200 bg-black shadow-xl aspect-video">
            <iframe src="{{ $embedUrl }}" title="{{ $landingPage->title }} Video" class="h-full w-full" allowfullscreen loading="lazy"></iframe>
        </div>
    </section>
@endif

{{-- Embedded Bangladesh Instant COD / bKash Order Form --}}
@if($landingPage->show_checkout_form)
    <section id="lp-order-section" class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 mt-16">
        <div class="reveal-card rounded-3xl border-2 border-emerald-200 bg-white p-6 sm:p-10 shadow-xl">
            <div class="text-center max-w-2xl mx-auto mb-8">
                <span class="inline-block rounded-full bg-emerald-100 px-3 py-1 text-xs font-extrabold text-emerald-800">FAST BANGLADESH CHECKOUT</span>
                <h2 class="mt-2 text-2xl sm:text-3xl font-black text-slate-900">Place Your Order Now</h2>
                <p class="mt-1 text-sm text-slate-500">Fill in your mobile number &amp; delivery address—pay via Cash on Delivery, bKash, Nagad, or Card.</p>
            </div>

            @if($errors->any())
                <div role="alert" class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('landing.order', $landingPage->slug) }}" method="POST" id="lp-order-form"
                  data-capture-url="{{ route('checkout.capture-lead') }}"
                  class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                @csrf

                <div class="lg:col-span-7 space-y-5">
                    {{-- Product Selector Inside Order Form --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                        <h3 class="text-sm font-extrabold text-slate-900">
                            {{ $landingPage->mode === 'single' ? 'Selected Product & Quantity' : 'Select Products & Quantities' }}
                        </h3>

                        @foreach($products as $idx => $prod)
                            @php
                                $defaultQty = $landingPage->mode === 'single' ? 1 : ($idx === 0 ? 1 : 0);
                            @endphp
                            <div class="js-lp-item flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3"
                                 data-product-id="{{ $prod->id }}"
                                 data-price="{{ (float) $prod->price }}"
                                 data-stock="{{ $prod->stock }}">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $prod->imageUrl() }}" alt="" class="h-12 w-12 rounded-lg object-cover border border-slate-200 shrink-0">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-slate-900">{{ $prod->name }}</p>
                                        <p class="text-xs font-extrabold text-emerald-700">@bdt($prod->price)</p>
                                    </div>
                                </div>

                                <div class="inline-flex items-center rounded-xl border border-slate-300 bg-slate-50 p-1 shrink-0">
                                    <button type="button" data-lp-step="-1" class="js-lp-step flex h-8 w-8 items-center justify-center rounded-lg bg-white text-sm font-extrabold text-slate-700 hover:bg-emerald-800 hover:text-white cursor-pointer">−</button>
                                    <input type="number" name="items[{{ $prod->id }}]" value="{{ old("items.{$prod->id}", $defaultQty) }}"
                                        min="{{ $landingPage->mode === 'single' ? 1 : 0 }}" max="{{ max(1, $prod->stock) }}"
                                        class="js-lp-qty w-11 bg-transparent text-center text-sm font-extrabold text-slate-900 focus:outline-none">
                                    <button type="button" data-lp-step="1" class="js-lp-step flex h-8 w-8 items-center justify-center rounded-lg bg-white text-sm font-extrabold text-slate-700 hover:bg-emerald-800 hover:text-white cursor-pointer">+</button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="lp_name" class="block text-xs font-bold uppercase text-slate-600 mb-1">Full Name *</label>
                            <input id="lp_name" type="text" name="customer_name" autocomplete="name" required value="{{ old('customer_name', $user->name ?? '') }}"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label for="lp_phone" class="block text-xs font-bold uppercase text-slate-600 mb-1">Mobile Number (11-digit BD) *</label>
                            <input id="lp_phone" type="tel" name="customer_phone" autocomplete="tel" inputmode="tel" required placeholder="017XXXXXXXX"
                                value="{{ old('customer_phone', $user->phone ?? '') }}"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="lp-district" class="block text-xs font-bold uppercase text-slate-600 mb-1">District *</label>
                            @php $lpSelectedDist = old('district', $user->district ?? ''); @endphp
                            <select id="lp-district" name="district" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                                <option value="">Select District...</option>
                                @foreach($districts as $dist)
                                    <option value="{{ $dist }}" @selected($lpSelectedDist === $dist)>{{ $dist }}</option>
                                @endforeach
                            </select>
                            <p id="lp-district-error" class="mt-1 hidden text-xs font-semibold text-rose-600">⚠️ Please select a District.</p>
                        </div>
                        <div>
                            <label for="lp-area" class="block text-xs font-bold uppercase text-slate-600 mb-1">Thana / Area *</label>
                            <select id="lp-area" name="area" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white"></select>
                            <p id="lp-area-error" class="mt-1 hidden text-xs font-semibold text-rose-600">⚠️ Please select a Thana / Area to confirm order.</p>
                        </div>
                    </div>

                    <div>
                        <label for="lp_address" class="block text-xs font-bold uppercase text-slate-600 mb-1">Full Delivery Address *</label>
                        <textarea id="lp_address" name="shipping_address" rows="2" autocomplete="street-address" required placeholder="House, Road, Block/Sector..."
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('shipping_address', $user->address ?? '') }}</textarea>
                    </div>
                </div>

                <div class="lg:col-span-5 space-y-5">
                    <fieldset class="space-y-2.5">
                        <legend class="text-xs font-extrabold uppercase text-slate-600">Delivery Zone</legend>
                        @foreach($deliveryZones as $zoneKey => $zone)
                            <label class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3 cursor-pointer has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50/70">
                                <span class="flex items-center gap-2.5">
                                    <input type="radio" name="delivery_zone" value="{{ $zoneKey }}"
                                        data-fee="{{ $zone['fee'] }}" data-free-over="{{ $zone['free_over'] }}"
                                        @checked(old('delivery_zone', 'inside_dhaka') === $zoneKey) class="accent-emerald-700">
                                    <span class="text-xs font-bold text-slate-800">{{ $zone['label'] }}</span>
                                </span>
                                <span class="text-xs font-extrabold text-emerald-800">৳{{ $zone['fee'] }}</span>
                            </label>
                        @endforeach
                    </fieldset>

                    <fieldset class="space-y-2.5">
                        <legend class="text-xs font-extrabold uppercase text-slate-600">Payment Method</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach($paymentMethods as $methodKey => $method)
                                <label class="rounded-xl border border-slate-200 p-2.5 text-xs font-bold cursor-pointer has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50/70 flex items-center gap-2">
                                    <input type="radio" name="payment_method" value="{{ $methodKey }}"
                                        data-requires-trx="{{ $method['requires_trx'] ? '1' : '0' }}"
                                        @checked(old('payment_method', 'cod') === $methodKey) class="accent-emerald-700">
                                    <span>{{ $method['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div id="lp-trx-box" class="hidden rounded-xl border border-amber-200 bg-amber-50 p-3 space-y-1.5">
                            <p class="text-[11px] font-bold text-amber-900">bKash: 01711-000888 &bull; Nagad: 01811-000999</p>
                            <input type="text" name="payment_trx_id" value="{{ old('payment_trx_id') }}" placeholder="Enter TrxID *"
                                class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-xs uppercase">
                        </div>
                    </fieldset>

                    <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-2 text-sm">
                        <div class="flex justify-between"><span class="text-slate-500">Subtotal</span><span id="lp-subtotal" class="font-bold">৳ 0</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Delivery</span><span id="lp-shipping" class="font-bold">৳ 60</span></div>
                        <div class="border-t border-slate-200 pt-2 flex justify-between text-base">
                            <span class="font-extrabold">Payable Total</span>
                            <span id="lp-total" class="text-xl font-black text-emerald-800">৳ 0</span>
                        </div>
                    </div>

                    <p id="lp-location-confirm-hint" class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-center text-xs font-bold text-amber-800">
                        ⚠️ Select District &amp; Thana / Area to confirm order.
                    </p>

                    <button type="submit" id="lp-submit-btn" class="w-full rounded-2xl py-4 text-sm font-extrabold shadow-xl transition active:scale-95 cursor-pointer {{ $theme['primary_btn'] }}">
                        {{ $landingPage->cta_text }}
                    </button>
                </div>
            </form>
        </div>
    </section>
@endif

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Countdown Timer
    const cdEl = document.getElementById('lp-countdown');
    if (cdEl && cdEl.dataset.endsAt) {
        const end = new Date(cdEl.dataset.endsAt).getTime();
        const tick = () => {
            const diff = Math.max(0, end - Date.now());
            const d = Math.floor(diff / 86400000);
            const h = String(Math.floor((diff % 86400000) / 3600000)).padStart(2, '0');
            const m = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
            const s = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
            cdEl.textContent = d > 0 ? `${d}d : ${h}h : ${m}m : ${s}s` : `${h}h : ${m}m : ${s}s`;
        };
        tick();
        setInterval(tick, 1000);
    }

    const orderForm = document.getElementById('lp-order-form');
    if (!orderForm) return;

    const districtThanas = @json($districtThanas);
    const initialArea = @json(old('area', $user->area ?? ''));
    const subDhaka = new Set(['Gazipur', 'Narayanganj', 'Manikganj', 'Munshiganj']);
    const distSelect = document.getElementById('lp-district');
    const areaSelect = document.getElementById('lp-area');
    const distError = document.getElementById('lp-district-error');
    const areaError = document.getElementById('lp-area-error');
    const locationHint = document.getElementById('lp-location-confirm-hint');
    const submitBtn = document.getElementById('lp-submit-btn');
    const subEl = document.getElementById('lp-subtotal');
    const shipEl = document.getElementById('lp-shipping');
    const totEl = document.getElementById('lp-total');
    const trxBox = document.getElementById('lp-trx-box');
    const phoneInput = document.getElementById('lp_phone');
    const nameInput = document.getElementById('lp_name');
    const addressInput = document.getElementById('lp_address');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const captureUrl = orderForm.dataset.captureUrl;
    const isSingle = {{ $landingPage->mode === 'single' ? 'true' : 'false' }};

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
        locationHint?.classList.toggle('hidden', ready);
        submitBtn?.classList.toggle('opacity-70', !ready);
    }

    function populateThanas(selected = '') {
        const dist = distSelect.value;
        const list = dist ? (districtThanas[dist] || []) : [];
        areaSelect.innerHTML = '';
        const ph = document.createElement('option');
        ph.value = '';
        ph.textContent = dist ? `Select ${dist} Thana / Area *` : 'Select District first...';
        areaSelect.appendChild(ph);
        list.forEach((t) => {
            const opt = document.createElement('option');
            opt.value = t;
            opt.textContent = t;
            if (t === selected) opt.selected = true;
            areaSelect.appendChild(opt);
        });
        areaSelect.disabled = !dist;
        syncLocationReadiness();
    }

    function syncTotals() {
        let subtotal = 0;
        document.querySelectorAll('.js-lp-item').forEach((row) => {
            const qty = Math.max(0, Number(row.querySelector('.js-lp-qty')?.value || 0));
            const price = Number(row.dataset.price || 0);
            subtotal += qty * price;
        });

        const zoneRadio = document.querySelector('input[name="delivery_zone"]:checked');
        const fee = Number(zoneRadio?.dataset.fee || 0);
        const freeOver = Number(zoneRadio?.dataset.freeOver || 0);
        const shipping = (subtotal <= 0 || subtotal >= freeOver) ? 0 : fee;
        const total = Math.round(subtotal + shipping);

        subEl.textContent = `৳ ${Math.round(subtotal).toLocaleString()}`;
        shipEl.textContent = shipping === 0 ? 'FREE' : `৳ ${shipping.toLocaleString()}`;
        totEl.textContent = `৳ ${total.toLocaleString()}`;
    }

    function syncZone() {
        const d = distSelect.value;
        let z = 'outside_dhaka';
        if (d === 'Dhaka') z = 'inside_dhaka';
        else if (subDhaka.has(d)) z = 'sub_dhaka';
        const r = document.querySelector(`input[name="delivery_zone"][value="${z}"]`);
        if (r) r.checked = true;
        syncTotals();
    }

    function syncTrx() {
        const pay = document.querySelector('input[name="payment_method"]:checked');
        trxBox.classList.toggle('hidden', !(pay && pay.dataset.requiresTrx === '1'));
    }

    orderForm.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-lp-step');
        if (!btn) return;
        const row = btn.closest('.js-lp-item');
        const qtyInput = row.querySelector('.js-lp-qty');
        const min = isSingle ? 1 : 0;
        const max = Number(row.dataset.stock || 50);
        const next = Math.max(min, Math.min(max, Number(qtyInput.value || 0) + Number(btn.dataset.lpStep || 0)));
        qtyInput.value = String(next);
        syncTotals();
        scheduleLead();
    });

    document.querySelectorAll('.js-lp-qty').forEach((inp) => inp.addEventListener('change', () => {
        syncTotals();
        scheduleLead();
    }));

    distSelect.addEventListener('change', () => {
        populateThanas();
        syncZone();
        scheduleLead();
    });
    areaSelect.addEventListener('change', () => {
        syncLocationReadiness();
        scheduleLead(true);
    });
    document.querySelectorAll('input[name="delivery_zone"]').forEach((r) => r.addEventListener('change', () => { syncTotals(); scheduleLead(); }));
    document.querySelectorAll('input[name="payment_method"]').forEach((r) => r.addEventListener('change', () => { syncTrx(); scheduleLead(); }));

    let timer = null;
    let isSubmitting = false;
    function normalizePhone(raw) {
        let d = String(raw || '').replace(/\D+/g, '');
        if (d.startsWith('8801') && d.length === 13) d = d.slice(2);
        return /^01[3-9]\d{8}$/.test(d) ? d : null;
    }

    async function sendLead() {
        if (isSubmitting || !captureUrl || !phoneInput) return;
        const phone = normalizePhone(phoneInput.value);
        if (!phone) return;
        const items = {};
        document.querySelectorAll('.js-lp-item').forEach((row) => {
            const q = Number(row.querySelector('.js-lp-qty')?.value || 0);
            if (q > 0) items[row.dataset.productId] = q;
        });
        try {
            await fetch(captureUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({
                    customer_phone: phone,
                    customer_name: nameInput?.value || '',
                    district: distSelect?.value || '',
                    area: areaSelect?.value || '',
                    shipping_address: addressInput?.value || '',
                    delivery_zone: document.querySelector('input[name="delivery_zone"]:checked')?.value || 'inside_dhaka',
                    payment_method: document.querySelector('input[name="payment_method"]:checked')?.value || 'cod',
                    items,
                }),
            });
        } catch {}
    }

    function scheduleLead(immediate = false) {
        if (isSubmitting || !phoneInput || !normalizePhone(phoneInput.value)) return;
        clearTimeout(timer);
        if (immediate) sendLead();
        else timer = setTimeout(sendLead, 350);
    }

    phoneInput?.addEventListener('input', () => { if (normalizePhone(phoneInput.value)) scheduleLead(true); });
    phoneInput?.addEventListener('blur', () => scheduleLead(true));
    [nameInput, addressInput].forEach((el) => el?.addEventListener('input', () => scheduleLead(false)));
    orderForm.addEventListener('submit', (e) => {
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
        clearTimeout(timer);
    });

    populateThanas(initialArea);
    if (distSelect.value) {
        syncZone();
    }
    syncLocationReadiness();
    syncTrx();
});
</script>
@endsection
