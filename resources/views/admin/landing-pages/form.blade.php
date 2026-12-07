@extends('layouts.admin')

@section('title', ($landingPage->exists ? 'Edit Landing Page' : 'Create Landing Page') . ' — Admin')
@section('heading', $landingPage->exists ? 'Edit Landing Page: ' . $landingPage->title : 'Create Landing Page')

@section('content')
    @php
        $selectedMode = old('mode', $landingPage->mode ?? 'single');
        $selectedIds = array_map('intval', (array) old('multi_product_ids', $landingPage->product_ids ?? []));
        $singleId = (int) old('single_product_id', $selectedIds[0] ?? 0);
        $featuresText = old('features_text', implode("\n", (array) ($landingPage->features ?? [])));
    @endphp

    <form action="{{ $landingPage->exists ? route('admin.landing-pages.update', $landingPage) : route('admin.landing-pages.store') }}"
          method="POST" enctype="multipart/form-data"
          class="max-w-5xl rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm space-y-7">
        @csrf
        @if($landingPage->exists)
            @method('PUT')
        @endif

        {{-- 1. Landing Page Mode (One Product vs Multiple Products) --}}
        <fieldset class="space-y-3">
            <legend class="text-xs font-extrabold uppercase tracking-wider text-slate-600">1. Choose Landing Page Type *</legend>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <label class="flex items-start gap-3 rounded-2xl border border-slate-200 p-4 cursor-pointer hover:border-emerald-500 has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50/70 transition">
                    <input type="radio" name="mode" value="single" @checked($selectedMode === 'single') class="mt-1 accent-emerald-700 h-4 w-4">
                    <div>
                        <span class="block text-sm font-extrabold text-slate-900">🎯 One Product Landing Page</span>
                        <span class="block text-xs text-slate-500 mt-0.5">Focused single-product offer with gallery, benefits &amp; instant inline COD/bKash checkout.</span>
                    </div>
                </label>
                <label class="flex items-start gap-3 rounded-2xl border border-slate-200 p-4 cursor-pointer hover:border-emerald-500 has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50/70 transition">
                    <input type="radio" name="mode" value="multi" @checked($selectedMode === 'multi') class="mt-1 accent-emerald-700 h-4 w-4">
                    <div>
                        <span class="block text-sm font-extrabold text-slate-900">🛍️ Multiple Product Landing Page</span>
                        <span class="block text-xs text-slate-500 mt-0.5">Showcase a curated bundle or campaign collection where shoppers pick multiple items &amp; order together.</span>
                    </div>
                </label>
            </div>
        </fieldset>

        {{-- 2. Product Picker (Switches dynamically by Mode) --}}
        <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/30 p-5 space-y-4">
            <div id="single-product-picker" class="{{ $selectedMode === 'single' ? '' : 'hidden' }} space-y-2">
                <label for="single_product_id" class="block text-xs font-extrabold uppercase tracking-wider text-emerald-900">Select Featured Product *</label>
                <select id="single_product_id" name="single_product_id" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm font-semibold">
                    <option value="">-- Choose 1 Product --</option>
                    @foreach($products as $prod)
                        <option value="{{ $prod->id }}" @selected($singleId === $prod->id)>
                            {{ $prod->name }} — {{ \App\Support\BangladeshData::formatBdt($prod->price) }} (Stock: {{ $prod->stock }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div id="multi-product-picker" class="{{ $selectedMode === 'multi' ? '' : 'hidden' }} space-y-3">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-extrabold uppercase tracking-wider text-emerald-900">Select Multiple Products *</p>
                    <span id="multi-selected-count" class="rounded-full bg-emerald-800 px-3 py-0.5 text-xs font-bold text-white">0 selected</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 max-h-80 overflow-y-auto pr-1">
                    @foreach($products as $prod)
                        <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3 cursor-pointer hover:border-emerald-500 has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50 transition">
                            <input type="checkbox" name="multi_product_ids[]" value="{{ $prod->id }}"
                                @checked(in_array($prod->id, $selectedIds, true))
                                class="js-multi-prod-cb accent-emerald-700 h-4 w-4 shrink-0">
                            <img src="{{ $prod->imageUrl() }}" alt="" class="h-12 w-12 rounded-xl object-cover border border-slate-200 shrink-0">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold text-slate-900">{{ $prod->name }}</p>
                                <p class="text-xs font-extrabold text-emerald-700">@bdt($prod->price)</p>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 3. Campaign Copy & Slug --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label for="lp-title" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Campaign Title *</label>
                <input id="lp-title" type="text" name="title" value="{{ old('title', $landingPage->title) }}" placeholder="Eid Special Jamdani Deal" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label for="lp-slug" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">URL Slug (Optional — auto-generated)</label>
                <div class="flex items-center rounded-xl border border-slate-300 overflow-hidden bg-slate-50">
                    <span class="px-3 text-xs font-mono text-slate-500">/lp/</span>
                    <input id="lp-slug" type="text" name="slug" value="{{ old('slug', $landingPage->slug) }}" placeholder="eid-jamdani-deal" class="flex-1 bg-white px-3 py-2.5 text-sm font-mono focus:outline-none">
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2">
                <label for="lp-headline" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Hero Headline *</label>
                <input id="lp-headline" type="text" name="headline" value="{{ old('headline', $landingPage->headline) }}" placeholder="Authentic Handloom Dhakai Jamdani — 20% Off Today!" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label for="lp-badge" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Top Badge Text</label>
                <input id="lp-badge" type="text" name="badge_text" value="{{ old('badge_text', $landingPage->badge_text) }}" placeholder="🔥 Flash Offer • COD Ready" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
        </div>

        <div>
            <label for="lp-subheadline" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Subheadline / Offer Description</label>
            <textarea id="lp-subheadline" name="subheadline" rows="2" placeholder="Order today with Cash on Delivery anywhere in Bangladesh..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('subheadline', $landingPage->subheadline) }}</textarea>
        </div>

        {{-- 4. Visual Theme, CTA, Media & Countdown --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label for="lp-theme" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Theme Style *</label>
                <select id="lp-theme" name="theme_color" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    @foreach($themes as $key => $cfg)
                        <option value="{{ $key }}" @selected(old('theme_color', $landingPage->theme_color) === $key)>{{ $cfg['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="lp-cta" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">CTA Button Label</label>
                <input id="lp-cta" type="text" name="cta_text" value="{{ old('cta_text', $landingPage->cta_text) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label for="lp-countdown" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Offer Countdown Ends (Optional)</label>
                <input id="lp-countdown" type="datetime-local" name="countdown_ends_at"
                    value="{{ old('countdown_ends_at', $landingPage->countdown_ends_at?->format('Y-m-d\TH:i')) }}"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="lp-hero-file" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Custom Hero Banner Image (Optional)</label>
                <input id="lp-hero-file" type="file" name="hero_image_file" accept="image/*" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                @if($landingPage->hero_image)
                    <div class="mt-2 flex items-center gap-3 text-xs">
                        <img src="{{ \App\Models\Product::resolveImageUrl($landingPage->hero_image) }}" alt="" class="h-12 w-12 rounded-lg object-cover border">
                        <label class="inline-flex items-center gap-1.5 font-semibold text-rose-700 cursor-pointer">
                            <input type="checkbox" name="remove_hero_image" value="1" class="accent-rose-600"> Remove custom banner
                        </label>
                    </div>
                @endif
            </div>
            <div>
                <label for="lp-video" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">YouTube Demo Video URL (Optional)</label>
                <input id="lp-video" type="url" name="video_url" value="{{ old('video_url', $landingPage->video_url) }}" placeholder="https://www.youtube.com/watch?v=..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
        </div>

        <div>
            <label for="lp-features" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Key Highlights / Benefits (One per line)</label>
            <textarea id="lp-features" name="features_text" rows="4"
                placeholder="100% Authentic Bangladeshi Craftsmanship&#10;Cash on Delivery Across All 64 Districts&#10;7-Day Easy Return & Replacement Guarantee"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ $featuresText }}</textarea>
        </div>

        <div class="flex flex-wrap items-center gap-6 pt-1">
            <label class="inline-flex items-center gap-2 text-sm font-semibold">
                <input type="checkbox" name="show_checkout_form" value="1" @checked(old('show_checkout_form', $landingPage->exists ? $landingPage->show_checkout_form : true)) class="accent-emerald-700 h-4 w-4">
                Include Instant COD / bKash Order Form on Landing Page
            </label>
            <label class="inline-flex items-center gap-2 text-sm font-semibold">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $landingPage->exists ? $landingPage->is_active : true)) class="accent-emerald-700 h-4 w-4">
                Publish Live
            </label>
        </div>

        <div class="flex items-center gap-3 pt-2 border-t border-slate-100">
            <button type="submit" class="rounded-2xl bg-emerald-800 px-7 py-3 text-sm font-extrabold text-white hover:bg-emerald-700 transition cursor-pointer">
                {{ $landingPage->exists ? 'Save Landing Page' : 'Publish Landing Page' }}
            </button>
            <a href="{{ route('admin.landing-pages.index') }}" class="rounded-2xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-600 hover:bg-slate-100">Cancel</a>
        </div>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const singleBox = document.getElementById('single-product-picker');
        const multiBox = document.getElementById('multi-product-picker');
        const countBadge = document.getElementById('multi-selected-count');

        function syncMode() {
            const mode = document.querySelector('input[name="mode"]:checked')?.value || 'single';
            singleBox.classList.toggle('hidden', mode !== 'single');
            multiBox.classList.toggle('hidden', mode !== 'multi');
        }

        function syncMultiCount() {
            const checked = document.querySelectorAll('.js-multi-prod-cb:checked').length;
            if (countBadge) countBadge.textContent = `${checked} selected`;
        }

        document.querySelectorAll('input[name="mode"]').forEach((r) => r.addEventListener('change', syncMode));
        document.querySelectorAll('.js-multi-prod-cb').forEach((cb) => cb.addEventListener('change', syncMultiCount));

        syncMode();
        syncMultiCount();
    });
    </script>
@endsection
