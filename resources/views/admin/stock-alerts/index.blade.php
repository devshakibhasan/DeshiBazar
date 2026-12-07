@extends('layouts.admin')

@section('title', 'Back-in-Stock Alerts — Admin')
@section('heading', 'Back-in-Stock Demand Alerts')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2 text-xs font-bold">
            <a href="{{ route('admin.stock-alerts.index') }}" class="rounded-xl px-4 py-2 {{ !request('status') ? 'bg-slate-900 text-white' : 'bg-white border border-slate-300 text-slate-700' }}">
                All Requests
            </a>
            <a href="{{ route('admin.stock-alerts.index', ['status' => 'pending']) }}" class="rounded-xl px-4 py-2 {{ request('status') === 'pending' ? 'bg-amber-500 text-emerald-950' : 'bg-white border border-slate-300 text-slate-700' }}">
                Pending ({{ $pendingCount }})
            </a>
            <a href="{{ route('admin.stock-alerts.index', ['status' => 'notified']) }}" class="rounded-xl px-4 py-2 {{ request('status') === 'notified' ? 'bg-emerald-800 text-white' : 'bg-white border border-slate-300 text-slate-700' }}">
                Notified
            </a>
        </div>

        <form action="{{ route('admin.stock-alerts.store') }}" method="POST" class="flex flex-wrap items-center gap-2 rounded-2xl border border-slate-200 bg-white p-2.5 shadow-2xs">
            @csrf
            <select name="product_id" required class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white max-w-52">
                <option value="">Select Product...</option>
                @foreach($products as $prod)
                    <option value="{{ $prod->id }}">{{ $prod->name }} ({{ $prod->stock }})</option>
                @endforeach
            </select>
            <input type="tel" name="phone" placeholder="017XXXXXXXX" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs w-32">
            <input type="email" name="email" placeholder="or Email" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs w-36">
            <button type="submit" class="rounded-xl bg-emerald-800 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">+ Add Alert</button>
        </form>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Stock Alerts Table">
            <table class="responsive-table text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                    <tr>
                        <th class="p-3">Product</th>
                        <th class="p-3">Customer Contact</th>
                        <th class="p-3">Current Stock</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Requested</th>
                        <th class="p-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($alerts as $alert)
                        <tr class="hover:bg-slate-50/70">
                            <td data-label="Product" class="p-3">
                                @if($alert->product)
                                    <a href="{{ route('admin.products.edit', $alert->product) }}" class="font-bold text-slate-900 hover:text-emerald-700">
                                        {{ $alert->product->name }}
                                    </a>
                                    <span class="block text-xs font-mono text-slate-400">{{ $alert->product->sku }}</span>
                                @else
                                    <span class="text-slate-400">Deleted product</span>
                                @endif
                            </td>
                            <td data-label="Customer Contact" class="p-3 text-xs space-y-1">
                                @if($alert->phone)
                                    <p class="font-mono font-bold text-emerald-800">{{ $alert->phone }}</p>
                                    <div class="flex gap-1.5">
                                        <a href="tel:{{ $alert->phone }}" class="rounded-md bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-800">📞 Call</a>
                                        <a href="https://wa.me/88{{ $alert->phone }}" target="_blank" rel="noopener noreferrer" class="rounded-md bg-green-50 border border-green-200 px-2 py-0.5 text-[10px] font-bold text-green-800">💬 WhatsApp</a>
                                    </div>
                                @endif
                                @if($alert->email)
                                    <p class="text-slate-600">{{ $alert->email }}</p>
                                @endif
                            </td>
                            <td data-label="Current Stock" class="p-3 font-bold {{ ($alert->product?->stock ?? 0) > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                {{ $alert->product?->stock ?? 0 }}
                            </td>
                            <td data-label="Status" class="p-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $alert->status === 'pending' ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ ucfirst($alert->status) }}
                                </span>
                            </td>
                            <td data-label="Requested" class="p-3 text-xs text-slate-500">
                                {{ $alert->created_at->diffForHumans() }}
                            </td>
                            <td data-label="Actions" class="p-3 text-right space-x-1.5">
                                @if($alert->status === 'pending')
                                    <form action="{{ route('admin.stock-alerts.notified', $alert) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg bg-emerald-800 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">
                                            Mark Notified
                                        </button>
                                    </form>
                                @endif
                                <form action="{{ route('admin.stock-alerts.destroy', $alert) }}" method="POST" class="inline" onsubmit="return confirm('Delete this alert?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-10 text-center text-slate-500">
                                No back-in-stock alerts yet. Out-of-stock products show a "Notify Me" form on the storefront.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $alerts->links() }}</div>
    </div>
@endsection
