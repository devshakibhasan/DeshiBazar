@extends('layouts.admin')

@section('title', 'Create Manual Order — Admin')
@section('heading', 'Create Manual Order')

@section('content')
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.orders.index') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100">
            ← Back to Orders
        </a>
    </div>

    <form action="{{ route('admin.orders.store') }}" method="POST" class="max-w-5xl rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm space-y-6">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-3">
                <label for="mo-customer" class="block text-xs font-bold uppercase text-slate-600 mb-1">Link Existing Customer (Optional — auto-fills below)</label>
                <select id="mo-customer" name="user_id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    <option value="">Guest / Walk-in / Phone Order</option>
                    @foreach($customers as $cust)
                        <option value="{{ $cust->id }}"
                            data-name="{{ $cust->name }}"
                            data-phone="{{ $cust->phone }}"
                            data-email="{{ $cust->email }}"
                            data-district="{{ $cust->district }}"
                            data-area="{{ $cust->area }}"
                            data-address="{{ $cust->address }}">
                            {{ $cust->name }} ({{ $cust->phone ?: $cust->email }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="mo-name" class="block text-xs font-bold uppercase text-slate-600 mb-1">Customer Name *</label>
                <input id="mo-name" type="text" name="customer_name" value="{{ old('customer_name') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label for="mo-phone" class="block text-xs font-bold uppercase text-slate-600 mb-1">Mobile Number *</label>
                <input id="mo-phone" type="tel" name="customer_phone" value="{{ old('customer_phone') }}" placeholder="017XXXXXXXX" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label for="mo-email" class="block text-xs font-bold uppercase text-slate-600 mb-1">Email (Optional)</label>
                <input id="mo-email" type="email" name="customer_email" value="{{ old('customer_email') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="mo-district" class="block text-xs font-bold uppercase text-slate-600 mb-1">District *</label>
                <select id="mo-district" name="district" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    @foreach($districts as $dist)
                        <option value="{{ $dist }}" @selected(old('district', 'Dhaka') === $dist)>{{ $dist }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="mo-area" class="block text-xs font-bold uppercase text-slate-600 mb-1">Thana / Area *</label>
                <select id="mo-area" name="area" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white"></select>
            </div>
        </div>

        <div>
            <label for="mo-address" class="block text-xs font-bold uppercase text-slate-600 mb-1">Shipping Address *</label>
            <textarea id="mo-address" name="shipping_address" rows="2" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('shipping_address') }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div>
                <label for="mo-zone" class="block text-xs font-bold uppercase text-slate-600 mb-1">Delivery Zone *</label>
                <select id="mo-zone" name="delivery_zone" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    @foreach($deliveryZones as $zk => $zv)
                        <option value="{{ $zk }}" @selected(old('delivery_zone', 'inside_dhaka') === $zk)>{{ $zv['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="mo-pay" class="block text-xs font-bold uppercase text-slate-600 mb-1">Payment Method *</label>
                <select id="mo-pay" name="payment_method" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    @foreach($paymentMethods as $pk => $pv)
                        <option value="{{ $pk }}" @selected(old('payment_method', 'cod') === $pk)>{{ $pv['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="mo-trx" class="block text-xs font-bold uppercase text-slate-600 mb-1">TrxID (If any)</label>
                <input id="mo-trx" type="text" name="payment_trx_id" value="{{ old('payment_trx_id') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono">
            </div>
            <div>
                <label for="mo-status" class="block text-xs font-bold uppercase text-slate-600 mb-1">Initial Status *</label>
                <select id="mo-status" name="order_status" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    @foreach(\App\Support\BangladeshData::ORDER_STATUSES as $sk => $sl)
                        <option value="{{ $sk }}" @selected(old('order_status', 'confirmed') === $sk)>{{ $sl }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Order Line Items --}}
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-4 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-extrabold text-slate-900">Order Items *</h2>
                <button type="button" id="mo-add-item" class="rounded-lg bg-emerald-800 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">+ Add Item Row</button>
            </div>
            <div id="mo-items-list" class="space-y-2.5">
                <div class="mo-item-row grid grid-cols-1 sm:grid-cols-12 gap-2 items-center rounded-xl bg-white border border-slate-200 p-3">
                    <div class="sm:col-span-5">
                        <select name="items[0][product_id]" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                            @foreach($products as $prod)
                                <option value="{{ $prod->id }}">{{ $prod->name }} (@bdt($prod->price) &bull; Stock {{ $prod->stock }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-4">
                        <input type="text" name="items[0][variant]" placeholder="Variant (optional, e.g. Size: L)" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                    </div>
                    <div class="sm:col-span-2">
                        <input type="number" name="items[0][quantity]" value="1" min="1" max="50" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs text-center font-bold">
                    </div>
                    <div class="sm:col-span-1 text-right">
                        <button type="button" class="js-mo-remove rounded-lg bg-rose-50 px-2 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">✕</button>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <label for="mo-notes" class="block text-xs font-bold uppercase text-slate-600 mb-1">Admin Note (Optional)</label>
            <input id="mo-notes" type="text" name="admin_notes" value="{{ old('admin_notes') }}" placeholder="e.g., Facebook inbox order" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        </div>

        <button type="submit" class="rounded-2xl bg-emerald-800 px-7 py-3 text-sm font-extrabold text-white hover:bg-emerald-700 cursor-pointer">
            Create Order
        </button>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const districtThanas = @json($districtThanas);
        const distEl = document.getElementById('mo-district');
        const areaEl = document.getElementById('mo-area');

        function populateAreas(selected = '') {
            const list = districtThanas[distEl.value] || [];
            areaEl.innerHTML = '';
            const ph = document.createElement('option');
            ph.value = '';
            ph.textContent = `Select ${distEl.value} Thana / Area...`;
            areaEl.appendChild(ph);
            list.forEach((t) => {
                const o = document.createElement('option');
                o.value = t;
                o.textContent = t;
                if (t === selected) o.selected = true;
                areaEl.appendChild(o);
            });
        }
        distEl.addEventListener('change', () => populateAreas(''));
        populateAreas(@json(old('area', '')));

        document.getElementById('mo-customer')?.addEventListener('change', (e) => {
            const opt = e.target.selectedOptions[0];
            if (!opt || !opt.value) return;
            document.getElementById('mo-name').value = opt.dataset.name || '';
            document.getElementById('mo-phone').value = opt.dataset.phone || '';
            document.getElementById('mo-email').value = opt.dataset.email || '';
            document.getElementById('mo-address').value = opt.dataset.address || '';
            if (opt.dataset.district) {
                distEl.value = opt.dataset.district;
                populateAreas(opt.dataset.area || '');
            }
        });

        const listEl = document.getElementById('mo-items-list');
        let nextIdx = 1;
        document.getElementById('mo-add-item')?.addEventListener('click', () => {
            const first = listEl.querySelector('.mo-item-row');
            if (!first) return;
            const clone = first.cloneNode(true);
            clone.querySelectorAll('select, input').forEach((el) => {
                el.name = el.name.replace(/\[\d+\]/, `[${nextIdx}]`);
                if (el.tagName === 'INPUT') {
                    el.value = el.type === 'number' ? '1' : '';
                }
            });
            nextIdx += 1;
            listEl.appendChild(clone);
        });

        listEl.addEventListener('click', (e) => {
            const rm = e.target.closest('.js-mo-remove');
            if (rm && listEl.querySelectorAll('.mo-item-row').length > 1) {
                rm.closest('.mo-item-row')?.remove();
            }
        });
    });
    </script>
@endsection
