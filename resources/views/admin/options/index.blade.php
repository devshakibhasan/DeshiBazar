@extends('layouts.admin')

@section('title', 'Variant Options — Admin')
@section('heading', 'Product Variant Options Catalog (Full CRUD)')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <search>
            <form action="{{ route('admin.options.index') }}" method="GET" class="flex flex-wrap gap-2">
                <label for="opt-q" class="sr-only">Search variant options</label>
                <input id="opt-q" type="search" name="q" value="{{ request('q') }}" placeholder="Search option name or group..."
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
                <label for="opt-cat-filter" class="sr-only">Filter by category</label>
                <select id="opt-cat-filter" name="category_id" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((int) request('category_id') === $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white cursor-pointer">Filter</button>
                @if(request()->hasAny(['q', 'category_id']))
                    <a href="{{ route('admin.options.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600">Reset</a>
                @endif
            </form>
        </search>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Create Form --}}
        <div class="lg:col-span-4">
            <form action="{{ route('admin.options.store') }}" method="POST" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                @csrf
                <h2 class="text-base font-extrabold text-slate-900">Create Variant Option Group</h2>
                <div>
                    <label for="opt-name" class="block text-xs font-bold uppercase text-slate-600 mb-1">Template Name *</label>
                    <input id="opt-name" type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Men T-Shirt Sizes" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="opt-group" class="block text-xs font-bold uppercase text-slate-600 mb-1">Group Label *</label>
                        <input id="opt-group" type="text" name="group_label" value="{{ old('group_label') }}" placeholder="Size / Color / Pack" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="opt-sort" class="block text-xs font-bold uppercase text-slate-600 mb-1">Sort Order</label>
                        <input id="opt-sort" type="number" name="sort_order" value="{{ old('sort_order', 0) }}" min="0" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                </div>
                <div>
                    <label for="opt-cat" class="block text-xs font-bold uppercase text-slate-600 mb-1">Category (Optional)</label>
                    <select id="opt-cat" name="category_id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                        <option value="">All / Universal</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((int) old('category_id') === $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="opt-values" class="block text-xs font-bold uppercase text-slate-600 mb-1">Values &amp; Prices * (Comma separated)</label>
                    <textarea id="opt-values" name="values_text" rows="3" required placeholder="S, M, L, XL&#10;or 500g=850, 1kg=1550, Gift Box=+250"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs font-mono">{{ old('values_text') }}</textarea>
                    <p class="mt-1 text-[11px] text-slate-400">Append <code>=Price</code> or <code>=+Extra</code> if selecting that option updates product price.</p>
                </div>
                <div>
                    <label for="opt-note" class="block text-xs font-bold uppercase text-slate-600 mb-1">Default Customer Note Label (Optional)</label>
                    <input id="opt-note" type="text" name="custom_note_label" value="{{ old('custom_note_label') }}" placeholder="e.g. Chest Measurement (Optional)"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs">
                </div>
                <label class="inline-flex items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" name="is_active" value="1" checked class="accent-emerald-700 h-4 w-4">
                    Active in Product Builder
                </label>
                <button type="submit" class="w-full rounded-xl bg-emerald-800 py-2.5 text-sm font-bold text-white hover:bg-emerald-700 transition cursor-pointer">
                    + Create Option Group
                </button>
            </form>
        </div>

        {{-- List / Edit / Toggle / Delete --}}
        <div class="lg:col-span-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="table-wrapper" tabindex="0" role="region" aria-label="Variant Options List">
                <table class="responsive-table text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                        <tr>
                            <th class="p-3">Option Template</th>
                            <th class="p-3">Category</th>
                            <th class="p-3">Values &amp; Price Rules</th>
                            <th class="p-3">Status</th>
                            <th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($options as $opt)
                            <tr class="hover:bg-slate-50/70">
                                <td data-label="Option Template" class="p-3">
                                    <p class="font-bold text-slate-900">{{ $opt->name }}</p>
                                    <span class="inline-block rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-bold text-emerald-800">
                                        Group: {{ $opt->group_label }}
                                    </span>
                                </td>
                                <td data-label="Category" class="p-3 text-xs text-slate-600">
                                    {{ $opt->category->name ?? 'Universal' }}
                                </td>
                                <td data-label="Values & Price Rules" class="p-3 text-xs">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($opt->values ?? [] as $val)
                                            @php $rule = $opt->price_rules[$val] ?? null; @endphp
                                            <span class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 font-semibold text-slate-700">
                                                {{ $val }}@if($rule) <strong class="text-emerald-700">({{ $rule }})</strong>@endif
                                            </span>
                                        @endforeach
                                    </div>
                                    @if($opt->custom_note_label)
                                        <p class="mt-1 text-[11px] text-slate-400">Note: {{ $opt->custom_note_label }}</p>
                                    @endif
                                </td>
                                <td data-label="Status" class="p-3">
                                    <form action="{{ route('admin.options.toggle', $opt) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-full px-2.5 py-1 text-xs font-bold cursor-pointer {{ $opt->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $opt->is_active ? 'Active' : 'Disabled' }}
                                        </button>
                                    </form>
                                </td>
                                <td data-label="Actions" class="p-3 text-right space-x-1.5 whitespace-nowrap">
                                    <button type="button"
                                        class="js-edit-option rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer"
                                        data-action="{{ route('admin.options.update', $opt) }}"
                                        data-name="{{ $opt->name }}"
                                        data-group="{{ $opt->group_label }}"
                                        data-category="{{ $opt->category_id ?? '' }}"
                                        data-sort="{{ $opt->sort_order }}"
                                        data-values="{{ $opt->formattedValuesString() }}"
                                        data-note="{{ $opt->custom_note_label ?? '' }}"
                                        data-active="{{ $opt->is_active ? '1' : '0' }}">
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.options.destroy', $opt) }}" method="POST" class="inline" onsubmit="return confirm('Delete variant option {{ $opt->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-8 text-center text-slate-500">No variant options configured yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Edit Option Modal --}}
    <dialog id="edit-option-modal" class="CrudModal" closedby="any" aria-labelledby="edit-opt-title">
        <form id="edit-option-form" method="POST" class="p-6 sm:p-7 space-y-4">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h1 id="edit-opt-title" class="text-lg font-extrabold text-slate-900">Edit Variant Option Group</h1>
                <button type="button" onclick="this.closest('dialog').close()" aria-label="Close modal" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 cursor-pointer">✕</button>
            </div>
            <div>
                <label for="m-opt-name" class="block text-xs font-bold uppercase text-slate-600 mb-1">Template Name *</label>
                <input id="m-opt-name" type="text" name="name" required autofocus class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="m-opt-group" class="block text-xs font-bold uppercase text-slate-600 mb-1">Group Label *</label>
                    <input id="m-opt-group" type="text" name="group_label" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="m-opt-sort" class="block text-xs font-bold uppercase text-slate-600 mb-1">Sort Order</label>
                    <input id="m-opt-sort" type="number" name="sort_order" min="0" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>
            <div>
                <label for="m-opt-cat" class="block text-xs font-bold uppercase text-slate-600 mb-1">Category</label>
                <select id="m-opt-cat" name="category_id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    <option value="">All / Universal</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="m-opt-values" class="block text-xs font-bold uppercase text-slate-600 mb-1">Values &amp; Prices *</label>
                <textarea id="m-opt-values" name="values_text" rows="3" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs font-mono"></textarea>
            </div>
            <div>
                <label for="m-opt-note" class="block text-xs font-bold uppercase text-slate-600 mb-1">Default Customer Note Label</label>
                <input id="m-opt-note" type="text" name="custom_note_label" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs">
            </div>
            <label class="inline-flex items-center gap-2 text-sm font-semibold">
                <input id="m-opt-active" type="checkbox" name="is_active" value="1" class="accent-emerald-700 h-4 w-4">
                Active
            </label>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="this.closest('dialog').close()" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600 cursor-pointer">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2 text-xs font-extrabold text-white hover:bg-emerald-700 cursor-pointer">Save Option</button>
            </div>
        </form>
    </dialog>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('edit-option-modal');
        const form = document.getElementById('edit-option-form');
        const nameEl = document.getElementById('m-opt-name');
        const groupEl = document.getElementById('m-opt-group');
        const catEl = document.getElementById('m-opt-cat');
        const sortEl = document.getElementById('m-opt-sort');
        const valuesEl = document.getElementById('m-opt-values');
        const noteEl = document.getElementById('m-opt-note');
        const activeEl = document.getElementById('m-opt-active');

        document.querySelectorAll('.js-edit-option').forEach((btn) => {
            btn.addEventListener('click', () => {
                form.action = btn.dataset.action;
                nameEl.value = btn.dataset.name || '';
                groupEl.value = btn.dataset.group || '';
                catEl.value = btn.dataset.category || '';
                sortEl.value = btn.dataset.sort || '0';
                valuesEl.value = btn.dataset.values || '';
                noteEl.value = btn.dataset.note || '';
                activeEl.checked = btn.dataset.active === '1';
                modal.showModal();
            });
        });
    });
    </script>
@endsection
