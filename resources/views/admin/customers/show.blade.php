@extends('layouts.admin')

@section('title', $customer->name . ' — Customer Profile')
@section('heading', 'Customer Profile: ' . $customer->name)

@section('content')
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.customers.index') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100">
            ← Back to Customers
        </a>
        <form action="{{ route('admin.customers.destroy', $customer) }}" method="POST" onsubmit="return confirm('Delete this customer?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="rounded-xl bg-rose-50 px-4 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                Delete Customer
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-3 text-sm">
            <h2 class="text-base font-extrabold text-slate-900">Contact &amp; Address</h2>
            <p><strong>Name:</strong> {{ $customer->name }}</p>
            <p><strong>Email:</strong> {{ $customer->email }}</p>
            <p><strong>Phone:</strong> {{ $customer->phone ?? '—' }}</p>
            <p><strong>Location:</strong> {{ $customer->area ? $customer->area . ', ' : '' }}{{ $customer->district ?? '—' }}, {{ $customer->division ?? '—' }}</p>
            <p><strong>Address:</strong> {{ $customer->address ?? '—' }}</p>
            <p><strong>Joined:</strong> {{ $customer->created_at->format('d M Y') }}</p>
        </div>

        <div class="lg:col-span-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-extrabold text-slate-900 mb-4">Orders ({{ $customer->orders->count() }})</h2>
            @if($customer->orders->isEmpty())
                <p class="text-sm text-slate-500">No orders placed by this customer yet.</p>
            @else
                <div class="table-wrapper" tabindex="0" role="region" aria-label="Customer Orders">
                    <table class="responsive-table text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                            <tr>
                                <th class="p-3">Order #</th>
                                <th class="p-3">Date</th>
                                <th class="p-3">Items</th>
                                <th class="p-3">Status</th>
                                <th class="p-3">Total</th>
                                <th class="p-3 text-right">View</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($customer->orders as $order)
                                <tr>
                                    <td data-label="Order #" class="p-3 font-mono font-bold text-emerald-800">{{ $order->order_number }}</td>
                                    <td data-label="Date" class="p-3">{{ $order->created_at->format('d M Y') }}</td>
                                    <td data-label="Items" class="p-3">{{ $order->items_count }}</td>
                                    <td data-label="Status" class="p-3 capitalize font-semibold">{{ $order->order_status }}</td>
                                    <td data-label="Total" class="p-3 font-bold">@bdt($order->total)</td>
                                    <td data-label="View" class="p-3 text-right">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="text-xs font-bold text-emerald-700 hover:underline">Inspect →</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Customer Wishlists (Full CRUD) --}}
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base font-extrabold text-slate-900">Saved Wishlist ({{ $customer->wishlists->count() }})</h2>
            <form action="{{ route('admin.customers.wishlists.store', $customer) }}" method="POST" class="flex flex-wrap gap-2">
                @csrf
                <select name="product_id" required class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                    <option value="">+ Add product to wishlist...</option>
                    @foreach($products as $prod)
                        <option value="{{ $prod->id }}">{{ $prod->name }} (@bdt($prod->price))</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-emerald-800 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">
                    Add
                </button>
            </form>
        </div>

        @if($customer->wishlists->isEmpty())
            <p class="text-sm text-slate-500">No items saved in this customer's wishlist.</p>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($customer->wishlists as $wish)
                    <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-3 text-xs">
                        <div class="min-w-0">
                            <p class="truncate font-bold text-slate-900">{{ $wish->product->name ?? 'Deleted product' }}</p>
                            @if($wish->product)
                                <p class="font-bold text-emerald-800">@bdt($wish->product->price)</p>
                            @endif
                        </div>
                        <form action="{{ route('admin.customers.wishlists.destroy', [$customer, $wish]) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1 font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Remove</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
