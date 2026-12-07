@php
    $stats = old('stats', $slider->stats ?: []);
    $stats = is_array($stats) ? array_values($stats) : [];
    $stats = array_pad($stats, 3, ['value' => '', 'label' => '']);
    $field = 'mt-1.5 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500';
    $label = 'block text-xs font-bold uppercase tracking-wider text-slate-500';
@endphp

@if($errors->any())
    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        <p class="font-bold">Please fix the following:</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="space-y-6">

    {{-- Badge --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-4">
        <div>
            <label class="{{ $label }}">Badge Icon</label>
            <input type="text" name="badge_icon" maxlength="20"
                   value="{{ old('badge_icon', $slider->badge_icon) }}"
                   placeholder="🇧🇩" class="{{ $field }}">
            @error('badge_icon') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-3">
            <label class="{{ $label }}">Badge Text</label>
            <input type="text" name="badge_text" maxlength="150"
                   value="{{ old('badge_text', $slider->badge_text) }}"
                   placeholder="Curated for Bangladesh • 64 Districts Delivery" class="{{ $field }}">
            @error('badge_text') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
    </div>

    {{-- Titles --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label class="{{ $label }}">Title — Lead <span class="text-rose-500">*</span></label>
            <input type="text" name="title_lead" maxlength="150" required
                   value="{{ old('title_lead', $slider->title_lead) }}"
                   placeholder="Crafted Heritage Meets" class="{{ $field }}">
            @error('title_lead') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="{{ $label }}">Title — Accent (gradient) <span class="text-rose-500">*</span></label>
            <input type="text" name="title_accent" maxlength="150" required
                   value="{{ old('title_accent', $slider->title_accent) }}"
                   placeholder="Modern Living" class="{{ $field }}">
            @error('title_accent') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
    </div>

    {{-- Subtitle --}}
    <div>
        <label class="{{ $label }}">Subtitle</label>
        <textarea name="subtitle" rows="3" maxlength="1000"
                  placeholder="Shop authentic Dhakai Jamdani, Savar full-grain leather…"
                  class="{{ $field }}">{{ old('subtitle', $slider->subtitle) }}</textarea>
        @error('subtitle') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
    </div>

    {{-- Buttons --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div class="rounded-xl border border-slate-200 p-4">
            <p class="text-xs font-black uppercase tracking-wider text-emerald-700">Primary Button</p>
            <div class="mt-3 space-y-3">
                <input type="text" name="primary_button_text" maxlength="80"
                       value="{{ old('primary_button_text', $slider->primary_button_text) }}"
                       placeholder="Explore Collection" class="{{ $field }}">
                <input type="text" name="primary_button_url" maxlength="255"
                       value="{{ old('primary_button_url', $slider->primary_button_url) }}"
                       placeholder="/shop" class="{{ $field }}">
            </div>
            @error('primary_button_text') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            @error('primary_button_url')  <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div class="rounded-xl border border-slate-200 p-4">
            <p class="text-xs font-black uppercase tracking-wider text-slate-500">Secondary Button</p>
            <div class="mt-3 space-y-3">
                <input type="text" name="secondary_button_text" maxlength="80"
                       value="{{ old('secondary_button_text', $slider->secondary_button_text) }}"
                       placeholder="📦 Track My Order" class="{{ $field }}">
                <input type="text" name="secondary_button_url" maxlength="255"
                       value="{{ old('secondary_button_url', $slider->secondary_button_url) }}"
                       placeholder="/order/track" class="{{ $field }}">
            </div>
            @error('secondary_button_text') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            @error('secondary_button_url')  <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
    </div>

    {{-- Stats repeater --}}
    <div class="rounded-xl border border-slate-200 p-4"
         data-stats-repeater
         data-next-index="{{ count($stats) }}">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs font-black uppercase tracking-wider text-emerald-700">Stat Highlights</p>
                <p class="mt-0.5 text-xs text-slate-500">Shown under the buttons. Max 3 displayed, max 6 saved.</p>
            </div>
            <button type="button" data-stats-add
                    class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-100">
                + Add stat
            </button>
        </div>

        <div class="mt-4 space-y-3" data-stats-rows>
            @foreach($stats as $i => $stat)
                <div class="grid grid-cols-12 gap-3" data-stats-row>
                    <div class="col-span-5">
                        <input type="text" name="stats[{{ $i }}][value]" maxlength="30"
                               value="{{ $stat['value'] ?? '' }}" placeholder="৳60"
                               class="{{ $field }}">
                    </div>
                    <div class="col-span-6">
                        <input type="text" name="stats[{{ $i }}][label]" maxlength="60"
                               value="{{ $stat['label'] ?? '' }}" placeholder="Dhaka Express Delivery"
                               class="{{ $field }}">
                    </div>
                    <div class="col-span-1 flex items-center justify-center">
                        <button type="button" data-stats-remove
                                class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-400 hover:bg-rose-50 hover:text-rose-600">
                            ✕
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Order + status --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label class="{{ $label }}">Sort Order</label>
            <input type="number" name="sort_order" min="0" max="9999"
                   value="{{ old('sort_order', $slider->sort_order) }}" class="{{ $field }}">
            @error('sort_order') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div class="flex items-end">
            <input type="hidden" name="is_active" value="0">
            <label class="inline-flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3">
                <input type="checkbox" name="is_active" value="1"
                       @checked((bool) old('is_active', $slider->is_active))
                       class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span class="text-sm font-bold text-slate-700">Active — visible on storefront</span>
            </label>
        </div>
    </div>
</div>

<script>
(function () {
    const repeater = document.querySelector('[data-stats-repeater]');
    if (!repeater) return;

    const rows = repeater.querySelector('[data-stats-rows]');
    const add  = repeater.querySelector('[data-stats-add]');
    let nextIndex = Number(repeater.dataset.nextIndex) || 0;

    const fieldClass = 'mt-1.5 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500';

    function bindRemove(row) {
        const btn = row.querySelector('[data-stats-remove]');
        if (!btn) return;
        btn.addEventListener('click', function () {
            if (rows.children.length <= 1) {
                row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
            } else {
                row.remove();
            }
        });
    }

    rows.querySelectorAll('[data-stats-row]').forEach(bindRemove);

    if (add) {
        add.addEventListener('click', function () {
            if (rows.children.length >= 6) return;

            const row = document.createElement('div');
            row.className = 'grid grid-cols-12 gap-3';
            row.setAttribute('data-stats-row', '');
            row.innerHTML =
                '<div class="col-span-5">' +
                    '<input type="text" name="stats[' + nextIndex + '][value]" maxlength="30" placeholder="৳60" class="' + fieldClass + '">' +
                '</div>' +
                '<div class="col-span-6">' +
                    '<input type="text" name="stats[' + nextIndex + '][label]" maxlength="60" placeholder="Dhaka Express Delivery" class="' + fieldClass + '">' +
                '</div>' +
                '<div class="col-span-1 flex items-center justify-center">' +
                    '<button type="button" data-stats-remove class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-400 hover:bg-rose-50 hover:text-rose-600">✕</button>' +
                '</div>';

            rows.appendChild(row);
            bindRemove(row);
            nextIndex++;
        });
    }
})();
</script>
