@extends('layouts.store')

@section('title', $product->name . ' — DeshiBazar')

@section('content')
@php
    $galleryUrls = $product->galleryUrls();
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    {{-- Breadcrumb --}}
    <nav class="text-xs font-semibold text-slate-500 mb-6 flex items-center gap-2" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-emerald-700">Home</a>
        <span>/</span>
        <a href="{{ route('shop', ['category' => $product->category->slug]) }}" class="hover:text-emerald-700">{{ $product->category->name }}</a>
        <span>/</span>
        <span class="text-slate-900 truncate">{{ $product->name }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
        {{-- Interactive Multi-Image Gallery --}}
        <div class="lg:col-span-6 space-y-4" id="product-gallery" data-images='@json($galleryUrls)'>
            <div class="group relative aspect-square overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <img id="main-product-img"
                     src="{{ $galleryUrls[0] }}"
                     alt="{{ $product->name }} — Photo 1 of {{ count($galleryUrls) }}"
                     class="h-full w-full object-contain bg-slate-50 transition duration-300 group-hover:scale-[1.03] cursor-zoom-in">

                {{-- Image Counter --}}
                <span id="gallery-counter" class="absolute top-4 left-4 rounded-full bg-slate-900/75 backdrop-blur px-3 py-1 text-xs font-bold text-white">
                    1 / {{ count($galleryUrls) }}
                </span>

                {{-- Zoom / Lightbox Trigger --}}
                <button type="button" id="gallery-zoom-btn" aria-label="Open fullscreen image viewer"
                    class="absolute top-4 right-4 rounded-full bg-white/90 backdrop-blur border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-800 shadow-sm hover:bg-emerald-800 hover:text-white transition cursor-pointer">
                    🔍 Zoom
                </button>

                @if(count($galleryUrls) > 1)
                    <button type="button" id="gallery-prev-btn" aria-label="Previous image"
                        class="absolute left-3 top-1/2 -translate-y-1/2 flex h-10 w-10 items-center justify-center rounded-full bg-white/90 backdrop-blur border border-slate-200 text-lg font-bold text-slate-800 shadow-md hover:bg-emerald-800 hover:text-white transition cursor-pointer">
                        ‹
                    </button>
                    <button type="button" id="gallery-next-btn" aria-label="Next image"
                        class="absolute right-3 top-1/2 -translate-y-1/2 flex h-10 w-10 items-center justify-center rounded-full bg-white/90 backdrop-blur border border-slate-200 text-lg font-bold text-slate-800 shadow-md hover:bg-emerald-800 hover:text-white transition cursor-pointer">
                        ›
                    </button>
                @endif
            </div>

            {{-- Thumbnail Strip --}}
            @if(count($galleryUrls) > 1)
                <div class="flex gap-3 overflow-x-auto pb-1" role="tablist" aria-label="Product image thumbnails">
                    @foreach($galleryUrls as $idx => $imgUrl)
                        <button type="button"
                            data-gallery-thumb="{{ $idx }}"
                            aria-label="View image {{ $idx + 1 }}"
                            aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                            class="js-gallery-thumb relative h-20 w-20 shrink-0 overflow-hidden rounded-2xl border-2 bg-white transition cursor-pointer {{ $idx === 0 ? 'border-emerald-700 ring-2 ring-emerald-200' : 'border-slate-200 hover:border-emerald-400 opacity-80 hover:opacity-100' }}">
                            <img src="{{ $imgUrl }}" alt="{{ $product->name }} thumbnail {{ $idx + 1 }}" class="h-full w-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Product Info --}}
        <div class="lg:col-span-6 space-y-6">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-bold text-emerald-800">
                    {{ $product->category->name }}
                </span>
                @if($product->badge)
                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">{{ $product->badge }}</span>
                @endif
                <span class="text-xs font-mono text-slate-400">SKU: {{ $product->sku }}</span>
            </div>

            <h1 class="text-3xl sm:text-4xl font-black text-slate-900 leading-tight">{{ $product->name }}</h1>
            <p class="text-base text-slate-600 leading-relaxed">{{ $product->short_description }}</p>

            @php
                $uiKind = $product->categoryUiKind();
                $variantPrices = is_array($product->variant_prices) ? $product->variant_prices : [];
                $initialPrice = $product->resolveUnitPrice();
            @endphp

            <div class="flex flex-wrap items-baseline gap-4 rounded-2xl bg-white border border-slate-200 p-5 shadow-sm">
                <span id="detail-price" class="text-3xl font-black text-emerald-800">@bdt($initialPrice)</span>
                @if($product->compare_price && $product->compare_price > $initialPrice)
                    <span class="text-lg text-slate-400 line-through">@bdt($product->compare_price)</span>
                    <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-extrabold text-rose-700">
                        Save {{ $product->discountPercent() }}%
                    </span>
                @endif
                <span class="ml-auto text-xs font-bold {{ $product->stock > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                    {{ $product->stock > 0 ? "In Stock ({$product->stock})" : 'Out of Stock' }}
                </span>
            </div>

            {{-- Category-Smart Product Highlights --}}
            <div class="flex flex-wrap gap-2 text-[11px] font-bold">
                @if($uiKind === 'fashion')
                    <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-emerald-800">👕 Breathable Artisanal Fabric</span>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-slate-700">🔄 7-Day Easy Size Exchange</span>
                @elseif($uiKind === 'footwear')
                    <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-emerald-800">👞 Genuine Export-Grade Leather</span>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-slate-700">🔄 Easy EU Size Exchange</span>
                @elseif($uiKind === 'electronics')
                    <span class="rounded-full bg-sky-50 border border-sky-200 px-3 py-1 text-sky-900">🛡️ {{ $product->specs['Warranty'] ?? '12 Months Warranty' }}</span>
                    <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-emerald-800">📱 Android / iOS / USB-C Ready</span>
                @elseif($uiKind === 'food')
                    <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-emerald-800">🌿 100% Pure &amp; Lab-Tested</span>
                    <span class="rounded-full bg-amber-50 border border-amber-200 px-3 py-1 text-amber-900">📦 Airtight Food-Grade Seal</span>
                @elseif($uiKind === 'beauty')
                    <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-emerald-800">✨ Dermatologist-Friendly Clean Formula</span>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-slate-700">🔒 Sealed Original Batch</span>
                @else
                    <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-emerald-800">🏡 Authentic Bangladesh Craft</span>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-slate-700">🛡️ Protected Packaging</span>
                @endif
            </div>

            {{-- Add to Cart & Buy Now --}}
            <form action="{{ route('cart.add') }}" method="POST" class="js-add-to-cart space-y-4">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" id="detail-variant" name="variant" value="{{ $product->defaultVariantLabel() }}">

                @if(!empty($product->variants))
                    <div class="space-y-3.5 rounded-2xl border border-slate-200 bg-white p-4">
                        @foreach($product->variants as $groupName => $options)
                            @if(is_array($options) && count($options) > 0)
                                @php
                                    $isSizeGroup = str_contains(strtolower($groupName), 'size') && in_array($uiKind, ['fashion', 'footwear'], true);
                                @endphp
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <p class="text-xs font-extrabold uppercase tracking-wider text-slate-600">
                                            {{ $groupName }}:
                                            <span class="text-emerald-800 js-variant-selected-label" data-variant-label="{{ $groupName }}">{{ $options[0] }}</span>
                                        </p>
                                        @if($isSizeGroup)
                                            <button type="button" id="open-size-guide"
                                                class="text-[11px] font-bold text-emerald-700 hover:underline cursor-pointer">
                                                📏 Size Guide
                                            </button>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($options as $optIndex => $optValue)
                                            @php
                                                $optRule = $variantPrices[$optValue] ?? null;
                                                $priceTag = null;
                                                if ($optRule !== null && $optRule !== '') {
                                                    $ruleStr = trim((string) $optRule);
                                                    $priceTag = (str_starts_with($ruleStr, '+') || str_starts_with($ruleStr, '-'))
                                                        ? $ruleStr[0].'৳'.number_format(abs((float) $ruleStr), 0)
                                                        : '৳'.number_format((float) $ruleStr, 0);
                                                }
                                            @endphp
                                            <button type="button"
                                                data-variant-group="{{ $groupName }}"
                                                data-variant-value="{{ $optValue }}"
                                                aria-pressed="{{ $optIndex === 0 ? 'true' : 'false' }}"
                                                class="js-variant-btn rounded-xl border px-3.5 py-2 text-xs font-bold transition cursor-pointer {{ $optIndex === 0 ? 'border-emerald-700 bg-emerald-50 text-emerald-900 ring-2 ring-emerald-200' : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-emerald-400' }}">
                                                <span>{{ $optValue }}</span>
                                                @if($priceTag)
                                                    <span class="ml-1 text-[10px] font-extrabold text-emerald-700">({{ $priceTag }})</span>
                                                @endif
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif

                @if($product->custom_note_label)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4">
                        <label for="detail-custom-note" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            {{ $product->custom_note_label }}
                        </label>
                        <input id="detail-custom-note" type="text" name="custom_note" maxlength="250"
                            placeholder="Write preference if needed..."
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-emerald-700 focus:outline-none">
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-4">
                    <span class="text-sm font-bold text-slate-700">Quantity</span>
                    <div class="inline-flex items-center rounded-xl border border-slate-300 bg-slate-50 p-1" data-max-stock="{{ max(1, $product->stock) }}">
                        <button type="button" id="detail-qty-minus" aria-label="Decrease quantity" disabled
                            class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-lg font-extrabold text-slate-700 shadow-xs hover:bg-emerald-800 hover:text-white disabled:opacity-40 disabled:hover:bg-white disabled:hover:text-slate-700 transition cursor-pointer">
                            −
                        </button>
                        <label for="detail-qty" class="sr-only">Quantity</label>
                        <input id="detail-qty" type="number" name="quantity" value="1" min="1" max="{{ max(1, $product->stock) }}"
                            class="w-14 bg-transparent text-center text-base font-extrabold text-slate-900 focus:outline-none">
                        <button type="button" id="detail-qty-plus" aria-label="Increase quantity" @disabled($product->stock <= 1)
                            class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-lg font-extrabold text-slate-700 shadow-xs hover:bg-emerald-800 hover:text-white disabled:opacity-40 disabled:hover:bg-white disabled:hover:text-slate-700 transition cursor-pointer">
                            +
                        </button>
                    </div>
                    <span class="text-xs font-medium text-slate-400">Max {{ $product->stock }} available</span>
                    <span id="detail-total-preview" class="ml-auto rounded-xl bg-emerald-50 px-3 py-1.5 text-xs font-extrabold text-emerald-800">
                        Subtotal: @bdt($initialPrice)
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <button type="submit" @disabled($product->stock < 1)
                        class="rounded-2xl bg-emerald-800 px-6 py-4 text-sm font-extrabold text-white shadow-lg shadow-emerald-900/20 hover:bg-emerald-700 transition active:scale-95 disabled:opacity-40 cursor-pointer">
                        🛒 {{ __('store.add_to_cart') }}
                    </button>
                    <button type="submit" name="buy_now" value="1" @disabled($product->stock < 1)
                        class="rounded-2xl bg-amber-400 px-6 py-4 text-sm font-extrabold text-emerald-950 shadow-lg shadow-amber-400/20 hover:bg-amber-300 transition active:scale-95 disabled:opacity-40 cursor-pointer">
                        ⚡ {{ __('store.buy_now') }}
                    </button>
                </div>
            </form>

            @if($product->stock < 1)
                <form action="{{ route('product.stock-alert.store', $product) }}" method="POST"
                    class="rounded-2xl border border-amber-200 bg-amber-50 p-4 space-y-3">
                    @csrf
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-wider text-amber-800">🔔 Out of Stock Alert</p>
                        <p class="text-xs text-amber-900/80 mt-0.5">Leave your mobile number or email and we'll notify you as soon as it restocks.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <input type="tel" name="phone" value="{{ old('phone', auth()->user()->phone ?? '') }}" placeholder="017XXXXXXXX (BD Mobile)"
                            class="rounded-xl border border-amber-300 bg-white px-3 py-2 text-xs">
                        <input type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" placeholder="Email (Optional)"
                            class="rounded-xl border border-amber-300 bg-white px-3 py-2 text-xs">
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-amber-500 py-2 text-xs font-extrabold text-emerald-950 hover:bg-amber-400 transition cursor-pointer">
                        Notify Me When Back in Stock
                    </button>
                </form>
            @endif

            {{-- BD Delivery Info Box --}}
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 text-xs sm:text-sm text-emerald-950 space-y-1.5">
                <p class="font-bold">🚚 Bangladesh Delivery Estimator</p>
                <p>&bull; Inside Dhaka Metro: <strong>৳60</strong> (24–48 hrs) &bull; Free over ৳3,000</p>
                <p>&bull; Dhaka Sub-urban: <strong>৳90</strong> &bull; Outside Dhaka (64 Districts): <strong>৳120</strong></p>
            </div>

            {{-- Specifications --}}
            @if(!empty($product->specs))
                <div class="rounded-3xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-900 mb-3">Specifications</h2>
                    <dl class="divide-y divide-slate-100 text-sm">
                        @foreach($product->specs as $key => $val)
                            <div class="py-2.5 flex justify-between gap-4">
                                <dt class="font-medium text-slate-500">{{ $key }}</dt>
                                <dd class="font-bold text-slate-900 text-right">{{ $val }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif
        </div>
    </div>

    {{-- Description & Reviews --}}
    <div class="mt-14 grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div class="lg:col-span-7 rounded-3xl border border-slate-200 bg-white p-6 sm:p-8">
            <h2 class="text-xl font-black text-slate-900 mb-4">Product Details</h2>
            <div class="prose prose-slate max-w-none text-sm leading-relaxed whitespace-pre-line text-slate-600">
                {{ $product->description }}
            </div>
        </div>

        <div class="lg:col-span-5 rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 space-y-6">
            <h2 class="text-xl font-black text-slate-900">Customer Reviews ({{ $product->reviews->count() }})</h2>

            <div class="space-y-4 max-h-72 overflow-y-auto pr-1">
                @forelse($product->reviews as $review)
                    <div class="rounded-2xl bg-slate-50 p-4 border border-slate-100">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold text-slate-900">{{ $review->author_name }}</span>
                            <span class="text-xs font-bold text-amber-500">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-600 leading-relaxed">{{ $review->comment }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Be the first customer to review this item!</p>
                @endforelse
            </div>

            <form action="{{ route('product.reviews.store', $product) }}" method="POST" class="border-t border-slate-200 pt-5 space-y-3">
                @csrf
                <input type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" class="hidden">
                <h3 class="text-sm font-bold text-slate-900">Write a Review</h3>
                <div>
                    <label for="rev-name" class="block text-xs font-semibold text-slate-600 mb-1">Your Name</label>
                    <input id="rev-name" type="text" name="author_name" value="{{ old('author_name', auth()->user()->name ?? '') }}" required
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="rev-rating" class="block text-xs font-semibold text-slate-600 mb-1">Rating</label>
                    <select id="rev-rating" name="rating" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="5">★★★★★ (5 - Excellent)</option>
                        <option value="4">★★★★☆ (4 - Good)</option>
                        <option value="3">★★★☆☆ (3 - Average)</option>
                        <option value="2">★★☆☆☆ (2 - Fair)</option>
                        <option value="1">★☆☆☆☆ (1 - Poor)</option>
                    </select>
                </div>
                <div>
                    <label for="rev-comment" class="block text-xs font-semibold text-slate-600 mb-1">Comment</label>
                    <textarea id="rev-comment" name="comment" rows="3" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <button type="submit" class="w-full rounded-xl bg-emerald-800 py-2.5 text-sm font-bold text-white hover:bg-emerald-700 transition cursor-pointer">
                    Submit Review
                </button>
            </form>

            @if($product->stock < 1)
                <form action="{{ route('product.stock-alert.store', $product) }}" method="POST"
                    class="rounded-2xl border border-amber-200 bg-amber-50 p-4 space-y-3">
                    @csrf
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-wider text-amber-800">🔔 Out of Stock Alert</p>
                        <p class="text-xs text-amber-900/80 mt-0.5">Leave your mobile number or email and we'll notify you as soon as it restocks.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <input type="tel" name="phone" value="{{ old('phone', auth()->user()->phone ?? '') }}" placeholder="017XXXXXXXX (BD Mobile)"
                            class="rounded-xl border border-amber-300 bg-white px-3 py-2 text-xs">
                        <input type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" placeholder="Email (Optional)"
                            class="rounded-xl border border-amber-300 bg-white px-3 py-2 text-xs">
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-amber-500 py-2 text-xs font-extrabold text-emerald-950 hover:bg-amber-400 transition cursor-pointer">
                        Notify Me When Back in Stock
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if($relatedProducts->isNotEmpty())
        <section class="mt-16">
            <h2 class="text-2xl font-black text-slate-900 mb-6">You May Also Like</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($relatedProducts as $rel)
                    @include('partials.product-card', ['product' => $rel])
                @endforeach
            </div>
        </section>
    @endif

    @if(isset($recentlyViewed) && $recentlyViewed->isNotEmpty())
        <section class="mt-14">
            <h2 class="text-2xl font-black text-slate-900 mb-6">Recently Viewed</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($recentlyViewed as $recent)
                    @include('partials.product-card', ['product' => $recent])
                @endforeach
            </div>
        </section>
    @endif
</div>

{{-- Native Top-Layer Lightbox Modal for Fullscreen Product Image Inspection --}}
<dialog id="gallery-lightbox" class="CrudModal w-[min(56rem,calc(100dvw-2rem))] bg-slate-950 text-white" closedby="any" aria-labelledby="lightbox-title">
    <div class="p-4 sm:p-6 space-y-4">
        <div class="flex items-center justify-between gap-4">
            <h1 id="lightbox-title" class="truncate text-sm sm:text-base font-bold text-white">
                {{ $product->name }} (<span id="lightbox-counter">1 / {{ count($galleryUrls) }}</span>)
            </h1>
            <button type="button" onclick="this.closest('dialog').close()" autofocus aria-label="Close image viewer"
                class="rounded-xl bg-white/10 px-3 py-1.5 text-xs font-bold text-white hover:bg-white/20 cursor-pointer">
                ✕ Close
            </button>
        </div>

        <div class="relative flex items-center justify-center rounded-2xl bg-slate-900 p-2">
            <img id="lightbox-img" src="{{ $galleryUrls[0] }}" alt="{{ $product->name }}" class="max-h-[70dvh] w-auto rounded-xl object-contain">
            @if(count($galleryUrls) > 1)
                <button type="button" id="lightbox-prev" aria-label="Previous photo"
                    class="absolute left-3 top-1/2 -translate-y-1/2 flex h-11 w-11 items-center justify-center rounded-full bg-white/15 text-xl font-bold text-white hover:bg-emerald-600 transition cursor-pointer">
                    ‹
                </button>
                <button type="button" id="lightbox-next" aria-label="Next photo"
                    class="absolute right-3 top-1/2 -translate-y-1/2 flex h-11 w-11 items-center justify-center rounded-full bg-white/15 text-xl font-bold text-white hover:bg-emerald-600 transition cursor-pointer">
                    ›
                </button>
            @endif
        </div>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const galleryRoot = document.getElementById('product-gallery');
    if (!galleryRoot) return;

    const images = JSON.parse(galleryRoot.dataset.images || '[]');
    if (images.length === 0) return;

    let currentIndex = 0;
    const mainImg = document.getElementById('main-product-img');
    const counterEl = document.getElementById('gallery-counter');
    const thumbs = Array.from(document.querySelectorAll('.js-gallery-thumb'));
    const lightbox = document.getElementById('gallery-lightbox');
    const lightboxImg = document.getElementById('lightbox-img');
    const lightboxCounter = document.getElementById('lightbox-counter');

    function setActive(index) {
        currentIndex = (index + images.length) % images.length;
        const src = images[currentIndex];
        const label = `${currentIndex + 1} / ${images.length}`;

        mainImg.src = src;
        mainImg.alt = `{{ addslashes($product->name) }} — Photo ${label}`;
        if (counterEl) counterEl.textContent = label;
        if (lightboxImg) lightboxImg.src = src;
        if (lightboxCounter) lightboxCounter.textContent = label;

        thumbs.forEach((btn, idx) => {
            const active = idx === currentIndex;
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
            btn.classList.toggle('border-emerald-700', active);
            btn.classList.toggle('ring-2', active);
            btn.classList.toggle('ring-emerald-200', active);
            btn.classList.toggle('border-slate-200', !active);
            btn.classList.toggle('opacity-80', !active);
        });
    }

    thumbs.forEach((btn) => {
        btn.addEventListener('click', () => setActive(Number(btn.dataset.galleryThumb)));
    });

    document.getElementById('gallery-prev-btn')?.addEventListener('click', () => setActive(currentIndex - 1));
    document.getElementById('gallery-next-btn')?.addEventListener('click', () => setActive(currentIndex + 1));
    document.getElementById('lightbox-prev')?.addEventListener('click', () => setActive(currentIndex - 1));
    document.getElementById('lightbox-next')?.addEventListener('click', () => setActive(currentIndex + 1));

    const openLightbox = () => lightbox?.showModal();
    mainImg.addEventListener('click', openLightbox);
    document.getElementById('gallery-zoom-btn')?.addEventListener('click', openLightbox);

    lightbox?.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            setActive(currentIndex - 1);
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            setActive(currentIndex + 1);
        }
    });

    // Product Detail + / - Quantity Stepper & Live Variant Pricing
    const basePrice = @json((float) $product->price);
    const variantPriceRules = @json($variantPrices);
    const detailPriceEl = document.getElementById('detail-price');
    const detailTotalEl = document.getElementById('detail-total-preview');
    const variantInput = document.getElementById('detail-variant');
    const variantButtons = document.querySelectorAll('.js-variant-btn');
    const qtyInput = document.getElementById('detail-qty');
    const minusBtn = document.getElementById('detail-qty-minus');
    const plusBtn = document.getElementById('detail-qty-plus');

    function formatBdtJs(amount) {
        return '৳ ' + Math.round(Number(amount || 0)).toLocaleString('en-US');
    }

    function computeCurrentUnitPrice() {
        if (!variantPriceRules || typeof variantPriceRules !== 'object') {
            return basePrice;
        }
        const label = variantInput ? variantInput.value.trim() : '';
        if (!label) return basePrice;

        let override = null;
        let delta = 0;

        label.split(',').forEach((segment) => {
            const cleanSeg = segment.trim();
            if (!cleanSeg) return;
            const value = cleanSeg.includes(':') ? cleanSeg.split(':', 2)[1].trim() : cleanSeg;
            const rule = variantPriceRules[cleanSeg] ?? variantPriceRules[value] ?? null;
            if (rule === null || rule === undefined || rule === '') return;

            const ruleStr = String(rule).trim();
            if (ruleStr.startsWith('+') || ruleStr.startsWith('-')) {
                delta += Number(ruleStr) || 0;
            } else {
                const numeric = Number(ruleStr) || 0;
                if (numeric > 0) override = numeric;
            }
        });

        return Math.max(1, (override !== null ? override : basePrice) + delta);
    }

    function syncLivePrices() {
        const unit = computeCurrentUnitPrice();
        const qty = qtyInput ? Math.max(1, Number(qtyInput.value || 1)) : 1;
        if (detailPriceEl) detailPriceEl.textContent = formatBdtJs(unit);
        if (detailTotalEl) detailTotalEl.textContent = 'Subtotal: ' + formatBdtJs(unit * qty);
    }

    if (qtyInput && minusBtn && plusBtn) {
        const maxStock = Number(qtyInput.getAttribute('max') || 1);
        const syncQty = (val) => {
            const clamped = Math.max(1, Math.min(maxStock, Number(val) || 1));
            qtyInput.value = String(clamped);
            minusBtn.disabled = clamped <= 1;
            plusBtn.disabled = clamped >= maxStock;
            syncLivePrices();
        };
        minusBtn.addEventListener('click', () => syncQty(Number(qtyInput.value) - 1));
        plusBtn.addEventListener('click', () => syncQty(Number(qtyInput.value) + 1));
        qtyInput.addEventListener('change', () => syncQty(qtyInput.value));
    }

    if (variantInput && variantButtons.length > 0) {
        const updateCombinedVariant = () => {
            const selectedParts = [];
            const seenGroups = new Set();
            variantButtons.forEach((btn) => {
                const group = btn.dataset.variantGroup;
                if (btn.getAttribute('aria-pressed') === 'true' && group && !seenGroups.has(group)) {
                    seenGroups.add(group);
                    selectedParts.push(`${group}: ${btn.dataset.variantValue}`);
                }
            });
            variantInput.value = selectedParts.join(', ');
            syncLivePrices();
        };

        variantButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const group = btn.dataset.variantGroup;
                const value = btn.dataset.variantValue;
                variantButtons.forEach((peer) => {
                    if (peer.dataset.variantGroup === group) {
                        const isSelected = peer === btn;
                        peer.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
                        peer.classList.toggle('border-emerald-700', isSelected);
                        peer.classList.toggle('bg-emerald-50', isSelected);
                        peer.classList.toggle('text-emerald-900', isSelected);
                        peer.classList.toggle('ring-2', isSelected);
                        peer.classList.toggle('ring-emerald-200', isSelected);
                        peer.classList.toggle('border-slate-200', !isSelected);
                        peer.classList.toggle('bg-slate-50', !isSelected);
                        peer.classList.toggle('text-slate-700', !isSelected);
                    }
                });
                const label = document.querySelector(`[data-variant-label="${CSS.escape(group)}"]`);
                if (label) label.textContent = value;
                updateCombinedVariant();
            });
        });
    }

    const sizeGuideModal = document.getElementById('size-guide-modal');
    document.getElementById('open-size-guide')?.addEventListener('click', () => sizeGuideModal?.showModal());
});
</script>

{{-- Accessible BD Apparel & Footwear Size Guide Modal --}}
<dialog id="size-guide-modal" class="CrudModal w-[min(36rem,calc(100dvw-2rem))]" closedby="any" aria-labelledby="size-guide-title">
    <div class="p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
            <h1 id="size-guide-title" class="text-lg font-extrabold text-slate-900">Bangladesh Size Chart</h1>
            <button type="button" onclick="this.closest('dialog').close()" autofocus aria-label="Close size guide"
                class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 cursor-pointer">✕</button>
        </div>

        @if($uiKind === 'footwear')
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-slate-50 font-bold text-slate-600">
                    <tr><th class="p-2.5 border-b">EU Size</th><th class="p-2.5 border-b">UK / BD</th><th class="p-2.5 border-b">Foot Length</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr><td class="p-2.5 font-bold">EU 40</td><td class="p-2.5">UK 6</td><td class="p-2.5">25.0 cm</td></tr>
                    <tr><td class="p-2.5 font-bold">EU 41</td><td class="p-2.5">UK 7</td><td class="p-2.5">25.8 cm</td></tr>
                    <tr><td class="p-2.5 font-bold">EU 42</td><td class="p-2.5">UK 8</td><td class="p-2.5">26.5 cm</td></tr>
                    <tr><td class="p-2.5 font-bold">EU 43</td><td class="p-2.5">UK 9</td><td class="p-2.5">27.3 cm</td></tr>
                    <tr><td class="p-2.5 font-bold">EU 44</td><td class="p-2.5">UK 10</td><td class="p-2.5">28.0 cm</td></tr>
                </tbody>
            </table>
        @else
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-slate-50 font-bold text-slate-600">
                    <tr><th class="p-2.5 border-b">Size</th><th class="p-2.5 border-b">Chest (Inches)</th><th class="p-2.5 border-b">Length (Inches)</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr><td class="p-2.5 font-bold">M (38)</td><td class="p-2.5">40"</td><td class="p-2.5">40"</td></tr>
                    <tr><td class="p-2.5 font-bold">L (40)</td><td class="p-2.5">42"</td><td class="p-2.5">42"</td></tr>
                    <tr><td class="p-2.5 font-bold">XL (42)</td><td class="p-2.5">44"</td><td class="p-2.5">44"</td></tr>
                    <tr><td class="p-2.5 font-bold">XXL (44)</td><td class="p-2.5">46"</td><td class="p-2.5">45"</td></tr>
                </tbody>
            </table>
        @endif
        <p class="text-[11px] text-slate-500">Need help? Call or exchange within 7 days if the fit isn't right.</p>
    </div>
</dialog>
@endsection
