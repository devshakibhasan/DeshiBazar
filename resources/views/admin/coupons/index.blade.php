@extends('layouts.admin')

@section('title', 'Coupons — Admin')
@section('heading', 'Promo Codes & Discounts (Full CRUD)')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <search>
            <form action="{{ route('admin.coupons.index') }}" method="GET" class="flex flex-wrap gap-2">
                <label for="cp-q" class="sr-only">Search promo codes</label>
                <input id="cp-q" type="search" name="q" value="{{ request('q') }}" placeholder="Search code..."
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm uppercase">
                <label for="cp-filter-status" class="sr-only">Filter status</label>
                <select id="cp-filter-status" name="status" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    <option value="">All Statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="paused" @selected(request('status') === 'paused')>Paused</option>
                </select>
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white cursor-pointer">Filter</button>
                @if(request()->hasAny(['q', 'status']))
                    <a href="{{ route('admin.coupons.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600">Reset</a>
                @endif
            </form>
        </search>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Create Coupon Form --}}
        <div class="lg:col-span-4">
            <form action="{{ route('admin.coupons.store') }}" method="POST" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                @csrf
                <h2 class="text-base font-extrabold text-slate-900">Create Promo Code</h2>
                <div>
                    <label for="cp-code" class="block text-xs font-bold uppercase text-slate-600 mb-1">Code *</label>
                    <input id="cp-code" type="text" name="code" value="{{ old('code') }}" placeholder="POHELA15" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase font-mono">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="cp-type" class="block text-xs font-bold uppercase text-slate-600 mb-1">Type</label>
                        <select id="cp-type" name="type" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                            <option value="percent" @selected(old('type') === 'percent')>Percent (%)</option>
                            <option value="fixed" @selected(old('type') === 'fixed')>Fixed (৳)</option>
                        </select>
                    </div>
                    <div>
                        <label for="cp-val" class="block text-xs font-bold uppercase text-slate-600 mb-1">Value *</label>
                        <input id="cp-val" type="number" step="0.01" name="value" value="{{ old('value') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="cp-min" class="block text-xs font-bold uppercase text-slate-600 mb-1">Min Order (৳)</label>
                        <input id="cp-min" type="number" name="min_order" value="{{ old('min_order', 500) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="cp-max" class="block text-xs font-bold uppercase text-slate-600 mb-1">Max Uses</label>
                        <input id="cp-max" type="number" name="max_uses" value="{{ old('max_uses') }}" placeholder="Unlimited" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                </div>
                <div>
                    <label for="cp-exp" class="block text-xs font-bold uppercase text-slate-600 mb-1">Expires At</label>
                    <input id="cp-exp" type="date" name="expires_at" value="{{ old('expires_at') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <label class="inline-flex items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" name="is_active" value="1" checked class="accent-emerald-700 h-4 w-4">
                    Active Immediately
                </label>
                <button type="submit" class="w-full rounded-xl bg-emerald-800 py-2.5 text-sm font-bold text-white hover:bg-emerald-700 transition cursor-pointer">
                    + Add Coupon
                </button>
            </form>
        </div>

        {{-- Coupons Table --}}
        <div class="lg:col-span-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="table-wrapper" tabindex="0" role="region" aria-label="Coupons Table">
                <table class="responsive-table text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                        <tr>
                            <th class="p-3">Code</th>
                            <th class="p-3">Discount</th>
                            <th class="p-3">Min Order</th>
                            <th class="p-3">Used / Expires</th>
                            <th class="p-3">Status</th>
                            <th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($coupons as $coupon)
                            <tr class="hover:bg-slate-50/70">
                                <td data-label="Code" class="p-3 font-mono font-bold text-emerald-800">{{ $coupon->code }}</td>
                                <td data-label="Discount" class="p-3 font-bold">{{ $coupon->type === 'percent' ? ((int) $coupon->value . '%') : \App\Support\BangladeshData::formatBdt($coupon->value) }}</td>
                                <td data-label="Min Order" class="p-3">@bdt($coupon->min_order)</td>
                                <td data-label="Used / Expires" class="p-3 text-xs">
                                    <span class="font-semibold">{{ $coupon->used_count }} / {{ $coupon->max_uses ?? '∞' }}</span>
                                    <span class="block text-slate-400">{{ $coupon->expires_at ? $coupon->expires_at->format('d M Y') : 'No expiry' }}</span>
                                </td>
                                <td data-label="Status" class="p-3">
                                    <form action="{{ route('admin.coupons.toggle', $coupon) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-full px-2.5 py-1 text-xs font-bold cursor-pointer {{ $coupon->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $coupon->is_active ? 'Active' : 'Paused' }}
                                        </button>
                                    </form>
                                </td>
                                <td data-label="Actions" class="p-3 text-right space-x-2">
                                    <button type="button"
                                        class="js-edit-coupon rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer"
                                        data-action="{{ route('admin.coupons.update', $coupon) }}"
                                        data-code="{{ $coupon->code }}"
                                        data-type="{{ $coupon->type }}"
                                        data-value="{{ $coupon->value }}"
                                        data-min="{{ $coupon->min_order }}"
                                        data-max="{{ $coupon->max_uses }}"
                                        data-expires="{{ $coupon->expires_at?->format('Y-m-d') }}"
                                        data-active="{{ $coupon->is_active ? '1' : '0' }}">
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="POST" class="inline" onsubmit="return confirm('Delete this coupon?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-rose-50 px-3 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-8 text-center text-slate-500">No promo codes found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Accessible Edit Coupon Modal --}}
    <dialog id="edit-coupon-modal" class="CrudModal" closedby="any" aria-labelledby="edit-cp-title">
        <form id="edit-coupon-form" method="POST" class="p-6 sm:p-7 space-y-4">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h1 id="edit-cp-title" class="text-lg font-extrabold text-slate-900">Edit Promo Code</h1>
                <button type="button" onclick="this.closest('dialog').close()" aria-label="Close modal" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-800 cursor-pointer">✕</button>
            </div>

            <div>
                <label for="edit-cp-code" class="block text-xs font-bold uppercase text-slate-600 mb-1">Code *</label>
                <input id="edit-cp-code" type="text" name="code" required autofocus class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase font-mono">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="edit-cp-type" class="block text-xs font-bold uppercase text-slate-600 mb-1">Type</label>
                    <select id="edit-cp-type" name="type" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                        <option value="percent">Percent (%)</option>
                        <option value="fixed">Fixed (৳)</option>
                    </select>
                </div>
                <div>
                    <label for="edit-cp-val" class="block text-xs font-bold uppercase text-slate-600 mb-1">Value *</label>
                    <input id="edit-cp-val" type="number" step="0.01" name="value" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="edit-cp-min" class="block text-xs font-bold uppercase text-slate-600 mb-1">Min Order (৳)</label>
                    <input id="edit-cp-min" type="number" name="min_order" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="edit-cp-max" class="block text-xs font-bold uppercase text-slate-600 mb-1">Max Uses</label>
                    <input id="edit-cp-max" type="number" name="max_uses" placeholder="Unlimited" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>
            <div>
                <label for="edit-cp-exp" class="block text-xs font-bold uppercase text-slate-600 mb-1">Expires At</label>
                <input id="edit-cp-exp" type="date" name="expires_at" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <label class="inline-flex items-center gap-2 text-sm font-semibold">
                <input id="edit-cp-active" type="checkbox" name="is_active" value="1" class="accent-emerald-700 h-4 w-4">
                Active
            </label>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="this.closest('dialog').close()" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2 text-xs font-extrabold text-white hover:bg-emerald-700 cursor-pointer">Save Changes</button>
            </div>
        </form>
    </dialog>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('edit-coupon-modal');
        const form = document.getElementById('edit-coupon-form');
        document.querySelectorAll('.js-edit-coupon').forEach((btn) => {
            btn.addEventListener('click', () => {
                form.action = btn.dataset.action;
                document.getElementById('edit-cp-code').value = btn.dataset.code || '';
                document.getElementById('edit-cp-type').value = btn.dataset.type || 'percent';
                document.getElementById('edit-cp-val').value = btn.dataset.value || '';
                document.getElementById('edit-cp-min').value = btn.dataset.min || '0';
                document.getElementById('edit-cp-max').value = btn.dataset.max || '';
                document.getElementById('edit-cp-exp').value = btn.dataset.expires || '';
                document.getElementById('edit-cp-active').checked = btn.dataset.active === '1';
                modal.showModal();
            });
        });
    });
    </script>
@endsection
