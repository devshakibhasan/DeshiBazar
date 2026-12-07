@extends('layouts.admin')

@section('title', 'Orders — Admin')
@section('heading', 'Manage Orders')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <form action="{{ route('admin.orders.index') }}" method="GET" class="flex flex-wrap gap-3">
            <label for="ord-q" class="sr-only">Search orders</label>
            <input id="ord-q" type="search" name="q" value="{{ request('q') }}" placeholder="Order #, Phone, Name, Tracking..."
                class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
            <label for="ord-status" class="sr-only">Filter status</label>
            <select id="ord-status" name="status" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
                <option value="">All Statuses</option>
                @foreach($statuses as $k => $label)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-slate-900 px-5 py-2 text-xs font-bold text-white cursor-pointer">Filter</button>
            @if(request()->hasAny(['q', 'status']))
                <a href="{{ route('admin.orders.index') }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600">Reset</a>
            @endif
        </form>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.orders.create') }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-800 px-4 py-2 text-xs font-extrabold text-white hover:bg-emerald-700 transition">
                + Create Order
            </a>
            <a href="{{ route('admin.orders.export', request()->query()) }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-700 bg-emerald-50 px-4 py-2 text-xs font-extrabold text-emerald-800 hover:bg-emerald-100 transition">
                ⬇ Export CSV
            </a>
        </div>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
        <form id="bulk-orders-form" action="{{ route('admin.orders.bulk-status') }}" method="POST"
            class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
            @csrf
            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                <input id="bulk-select-all" type="checkbox" class="h-4 w-4 accent-emerald-700">
                Select All Visible
            </label>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="orders-bulk-labels-btn" class="rounded-xl border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">
                    🏷️ Print Labels
                </button>
                <label for="bulk-status-select" class="sr-only">Bulk order status</label>
                <select id="bulk-status-select" name="bulk_order_status" required class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold">
                    @foreach($statuses as $k => $label)
                        <option value="{{ $k }}">Set: {{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-emerald-800 px-4 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">
                    Apply to Selected
                </button>
            </div>
        </form>

        <div class="table-wrapper" tabindex="0" role="region" aria-label="Orders Table">
            <table class="responsive-table text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                    <tr>
                        <th class="p-3 w-8"><span class="sr-only">Select</span></th>
                        <th class="p-3">Order #</th>
                        <th class="p-3">Customer</th>
                        <th class="p-3">District</th>
                        <th class="p-3">Payment</th>
                        <th class="p-3">Courier</th>
                        <th class="p-3">Order Status</th>
                        <th class="p-3">Total</th>
                        <th class="p-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($orders as $order)
                        <tr>
                            <td data-label="Select" class="p-3">
                                <input type="checkbox" form="bulk-orders-form" name="order_ids[]" value="{{ $order->id }}"
                                    aria-label="Select order {{ $order->order_number }}"
                                    class="js-order-check h-4 w-4 accent-emerald-700">
                            </td>
                            <td data-label="Order #" class="p-3 font-mono font-bold text-emerald-800">
                                {{ $order->order_number }}
                                @if($order->isRisky())
                                    <span class="mt-1 inline-block rounded-full bg-rose-100 px-2 py-0.5 font-sans text-[10px] font-black text-rose-800 uppercase">🚨 {{ $order->risk_level }} risk</span>
                                @elseif($order->fraud_status === 'blocked')
                                    <span class="mt-1 inline-block rounded-full bg-slate-200 px-2 py-0.5 font-sans text-[10px] font-black text-slate-700 uppercase">⛔ Blocked</span>
                                @endif
                            </td>
                            <td data-label="Customer" class="p-3">
                                <span class="font-bold">{{ $order->customer_name }}</span>
                                <span class="block text-xs text-slate-400">{{ $order->customer_phone }}</span>
                            </td>
                            <td data-label="District" class="p-3">{{ $order->district }}</td>
                            <td data-label="Payment" class="p-3">
                                <span class="uppercase text-xs font-bold">{{ $order->payment_method }}</span>
                                <span class="block text-[11px] text-slate-500">{{ str_replace('_', ' ', $order->payment_status) }}</span>
                                @if($order->due_amount > 0)
                                    <span class="block text-[10px] font-bold text-amber-700">Due: @bdt($order->due_amount)</span>
                                @endif
                            </td>
                            <td data-label="Courier" class="p-3 text-xs">
                                @if($order->courier_name)
                                    <span class="font-bold text-slate-800">{{ $order->courier_name }}</span>
                                    @if($order->tracking_code)
                                        <span class="block font-mono text-[11px] text-emerald-700">{{ $order->tracking_code }}</span>
                                    @endif
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td data-label="Order Status" class="p-3">
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800 capitalize">{{ $order->order_status }}</span>
                            </td>
                            <td data-label="Total" class="p-3 font-extrabold">@bdt($order->total)</td>
                            <td data-label="Action" class="p-3 text-right space-x-1.5 whitespace-nowrap">
                                <a href="{{ route('admin.orders.show', $order) }}" class="rounded-lg bg-emerald-800 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">
                                    Inspect
                                </a>
                                <form action="{{ route('admin.orders.destroy', $order) }}" method="POST" class="inline" onsubmit="return confirm('Delete order {{ $order->order_number }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $orders->links() }}</div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const master = document.getElementById('bulk-select-all');
        const checks = document.querySelectorAll('.js-order-check');
        if (master && checks.length > 0) {
            master.addEventListener('change', () => {
                checks.forEach((cb) => {
                    cb.checked = master.checked;
                });
            });
        }
        document.getElementById('orders-bulk-labels-btn')?.addEventListener('click', () => {
            const ids = Array.from(checks).filter((c) => c.checked).map((c) => c.value);
            const base = @json(route('admin.shipping.labels'));
            window.open(ids.length > 0 ? `${base}?ids=${ids.join(',')}` : base, '_blank');
        });
    });
    </script>
@endsection
