@extends('layouts.admin')

@section('title', ($product->exists ? 'Edit Product' : 'Add Product') . ' — Admin')
@section('heading', $product->exists ? 'Edit Product: ' . $product->name : 'Add New Product')

@section('content')
    @php
        $specsString = collect($product->specs ?? [])->map(fn ($v, $k) => "{$k}: {$v}")->implode("\n");
        $variantPriceRules = is_array($product->variant_prices) ? $product->variant_prices : [];
        $variantsString = collect($product->variants ?? [])
            ->map(function ($opts, $group) use ($variantPriceRules) {
                $formattedOpts = collect((array) $opts)->map(function ($opt) use ($variantPriceRules) {
                    $rule = $variantPriceRules[$opt] ?? null;
                    return $rule !== null && $rule !== '' ? "{$opt}={$rule}" : $opt;
                })->implode(', ');
                return "{$group}: {$formattedOpts}";
            })
            ->implode("\n");
        $existingPaths = $product->exists ? $product->rawGalleryPaths() : [];
    @endphp

    <form action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
          method="POST" enctype="multipart/form-data"
          class="max-w-4xl rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm space-y-6">
        @csrf
        @if($product->exists)
            @method('PUT')
        @endif

        @if($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <strong class="block font-bold mb-1">Please fix the following:</strong>
                <ul class="list-disc ml-5 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Basic fields (unchanged) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label for="p-name" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Product Name *</label>
                <input id="p-name" type="text" name="name" value="{{ old('name', $product->name) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label for="p-sku" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">SKU *</label>
                <input id="p-sku" type="text" name="sku" value="{{ old('sku', $product->sku) }}" placeholder="DB-ELC-2099" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase font-mono">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-5 gap-4">
            <div class="sm:col-span-2">
                <label for="p-cat" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Category *</label>
                <select id="p-cat" name="category_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('category_id', $product->category_id) == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="p-price" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Price (৳) *</label>
                <input id="p-price" type="number" step="0.01" name="price" value="{{ old('price', $product->price) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label for="p-cost" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Cost Price (৳)</label>
                <input id="p-cost" type="number" step="0.01" name="cost_price" value="{{ old('cost_price', $product->cost_price) }}" placeholder="Profit calc" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label for="p-compare" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Compare Price (৳)</label>
                <input id="p-compare" type="number" step="0.01" name="compare_price" value="{{ old('compare_price', $product->compare_price) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label for="p-slug" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">URL Slug (Optional — auto-generated)</label>
                <input id="p-slug" type="text" name="slug" value="{{ old('slug', $product->slug) }}" placeholder="dhakai-jamdani-sharee" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono">
            </div>
            <div>
                <label for="p-views" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Views Count</label>
                <input id="p-views" type="number" min="0" name="views_count" value="{{ old('views_count', $product->views_count ?? 0) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div class="flex items-end pb-2 text-xs text-slate-500">
                All product DB columns are editable from this console.
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label for="p-stock" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Stock Quantity *</label>
                <input id="p-stock" type="number" name="stock" value="{{ old('stock', $product->stock ?? 20) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label for="p-badge" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Badge (Optional)</label>
                <input id="p-badge" type="text" name="badge" value="{{ old('badge', $product->badge) }}" placeholder="Hot, New, Sale, Deshi Craft" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div class="flex items-end gap-5 pb-2">
                <label class="inline-flex items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured)) class="accent-emerald-700 h-4 w-4">
                    Featured
                </label>
                <label class="inline-flex items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->exists ? $product->is_active : true)) class="accent-emerald-700 h-4 w-4">
                    Active
                </label>
            </div>
        </div>

        {{-- Gallery manager (unchanged layout) --}}
        <fieldset class="rounded-2xl border border-emerald-200/90 bg-emerald-50/40 p-5 space-y-5">
            <legend class="px-2 text-xs font-extrabold uppercase tracking-wider text-emerald-900">Product Multi-Image Gallery</legend>

            @if($product->exists && count($existingPaths) > 0)
                <div>
                    <p class="text-xs font-bold text-slate-700 mb-2">Current Gallery ({{ count($existingPaths) }} photos) — Choose Cover or Mark to Remove:</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach($existingPaths as $idx => $rawPath)
                            @php $isCover = ($product->image === $rawPath); @endphp
                            <div class="group rounded-2xl border bg-white p-2.5 shadow-xs space-y-2 {{ $isCover ? 'border-emerald-600 ring-2 ring-emerald-200' : 'border-slate-200' }}">
                                <div class="relative aspect-square overflow-hidden rounded-xl bg-slate-100">
                                    <img src="{{ \App\Models\Product::resolveImageUrl($rawPath) }}" alt="Gallery image {{ $idx + 1 }}" class="h-full w-full object-cover">
                                    @if($isCover)
                                        <span class="absolute top-1.5 left-1.5 rounded-full bg-emerald-800 px-2 py-0.5 text-[10px] font-bold text-white">Cover</span>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between gap-2 text-[11px]">
                                    <label class="inline-flex items-center gap-1 font-semibold text-emerald-800 cursor-pointer">
                                        <input type="radio" name="cover_image" value="{{ $rawPath }}" @checked($isCover) class="accent-emerald-700">
                                        Cover
                                    </label>
                                    <label class="inline-flex items-center gap-1 font-semibold text-rose-700 cursor-pointer">
                                        <input type="checkbox" name="remove_gallery[]" value="{{ $rawPath }}" class="accent-rose-600">
                                        Remove
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div>
                <div id="multi-dropzone"
                     class="relative flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-emerald-400 bg-white p-6 text-center transition hover:border-emerald-600 hover:bg-emerald-50/40">
                    <span class="text-3xl mb-2" aria-hidden="true">🖼️</span>
                    <p class="text-sm font-extrabold text-slate-900">Select or Drag &amp; Drop Multiple Product Images</p>
                    <p class="mt-1 text-xs text-slate-500">Pick 1, 3, or up to 12 photos at once — click again anytime to add more (JPG, PNG, WebP, max 2 MB each).</p>

                    <div class="mt-4 flex flex-wrap justify-center gap-2">
                        <button type="button" id="pick-gallery-btn"
                            class="rounded-xl bg-emerald-800 px-5 py-2.5 text-xs font-extrabold text-white shadow hover:bg-emerald-700 transition cursor-pointer">
                            + Select Multiple Images
                        </button>
                        <button type="button" id="clear-gallery-btn"
                            class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-bold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                            Clear Selection
                        </button>
                    </div>

                    <noscript>
                        <p class="mt-3 text-xs text-amber-700">JavaScript is disabled — use this plain file input instead:</p>
                        <input type="file" name="gallery_files[]" multiple accept="image/*" class="mt-1 text-xs">
                    </noscript>

                    <input id="p-gallery-files" type="file" name="gallery_files[]" multiple accept="image/*" class="sr-only">
                    <input id="new-cover-index" type="hidden" name="new_cover_index" value="{{ $product->exists ? '' : '0' }}">
                </div>

                <div id="gallery-preview-wrap" class="hidden mt-4">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-xs font-extrabold text-emerald-900">
                            Ready to Upload (<span id="gallery-preview-count">0</span> image(s)) —
                            {{ $product->exists ? 'Existing Cover stays unchanged unless you click "Set Cover":' : '1st image auto-selected as Cover (click "Set Cover" to change):' }}
                        </p>
                    </div>
                    <div id="gallery-preview-grid" class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3"></div>
                </div>
            </div>

            <details class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs">
                <summary class="cursor-pointer font-bold text-slate-700">Advanced: Or paste local image paths / external URLs</summary>
                <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="p-img-url" class="block text-xs font-bold uppercase text-slate-600 mb-1">Cover Image Path / URL</label>
                        <input id="p-img-url" type="text" name="image_url" value="{{ old('image_url', $product->image) }}" placeholder="/images/products/earbuds.svg" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label for="p-gallery-urls" class="block text-xs font-bold uppercase text-slate-600 mb-1">Extra Gallery URLs (One per line)</label>
                        <textarea id="p-gallery-urls" name="gallery_urls" rows="2" placeholder="/images/products/earbuds-detail.svg"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">{{ old('gallery_urls') }}</textarea>
                    </div>
                </div>
            </details>
        </fieldset>

        <div>
            <label for="p-short" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Short Description</label>
            <input id="p-short" type="text" name="short_description" value="{{ old('short_description', $product->short_description) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
        </div>

        <div>
            <label for="p-desc" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Full Description</label>
            <textarea id="p-desc" name="description" rows="4" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('description', $product->description) }}</textarea>
        </div>

        {{-- Specs builder (unchanged) --}}
        <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label for="p-specs" class="block text-xs font-bold uppercase text-slate-700">Specifications (Key / Value)</label>
                <button type="button" id="add-spec-row-btn" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-800 cursor-pointer">
                    + Add Spec Row
                </button>
            </div>
            <div id="specs-builder-list" class="space-y-2"></div>
            <details class="text-xs">
                <summary class="cursor-pointer font-semibold text-slate-500">Raw Specs Text (Auto-synced)</summary>
                <textarea id="p-specs" name="specs_text" rows="3" placeholder="Origin: Dhaka&#10;Warranty: 12 Months" class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-mono">{{ old('specs_text', $specsString) }}</textarea>
            </details>
        </div>

        {{-- Variants builder (unchanged layout) --}}
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-4 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <label for="p-variants" class="block text-xs font-bold uppercase text-slate-800">
                        Product Variants &amp; Prices (Visual Builder)
                    </label>
                    <p class="text-[11px] text-slate-500">Add DB Option Groups or custom variants &amp; price rules (<code>1550</code> or <code>+450</code>).</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.options.index') }}" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-slate-100">
                        🎛️ Manage DB Options
                    </a>
                    <button type="button" id="add-variant-group-btn" class="rounded-lg bg-emerald-800 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">
                        + Add Variant Group
                    </button>
                </div>
            </div>

            @if(isset($variantOptions) && $variantOptions->isNotEmpty())
                <div class="space-y-1.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-900">Apply Saved Database Option Group:</p>
                    <div class="flex flex-wrap gap-1.5 text-[11px] font-bold">
                        @foreach($variantOptions as $dbOpt)
                            <button type="button"
                                class="js-db-variant-option rounded-lg border border-emerald-300 bg-white px-2.5 py-1 text-emerald-900 hover:bg-emerald-100 transition cursor-pointer"
                                data-group="{{ $dbOpt->group_label }}"
                                data-values="{{ $dbOpt->formattedValuesString() }}"
                                data-note="{{ $dbOpt->custom_note_label ?? '' }}"
                                title="Values: {{ $dbOpt->formattedValuesString() }}">
                                + {{ $dbOpt->name }}@if($dbOpt->category) <span class="text-slate-400">({{ $dbOpt->category->name }})</span>@endif
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            <div id="variants-builder-list" class="space-y-3"></div>

            <details class="text-xs">
                <summary class="cursor-pointer font-semibold text-slate-600">Raw Variants Text (Auto-synced — format: Group: Opt1, Opt2=1550, Addon=+450)</summary>
                <textarea id="p-variants" name="variants_text" rows="3" placeholder="Size: M, L, XL&#10;Color: Emerald, Black" class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-mono">{{ old('variants_text', $variantsString) }}</textarea>
            </details>

            <div>
                <label for="p-custom-note-label" class="block text-xs font-bold uppercase text-slate-600 mb-1">Custom Customer Input Label (Optional)</label>
                <input id="p-custom-note-label" type="text" name="custom_note_label" value="{{ old('custom_note_label', $product->custom_note_label) }}"
                    placeholder="e.g., Name Monogram / Leather Engraving (Optional) or Blouse Tailoring Note"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs">
            </div>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-2xl bg-emerald-800 px-7 py-3 text-sm font-extrabold text-white hover:bg-emerald-700 transition cursor-pointer">
                {{ $product->exists ? 'Save Changes' : 'Publish Product' }}
            </button>
            <a href="{{ route('admin.products.index') }}" class="rounded-2xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-600 hover:bg-slate-100">Cancel</a>
        </div>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        /* ---------- 1. Specs builder ---------- */
        const specsTextarea = document.getElementById('p-specs');
        const specsList     = document.getElementById('specs-builder-list');
        const addSpecBtn    = document.getElementById('add-spec-row-btn');
        let specRows = [];

        function parseSpecsTextarea() {
            specRows = [];
            (specsTextarea?.value || '').split(/\r?\n/).forEach((line) => {
                if (line.includes(':')) {
                    const idx = line.indexOf(':');
                    const k = line.slice(0, idx).trim();
                    const v = line.slice(idx + 1).trim();
                    if (k || v) specRows.push({ key: k, value: v });
                }
            });
        }

        function syncSpecsTextarea() {
            if (!specsTextarea) return;
            specsTextarea.value = specRows
                .filter((r) => r.key.trim() && r.value.trim())
                .map((r) => `${r.key.trim()}: ${r.value.trim()}`)
                .join('\n');
        }

        function renderSpecRows() {
            if (!specsList) return;
            specsList.innerHTML = '';
            specRows.forEach((row, idx) => {
                const wrap = document.createElement('div');
                wrap.className = 'grid grid-cols-12 gap-2 items-center';
                wrap.innerHTML = `
                    <input type="text" value="" placeholder="Spec Key (e.g. Origin)" class="col-span-5 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold">
                    <input type="text" value="" placeholder="Spec Value (e.g. Dhaka)" class="col-span-6 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                    <button type="button" class="col-span-1 rounded-xl bg-rose-50 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer" aria-label="Remove spec">✕</button>
                `;
                const [kIn, vIn, rmBtn] = wrap.children;
                kIn.value = row.key;
                vIn.value = row.value;
                kIn.addEventListener('input', () => { specRows[idx].key = kIn.value; syncSpecsTextarea(); });
                vIn.addEventListener('input', () => { specRows[idx].value = vIn.value; syncSpecsTextarea(); });
                rmBtn.addEventListener('click', () => { specRows.splice(idx, 1); syncSpecsTextarea(); renderSpecRows(); });
                specsList.appendChild(wrap);
            });
        }

        parseSpecsTextarea();
        renderSpecRows();
        addSpecBtn?.addEventListener('click', () => { specRows.push({ key: '', value: '' }); renderSpecRows(); });
        specsTextarea?.addEventListener('input', () => { parseSpecsTextarea(); renderSpecRows(); });

        /* ---------- 2. Variants builder ---------- */
        const variantsTextarea = document.getElementById('p-variants');
        const variantsList     = document.getElementById('variants-builder-list');
        const addGroupBtn      = document.getElementById('add-variant-group-btn');
        const customNoteInput  = document.getElementById('p-custom-note-label');
        let variantGroups = [];

        function parseVariantsTextarea() {
            variantGroups = [];
            (variantsTextarea?.value || '').split(/\r?\n/).forEach((line) => {
                if (!line.includes(':')) return;
                const idx = line.indexOf(':');
                const group = line.slice(0, idx).trim();
                const rawOpts = line.slice(idx + 1).trim();
                if (!group) return;
                const options = [];
                rawOpts.split(',').forEach((tok) => {
                    const clean = tok.trim();
                    if (!clean) return;
                    if (clean.includes('=')) {
                        const eqIdx = clean.indexOf('=');
                        options.push({ name: clean.slice(0, eqIdx).trim(), price: clean.slice(eqIdx + 1).trim() });
                    } else {
                        options.push({ name: clean, price: '' });
                    }
                });
                variantGroups.push({ group, options: options.length ? options : [{ name: '', price: '' }] });
            });
        }

        function syncVariantsTextarea() {
            if (!variantsTextarea) return;
            variantsTextarea.value = variantGroups
                .filter((g) => g.group.trim() && g.options.some((o) => o.name.trim()))
                .map((g) => {
                    const opts = g.options
                        .filter((o) => o.name.trim())
                        .map((o) => o.price.trim() ? `${o.name.trim()}=${o.price.trim()}` : o.name.trim())
                        .join(', ');
                    return `${g.group.trim()}: ${opts}`;
                })
                .join('\n');
        }

        function renderVariantGroups() {
            if (!variantsList) return;
            variantsList.innerHTML = '';
            if (variantGroups.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'text-xs text-slate-500 bg-white border border-dashed border-slate-300 rounded-xl p-3 text-center';
                empty.textContent = 'No variant groups added yet. Click any saved DB Option Group above or "+ Add Variant Group".';
                variantsList.appendChild(empty);
                return;
            }

            variantGroups.forEach((grp, gIdx) => {
                const card = document.createElement('div');
                card.className = 'rounded-2xl border border-emerald-200 bg-white p-3.5 space-y-2.5 shadow-2xs';

                const header = document.createElement('div');
                header.className = 'flex items-center gap-2';

                const gInput = document.createElement('input');
                gInput.type = 'text';
                gInput.placeholder = 'Group Name (e.g. Size, Color, Pack)';
                gInput.value = grp.group;
                gInput.className = 'flex-1 rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-extrabold text-slate-900';
                gInput.addEventListener('input', () => { variantGroups[gIdx].group = gInput.value; syncVariantsTextarea(); });

                const addOptBtn = document.createElement('button');
                addOptBtn.type = 'button';
                addOptBtn.textContent = '+ Option';
                addOptBtn.className = 'rounded-lg bg-emerald-50 border border-emerald-200 px-2.5 py-1.5 text-[11px] font-bold text-emerald-800 hover:bg-emerald-100 cursor-pointer';
                addOptBtn.addEventListener('click', () => { variantGroups[gIdx].options.push({ name: '', price: '' }); renderVariantGroups(); });

                const rmGroupBtn = document.createElement('button');
                rmGroupBtn.type = 'button';
                rmGroupBtn.textContent = 'Remove Group';
                rmGroupBtn.className = 'rounded-lg bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-700 hover:bg-rose-100 cursor-pointer';
                rmGroupBtn.addEventListener('click', () => { variantGroups.splice(gIdx, 1); syncVariantsTextarea(); renderVariantGroups(); });

                header.append(gInput, addOptBtn, rmGroupBtn);
                card.appendChild(header);

                const optsWrap = document.createElement('div');
                optsWrap.className = 'space-y-1.5';
                grp.options.forEach((opt, oIdx) => {
                    const row = document.createElement('div');
                    row.className = 'grid grid-cols-12 gap-2 items-center';

                    const nameIn = document.createElement('input');
                    nameIn.type = 'text';
                    nameIn.placeholder = 'Option Value (e.g. XL or 1kg Jar)';
                    nameIn.value = opt.name;
                    nameIn.className = 'col-span-7 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs';
                    nameIn.addEventListener('input', () => { variantGroups[gIdx].options[oIdx].name = nameIn.value; syncVariantsTextarea(); });

                    const priceIn = document.createElement('input');
                    priceIn.type = 'text';
                    priceIn.placeholder = 'Price or +Add (opt)';
                    priceIn.value = opt.price;
                    priceIn.className = 'col-span-4 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-mono';
                    priceIn.addEventListener('input', () => { variantGroups[gIdx].options[oIdx].price = priceIn.value; syncVariantsTextarea(); });

                    const rmOptBtn = document.createElement('button');
                    rmOptBtn.type = 'button';
                    rmOptBtn.textContent = '✕';
                    rmOptBtn.className = 'col-span-1 rounded-lg bg-rose-50 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer';
                    rmOptBtn.addEventListener('click', () => {
                        variantGroups[gIdx].options.splice(oIdx, 1);
                        if (variantGroups[gIdx].options.length === 0) variantGroups.splice(gIdx, 1);
                        syncVariantsTextarea();
                        renderVariantGroups();
                    });

                    row.append(nameIn, priceIn, rmOptBtn);
                    optsWrap.appendChild(row);
                });
                card.appendChild(optsWrap);
                variantsList.appendChild(card);
            });
        }

        parseVariantsTextarea();
        renderVariantGroups();
        addGroupBtn?.addEventListener('click', () => { variantGroups.push({ group: '', options: [{ name: '', price: '' }] }); renderVariantGroups(); });

        document.querySelectorAll('.js-db-variant-option').forEach((btn) => {
            btn.addEventListener('click', () => {
                const group = btn.dataset.group || '';
                const rawVals = btn.dataset.values || '';
                const note = btn.dataset.note || '';
                const parsedOpts = [];
                rawVals.split(',').forEach((tok) => {
                    const clean = tok.trim();
                    if (!clean) return;
                    if (clean.includes('=')) {
                        const eqIdx = clean.indexOf('=');
                        parsedOpts.push({ name: clean.slice(0, eqIdx).trim(), price: clean.slice(eqIdx + 1).trim() });
                    } else {
                        parsedOpts.push({ name: clean, price: '' });
                    }
                });
                const existingIdx = variantGroups.findIndex((g) => g.group.toLowerCase() === group.toLowerCase());
                if (existingIdx >= 0) variantGroups[existingIdx].options = parsedOpts;
                else variantGroups.push({ group, options: parsedOpts });

                if (note && customNoteInput && !customNoteInput.value.trim()) customNoteInput.value = note;
                syncVariantsTextarea();
                renderVariantGroups();
            });
        });

        variantsTextarea?.addEventListener('input', () => { parseVariantsTextarea(); renderVariantGroups(); });

        /* ---------- 3. Gallery manager (leak-fixed) ---------- */
        const input       = document.getElementById('p-gallery-files');
        const pickBtn     = document.getElementById('pick-gallery-btn');
        const clearBtn    = document.getElementById('clear-gallery-btn');
        const dropzone    = document.getElementById('multi-dropzone');
        const wrap        = document.getElementById('gallery-preview-wrap');
        const grid        = document.getElementById('gallery-preview-grid');
        const countEl     = document.getElementById('gallery-preview-count');
        const coverIndexInput = document.getElementById('new-cover-index');
        const existingCoverRadios = Array.from(document.querySelectorAll('input[name="cover_image"]'));
        const isNewProduct = {{ $product->exists ? 'false' : 'true' }};

        if (!input || !wrap || !grid || !pickBtn) return;

        let queuedFiles = [];
        let selectedCoverIndex = isNewProduct ? 0 : null;

        // Object-URL registry to prevent memory leaks on re-render
        const liveObjectUrls = new Set();
        function revokeAllObjectUrls() {
            liveObjectUrls.forEach((url) => URL.revokeObjectURL(url));
            liveObjectUrls.clear();
        }

        function syncInputFiles() {
            const dt = new DataTransfer();
            queuedFiles.slice(0, 12).forEach((f) => dt.items.add(f));
            input.files = dt.files;

            if (selectedCoverIndex !== null && selectedCoverIndex >= queuedFiles.length) {
                selectedCoverIndex = isNewProduct ? 0 : null;
            }

            coverIndexInput.value = (selectedCoverIndex !== null && queuedFiles.length > 0)
                ? String(selectedCoverIndex)
                : '';
        }

        existingCoverRadios.forEach((radio) => {
            radio.addEventListener('change', () => {
                if (radio.checked) {
                    selectedCoverIndex = null;
                    syncInputFiles();
                    renderPreviews();
                }
            });
        });

        function renderPreviews() {
            revokeAllObjectUrls();
            grid.innerHTML = '';
            countEl.textContent = String(queuedFiles.length);
            wrap.classList.toggle('hidden', queuedFiles.length === 0);
            clearBtn.classList.toggle('hidden', queuedFiles.length === 0);
            dropzone.classList.remove('border-emerald-700', 'bg-emerald-50');

            queuedFiles.forEach((file, idx) => {
                const isCover = selectedCoverIndex !== null && idx === selectedCoverIndex;
                const card = document.createElement('div');
                card.className = `rounded-2xl border bg-white p-2 space-y-1.5 transition ${isCover ? 'border-emerald-600 ring-2 ring-emerald-200' : 'border-slate-200'}`;

                const imgBox = document.createElement('div');
                imgBox.className = 'relative aspect-square overflow-hidden rounded-xl bg-slate-100';

                const img = document.createElement('img');
                img.className = 'h-full w-full object-cover';
                img.alt = file.name;
                const objectUrl = URL.createObjectURL(file);
                liveObjectUrls.add(objectUrl);
                img.src = objectUrl;
                imgBox.appendChild(img);

                if (isCover) {
                    const badge = document.createElement('span');
                    badge.className = 'absolute top-1 left-1 rounded-full bg-emerald-800 px-2 py-0.5 text-[10px] font-bold text-white';
                    badge.textContent = 'Cover';
                    imgBox.appendChild(badge);
                }

                const nameEl = document.createElement('p');
                nameEl.className = 'truncate text-[10px] font-semibold text-slate-600';
                nameEl.textContent = file.name;

                const actions = document.createElement('div');
                actions.className = 'flex items-center justify-between gap-1 text-[10px]';

                const coverBtn = document.createElement('button');
                coverBtn.type = 'button';
                coverBtn.textContent = isCover ? '★ Cover' : 'Set Cover';
                coverBtn.className = `font-bold cursor-pointer ${isCover ? 'text-emerald-700' : 'text-slate-500 hover:text-emerald-700'}`;
                coverBtn.addEventListener('click', () => {
                    selectedCoverIndex = idx;
                    existingCoverRadios.forEach((r) => { r.checked = false; });
                    syncInputFiles();
                    renderPreviews();
                });

                const rmBtn = document.createElement('button');
                rmBtn.type = 'button';
                rmBtn.textContent = '✕';
                rmBtn.setAttribute('aria-label', `Remove ${file.name}`);
                rmBtn.className = 'font-bold text-rose-600 hover:text-rose-800 px-1 cursor-pointer';
                rmBtn.addEventListener('click', () => {
                    queuedFiles.splice(idx, 1);
                    syncInputFiles();
                    renderPreviews();
                });

                actions.append(coverBtn, rmBtn);
                card.append(imgBox, nameEl, actions);
                grid.appendChild(card);
            });
        }

        function appendFiles(fileList) {
            const incoming = Array.from(fileList || []).filter((f) => f.type.startsWith('image/'));
            for (const f of incoming) {
                if (queuedFiles.length >= 12) break;
                const duplicate = queuedFiles.some((q) => q.name === f.name && q.size === f.size);
                if (!duplicate) queuedFiles.push(f);
            }
            syncInputFiles();
            renderPreviews();
        }

        pickBtn.addEventListener('click', () => input.click());
        input.addEventListener('change', () => appendFiles(input.files));

        clearBtn.addEventListener('click', () => {
            queuedFiles = [];
            selectedCoverIndex = isNewProduct ? 0 : null;
            syncInputFiles();
            renderPreviews();
        });

        ['dragenter', 'dragover'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.add('border-emerald-700', 'bg-emerald-50');
            });
        });

        ['dragleave', 'drop'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.remove('border-emerald-700', 'bg-emerald-50');
            });
        });

        dropzone.addEventListener('drop', (e) => {
            appendFiles(e.dataTransfer?.files);
        });

        // Free object URLs when leaving the page
        window.addEventListener('beforeunload', revokeAllObjectUrls);
    });
    </script>
@endsection
