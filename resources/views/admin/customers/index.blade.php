@extends('layouts.admin')

@section('title', 'Customers — Admin')
@section('heading', 'Customer Directory (Full CRUD)')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <search>
            <form action="{{ route('admin.customers.index') }}" method="GET" class="flex flex-wrap gap-2">
                <label for="cust-q" class="sr-only">Search customers</label>
                <input id="cust-q" type="search" name="q" value="{{ request('q') }}" placeholder="Name, email, or phone..."
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
                <label for="cust-div" class="sr-only">Filter division</label>
                <select id="cust-div" name="division" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    <option value="">All Divisions</option>
                    @foreach(array_keys($divisions) as $div)
                        <option value="{{ $div }}" @selected(request('division') === $div)>{{ $div }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white cursor-pointer">Filter</button>
                @if(request()->hasAny(['q', 'division']))
                    <a href="{{ route('admin.customers.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600">Reset</a>
                @endif
            </form>
        </search>

        <button type="button" id="open-create-customer" class="rounded-xl bg-emerald-800 px-5 py-2.5 text-sm font-bold text-white shadow hover:bg-emerald-700 transition cursor-pointer">
            + Add Customer
        </button>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Customers Table">
            <table class="responsive-table text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                    <tr>
                        <th class="p-3">Customer</th>
                        <th class="p-3">Phone</th>
                        <th class="p-3">Location</th>
                        <th class="p-3">Orders</th>
                        <th class="p-3">Total Spent</th>
                        <th class="p-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customers as $customer)
                        <tr class="hover:bg-slate-50/70">
                            <td data-label="Customer" class="p-3">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="font-bold text-slate-900 hover:text-emerald-700">{{ $customer->name }}</a>
                                <span class="block text-xs text-slate-400">{{ $customer->email }}</span>
                            </td>
                            <td data-label="Phone" class="p-3 font-mono text-xs">{{ $customer->phone ?? '—' }}</td>
                            <td data-label="Location" class="p-3">{{ $customer->area ? $customer->area . ', ' : '' }}{{ $customer->district ?? '—' }}</td>
                            <td data-label="Orders" class="p-3 font-bold">{{ $customer->orders_count }}</td>
                            <td data-label="Total Spent" class="p-3 font-extrabold text-emerald-800">@bdt($customer->total_spent ?? 0)</td>
                            <td data-label="Actions" class="p-3 text-right space-x-1.5">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="inline-block rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-200">View</a>
                                <button type="button"
                                    class="js-edit-customer rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer"
                                    data-action="{{ route('admin.customers.update', $customer) }}"
                                    data-name="{{ $customer->name }}"
                                    data-email="{{ $customer->email }}"
                                    data-phone="{{ $customer->phone }}"
                                    data-district="{{ $customer->district ?? 'Dhaka' }}"
                                    data-area="{{ $customer->area ?? '' }}"
                                    data-address="{{ $customer->address }}">
                                    Edit
                                </button>
                                <form action="{{ route('admin.customers.destroy', $customer) }}" method="POST" class="inline" onsubmit="return confirm('Delete customer {{ $customer->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-500">No customers found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $customers->links() }}</div>
    </div>

    {{-- Create Customer Modal --}}
    <dialog id="create-customer-modal" class="CrudModal" closedby="any" aria-labelledby="create-cust-title">
        <form action="{{ route('admin.customers.store') }}" method="POST" class="p-6 sm:p-7 space-y-4">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h1 id="create-cust-title" class="text-lg font-extrabold text-slate-900">Add New Customer</h1>
                <button type="button" onclick="this.closest('dialog').close()" aria-label="Close modal" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 cursor-pointer">✕</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="new-cu-name" class="block text-xs font-bold uppercase text-slate-600 mb-1">Full Name *</label>
                    <input id="new-cu-name" type="text" name="name" required autofocus class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="new-cu-phone" class="block text-xs font-bold uppercase text-slate-600 mb-1">Phone (BD) *</label>
                    <input id="new-cu-phone" type="tel" name="phone" placeholder="017XXXXXXXX" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="new-cu-email" class="block text-xs font-bold uppercase text-slate-600 mb-1">Email *</label>
                    <input id="new-cu-email" type="email" name="email" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="new-cu-pass" class="block text-xs font-bold uppercase text-slate-600 mb-1">Password (8+ chars) *</label>
                    <input id="new-cu-pass" type="password" name="password" minlength="8" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="new-cu-dist" class="block text-xs font-bold uppercase text-slate-600 mb-1">District *</label>
                    <select id="new-cu-dist" name="district" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                        @foreach($districts as $dist)
                            <option value="{{ $dist }}" @selected($dist === 'Dhaka')>{{ $dist }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="new-cu-area" class="block text-xs font-bold uppercase text-slate-600 mb-1">Thana / Area *</label>
                    <select id="new-cu-area" name="area" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white"></select>
                </div>
            </div>
            <div>
                <label for="new-cu-addr" class="block text-xs font-bold uppercase text-slate-600 mb-1">Address</label>
                <textarea id="new-cu-addr" name="address" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="this.closest('dialog').close()" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600 cursor-pointer">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2 text-xs font-extrabold text-white hover:bg-emerald-700 cursor-pointer">Create Customer</button>
            </div>
        </form>
    </dialog>

    {{-- Edit Customer Modal --}}
    <dialog id="edit-customer-modal" class="CrudModal" closedby="any" aria-labelledby="edit-cust-title">
        <form id="edit-customer-form" method="POST" class="p-6 sm:p-7 space-y-4">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h1 id="edit-cust-title" class="text-lg font-extrabold text-slate-900">Edit Customer</h1>
                <button type="button" onclick="this.closest('dialog').close()" aria-label="Close modal" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 cursor-pointer">✕</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="edit-cu-name" class="block text-xs font-bold uppercase text-slate-600 mb-1">Full Name *</label>
                    <input id="edit-cu-name" type="text" name="name" required autofocus class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="edit-cu-phone" class="block text-xs font-bold uppercase text-slate-600 mb-1">Phone (BD) *</label>
                    <input id="edit-cu-phone" type="tel" name="phone" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="edit-cu-email" class="block text-xs font-bold uppercase text-slate-600 mb-1">Email *</label>
                    <input id="edit-cu-email" type="email" name="email" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="edit-cu-pass" class="block text-xs font-bold uppercase text-slate-600 mb-1">New Password (Optional)</label>
                    <input id="edit-cu-pass" type="password" name="password" minlength="8" placeholder="Leave blank to keep" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="edit-cu-dist" class="block text-xs font-bold uppercase text-slate-600 mb-1">District *</label>
                    <select id="edit-cu-dist" name="district" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                        @foreach($districts as $dist)
                            <option value="{{ $dist }}">{{ $dist }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="edit-cu-area" class="block text-xs font-bold uppercase text-slate-600 mb-1">Thana / Area *</label>
                    <select id="edit-cu-area" name="area" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white"></select>
                </div>
            </div>
            <div>
                <label for="edit-cu-addr" class="block text-xs font-bold uppercase text-slate-600 mb-1">Address</label>
                <textarea id="edit-cu-addr" name="address" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="this.closest('dialog').close()" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600 cursor-pointer">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2 text-xs font-extrabold text-white hover:bg-emerald-700 cursor-pointer">Save Changes</button>
            </div>
        </form>
    </dialog>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const districtThanas = @json($districtThanas);

        function bindAreas(distEl, areaEl, selectedArea = '') {
            const list = districtThanas[distEl.value] || [];
            areaEl.innerHTML = '<option value="">Select Thana / Area...</option>';
            list.forEach((t) => {
                const opt = document.createElement('option');
                opt.value = t;
                opt.textContent = t;
                if (t === selectedArea) opt.selected = true;
                areaEl.appendChild(opt);
            });
        }

        const newDist = document.getElementById('new-cu-dist');
        const newArea = document.getElementById('new-cu-area');
        newDist.addEventListener('change', () => bindAreas(newDist, newArea));
        bindAreas(newDist, newArea);

        document.getElementById('open-create-customer').addEventListener('click', () => {
            document.getElementById('create-customer-modal').showModal();
        });

        const editModal = document.getElementById('edit-customer-modal');
        const editForm = document.getElementById('edit-customer-form');
        const editDist = document.getElementById('edit-cu-dist');
        const editArea = document.getElementById('edit-cu-area');
        editDist.addEventListener('change', () => bindAreas(editDist, editArea));

        document.querySelectorAll('.js-edit-customer').forEach((btn) => {
            btn.addEventListener('click', () => {
                editForm.action = btn.dataset.action;
                document.getElementById('edit-cu-name').value = btn.dataset.name || '';
                document.getElementById('edit-cu-phone').value = btn.dataset.phone || '';
                document.getElementById('edit-cu-email').value = btn.dataset.email || '';
                document.getElementById('edit-cu-pass').value = '';
                editDist.value = btn.dataset.district || 'Dhaka';
                bindAreas(editDist, editArea, btn.dataset.area || '');
                document.getElementById('edit-cu-addr').value = btn.dataset.address || '';
                editModal.showModal();
            });
        });
    });
    </script>
@endsection
