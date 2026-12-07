@extends('layouts.admin')

@section('title', 'Lost Customers — Admin')
@section('heading', 'Lost Customers & Abandoned Checkouts')

@section('content')
    {{-- KPI Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Captured Leads</p>
            <p class="mt-2 text-3xl font-black text-slate-900">{{ $stats['total'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Auto-saved at 11-digit phone entry</p>
        </div>
        <div class="rounded-3xl border border-amber-200 bg-amber-50/60 p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-700">New / Uncontacted</p>
            <p class="mt-2 text-3xl font-black text-amber-700">{{ $stats['new'] }}</p>
            <p class="mt-1 text-xs text-amber-800/80">Ready for quick follow-up call</p>
        </div>
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Contacted</p>
            <p class="mt-2 text-3xl font-black text-emerald-800">{{ $stats['contacted'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Follow-up calls in progress</p>
        </div>
        <div class="rounded-3xl border border-emerald-200 bg-emerald-50/50 p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Recoverable Value</p>
            <p class="mt-2 text-3xl font-black text-emerald-800">@bdt($stats['potential_revenue'])</p>
            <p class="mt-1 text-xs text-emerald-700">Active new &amp; contacted carts</p>
        </div>
    </div>

    {{-- Search, Filter & Cleanup Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <search>
            <form action="{{ route('admin.lost-customers.index') }}" method="GET" class="flex flex-wrap gap-2">
                <label for="lost-q" class="sr-only">Search lost customers</label>
                <input id="lost-q" type="search" name="q" value="{{ request('q') }}" placeholder="Phone, name, district, area..."
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
                <label for="lost-status" class="sr-only">Filter status</label>
                <select id="lost-status" name="status" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $k => $label)
                        <option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white cursor-pointer">Filter</button>
                @if(request()->hasAny(['q', 'status']))
                    <a href="{{ route('admin.lost-customers.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600">Reset</a>
                @endif
            </form>
        </search>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="open-create-lead"
                class="rounded-xl bg-emerald-800 px-4 py-2 text-xs font-extrabold text-white hover:bg-emerald-700 transition cursor-pointer">
                + Add Lead
            </button>
            <a href="{{ route('admin.lost-customers.export', request()->query()) }}"
                class="rounded-xl border border-emerald-700 bg-emerald-50 px-4 py-2 text-xs font-extrabold text-emerald-800 hover:bg-emerald-100 transition">
                ⬇ Export CSV
            </a>
            <form action="{{ route('admin.lost-customers.clear-dismissed') }}" method="POST" onsubmit="return confirm('Delete all dismissed lost customer leads?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                    Clear Dismissed
                </button>
            </form>
        </div>
    </div>

    {{-- Leads Table --}}
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Lost Customers Table">
            <table class="responsive-table text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                    <tr>
                        <th class="p-3">Customer &amp; Mobile</th>
                        <th class="p-3">Location</th>
                        <th class="p-3">Cart Items</th>
                        <th class="p-3">Cart Total</th>
                        <th class="p-3">Status &amp; Note</th>
                        <th class="p-3">Last Active</th>
                        <th class="p-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($lostCustomers as $lead)
                        @php
                            $statusStyle = match ($lead->status) {
                                'new' => 'bg-amber-100 text-amber-900',
                                'contacted' => 'bg-sky-100 text-sky-900',
                                'recovered' => 'bg-emerald-100 text-emerald-900',
                                default => 'bg-slate-100 text-slate-600',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td data-label="Customer & Mobile" class="p-3">
                                <p class="font-bold text-slate-900">{{ $lead->customer_name ?: 'Guest Checkout Visitor' }}</p>
                                <p class="font-mono text-xs font-extrabold text-emerald-800">{{ $lead->customer_phone }}</p>
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    <a href="tel:{{ $lead->customer_phone }}" class="rounded-md bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-800 hover:bg-emerald-100">
                                        📞 Call
                                    </a>
                                    <a href="https://wa.me/88{{ $lead->customer_phone }}" target="_blank" rel="noopener"
                                       class="rounded-md bg-green-50 border border-green-200 px-2 py-0.5 text-[10px] font-bold text-green-800 hover:bg-green-100">
                                        💬 WhatsApp
                                    </a>
                                </div>
                            </td>
                            <td data-label="Location" class="p-3 text-xs text-slate-600 max-w-48">
                                @if($lead->district || $lead->area)
                                    <p class="font-semibold text-slate-800">{{ $lead->area ? $lead->area . ', ' : '' }}{{ $lead->district }}</p>
                                @endif
                                @if($lead->shipping_address)
                                    <p class="truncate text-slate-500" title="{{ $lead->shipping_address }}">{{ $lead->shipping_address }}</p>
                                @elseif(!$lead->district && !$lead->area)
                                    <span class="text-slate-400">Not filled yet</span>
                                @endif
                            </td>
                            <td data-label="Cart Items" class="p-3 text-xs">
                                @if(!empty($lead->cart_items))
                                    <div class="space-y-1">
                                        @foreach($lead->cart_items as $item)
                                            <div class="truncate max-w-52 font-medium text-slate-700">
                                                {{ $item['name'] ?? 'Item' }} <span class="font-bold text-emerald-800">× {{ $item['quantity'] ?? 1 }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td data-label="Cart Total" class="p-3 font-extrabold text-emerald-800">@bdt($lead->cart_total)</td>
                            <td data-label="Status & Note" class="p-3">
                                <span class="inline-block rounded-full px-2.5 py-1 text-xs font-bold {{ $statusStyle }}">
                                    {{ $statuses[$lead->status] ?? ucfirst($lead->status) }}
                                </span>
                                @if($lead->convertedOrder)
                                    <a href="{{ route('admin.orders.show', $lead->convertedOrder) }}" class="mt-1 block font-mono text-[11px] font-bold text-emerald-800 hover:underline">
                                        Order {{ $lead->convertedOrder->order_number }} →
                                    </a>
                                @endif
                                @if($lead->admin_notes)
                                    <p class="mt-1 text-[11px] text-slate-500 max-w-44 truncate" title="{{ $lead->admin_notes }}">{{ $lead->admin_notes }}</p>
                                @endif
                            </td>
                            <td data-label="Last Active" class="p-3 text-xs text-slate-500">
                                <span class="block font-semibold text-slate-700">{{ optional($lead->last_activity_at ?? $lead->updated_at)->diffForHumans() }}</span>
                                <span class="text-[11px]">{{ optional($lead->last_activity_at ?? $lead->updated_at)->format('d M, h:i A') }}</span>
                            </td>
                            <td data-label="Actions" class="p-3 text-right space-x-1.5 whitespace-nowrap">
                                @if(!$lead->converted_order_id && !empty($lead->cart_items))
                                    <form action="{{ route('admin.lost-customers.convert', $lead) }}" method="POST" class="inline" onsubmit="return confirm('Convert lead {{ $lead->customer_phone }} into a confirmed COD order?')">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-emerald-800 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">
                                            Convert Order
                                        </button>
                                    </form>
                                @endif
                                <button type="button"
                                    class="js-edit-lead rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer"
                                    data-action="{{ route('admin.lost-customers.update', $lead) }}"
                                    data-phone="{{ $lead->customer_phone }}"
                                    data-name="{{ $lead->customer_name }}"
                                    data-district="{{ $lead->district ?? 'Dhaka' }}"
                                    data-area="{{ $lead->area ?? '' }}"
                                    data-address="{{ $lead->shipping_address ?? '' }}"
                                    data-status="{{ $lead->status }}"
                                    data-notes="{{ $lead->admin_notes }}">
                                    Follow-Up
                                </button>
                                <form action="{{ route('admin.lost-customers.destroy', $lead) }}" method="POST" class="inline" onsubmit="return confirm('Delete this lost customer lead?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-10 text-center text-slate-500">
                                No lost customer leads right now. Completed checkout orders are automatically removed from this list.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $lostCustomers->links() }}</div>
    </div>

    {{-- Create Lead Modal --}}
    <dialog id="create-lead-modal" class="CrudModal" closedby="any" aria-labelledby="create-lead-title">
        <form action="{{ route('admin.lost-customers.store') }}" method="POST" class="p-6 sm:p-7 space-y-4">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h1 id="create-lead-title" class="text-lg font-extrabold text-slate-900">Add Lost Customer Lead</h1>
                <button type="button" onclick="this.closest('dialog').close()" aria-label="Close modal" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 cursor-pointer">✕</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="new-lead-phone" class="block text-xs font-bold uppercase text-slate-600 mb-1">Mobile (BD) *</label>
                    <input id="new-lead-phone" type="tel" name="customer_phone" placeholder="017XXXXXXXX" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="new-lead-name" class="block text-xs font-bold uppercase text-slate-600 mb-1">Customer Name</label>
                    <input id="new-lead-name" type="text" name="customer_name" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="new-lead-dist" class="block text-xs font-bold uppercase text-slate-600 mb-1">District</label>
                    <select id="new-lead-dist" name="district" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach($districts as $dist)
                            <option value="{{ $dist }}" @selected($dist === 'Dhaka')>{{ $dist }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="new-lead-area" class="block text-xs font-bold uppercase text-slate-600 mb-1">Thana / Area</label>
                    <select id="new-lead-area" name="area" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white"></select>
                </div>
            </div>
            <div>
                <label for="new-lead-addr" class="block text-xs font-bold uppercase text-slate-600 mb-1">Address</label>
                <input id="new-lead-addr" type="text" name="shipping_address" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="new-lead-status" class="block text-xs font-bold uppercase text-slate-600 mb-1">Status</label>
                <select id="new-lead-status" name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    @foreach($statuses as $k => $label)
                        <option value="{{ $k }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="new-lead-notes" class="block text-xs font-bold uppercase text-slate-600 mb-1">Admin Note</label>
                <textarea id="new-lead-notes" name="admin_notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="this.closest('dialog').close()" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600 cursor-pointer">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2 text-xs font-extrabold text-white hover:bg-emerald-700 cursor-pointer">Save Lead</button>
            </div>
        </form>
    </dialog>

    {{-- Accessible Follow-Up Status Modal --}}
    <dialog id="edit-lead-modal" class="CrudModal" closedby="any" aria-labelledby="edit-lead-title">
        <form id="edit-lead-form" method="POST" class="p-6 sm:p-7 space-y-4">
            @csrf
            @method('PATCH')
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div>
                    <h1 id="edit-lead-title" class="text-lg font-extrabold text-slate-900">Lead Follow-Up &amp; Edit</h1>
                    <p id="edit-lead-phone" class="font-mono text-xs font-bold text-emerald-700"></p>
                </div>
                <button type="button" onclick="this.closest('dialog').close()" aria-label="Close modal" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 cursor-pointer">✕</button>
            </div>

            <div>
                <label for="lead-name" class="block text-xs font-bold uppercase text-slate-600 mb-1">Customer Name</label>
                <input id="lead-name" type="text" name="customer_name" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="lead-dist" class="block text-xs font-bold uppercase text-slate-600 mb-1">District</label>
                    <select id="lead-dist" name="district" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach($districts as $dist)
                            <option value="{{ $dist }}">{{ $dist }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="lead-area" class="block text-xs font-bold uppercase text-slate-600 mb-1">Thana / Area</label>
                    <select id="lead-area" name="area" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white"></select>
                </div>
            </div>

            <div>
                <label for="lead-addr" class="block text-xs font-bold uppercase text-slate-600 mb-1">Address</label>
                <input id="lead-addr" type="text" name="shipping_address" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>

            <div>
                <label for="lead-status" class="block text-xs font-bold uppercase text-slate-600 mb-1">Status</label>
                <select id="lead-status" name="status" autofocus class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    @foreach($statuses as $k => $label)
                        <option value="{{ $k }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="lead-notes" class="block text-xs font-bold uppercase text-slate-600 mb-1">Admin Call / Follow-Up Notes</label>
                <textarea id="lead-notes" name="admin_notes" rows="3" placeholder="e.g. Called customer, wants delivery on Friday..."
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="this.closest('dialog').close()" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600 cursor-pointer">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2 text-xs font-extrabold text-white hover:bg-emerald-700 cursor-pointer">Save Follow-Up</button>
            </div>
        </form>
    </dialog>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const districtThanas = @json($districtThanas);
        function fillAreas(distEl, areaEl, chosen = '') {
            const list = districtThanas[distEl.value] || [];
            areaEl.innerHTML = '<option value="">Select Thana...</option>';
            list.forEach((t) => {
                const o = document.createElement('option');
                o.value = t;
                o.textContent = t;
                if (t === chosen) o.selected = true;
                areaEl.appendChild(o);
            });
        }

        const createModal = document.getElementById('create-lead-modal');
        const newDist = document.getElementById('new-lead-dist');
        const newArea = document.getElementById('new-lead-area');
        newDist?.addEventListener('change', () => fillAreas(newDist, newArea));
        fillAreas(newDist, newArea);
        document.getElementById('open-create-lead')?.addEventListener('click', () => createModal?.showModal());

        const modal = document.getElementById('edit-lead-modal');
        const form = document.getElementById('edit-lead-form');
        const phoneEl = document.getElementById('edit-lead-phone');
        const nameEl = document.getElementById('lead-name');
        const distEl = document.getElementById('lead-dist');
        const areaEl = document.getElementById('lead-area');
        const addrEl = document.getElementById('lead-addr');
        const statusEl = document.getElementById('lead-status');
        const notesEl = document.getElementById('lead-notes');
        distEl?.addEventListener('change', () => fillAreas(distEl, areaEl));

        document.querySelectorAll('.js-edit-lead').forEach((btn) => {
            btn.addEventListener('click', () => {
                form.action = btn.dataset.action;
                phoneEl.textContent = btn.dataset.phone || '';
                nameEl.value = btn.dataset.name || '';
                distEl.value = btn.dataset.district || 'Dhaka';
                fillAreas(distEl, areaEl, btn.dataset.area || '');
                addrEl.value = btn.dataset.address || '';
                statusEl.value = btn.dataset.status || 'new';
                notesEl.value = btn.dataset.notes || '';
                modal.showModal();
            });
        });
    });
    </script>
@endsection
