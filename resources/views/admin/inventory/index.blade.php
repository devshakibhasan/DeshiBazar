@extends('layouts.admin')

@section('title', 'Bulk Operations & Inventory — Admin')
@section('heading', 'Bulk Operations & Inventory Control')

@section('content')
    <div class="space-y-6">
        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-slate-500">Total Stock Units</p>
                <p class="mt-1.5 text-2xl font-black text-emerald-900">{{ number_format($stats['total_units']) }}</p>
            </div>
            <div class="rounded-3xl border border-amber-200 bg-amber-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-amber-800">Low Stock (&le; {{ $lowThreshold }})</p>
                <p class="mt-1.5 text-2xl font-black text-amber-900">{{ $stats['low_stock'] }}</p>
            </div>
            <div class="rounded-3xl border border-rose-200 bg-rose-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-rose-800">Out of Stock (0)</p>
                <p class="mt-1.5 text-2xl font-black text-rose-900">{{ $stats['out_of_stock'] }}</p>
            </div>
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-slate-500">Logged Adjustments</p>
                <p class="mt-1.5 text-2xl font-black text-slate-900">{{ $stats['adjustments'] }}</p>
            </div>
        </div>

        {{-- Rules & Bulk CSV Import / Export --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <form action="{{ route('admin.inventory.rules') }}" method="POST" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                @csrf
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Inventory Threshold &amp; Visibility Rules</h2>
                    <p class="text-xs text-slate-500">Configure low-stock alerts and automatically hide out-of-stock products on storefront pages.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                    <div>
                        <label for="inv-threshold" class="block text-xs font-bold uppercase text-slate-600 mb-1">Low-Stock Threshold</label>
                        <input id="inv-threshold" type="number" name="low_stock_threshold" min="1" max="500" value="{{ $lowThreshold }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white" required>
                    </div>
                    <label class="flex items-center gap-2.5 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-800 cursor-pointer mt-4 sm:mt-5">
                        <input type="checkbox" name="auto_hide_out_of_stock" value="1" @checked($autoHide) class="h-4 w-4 accent-emerald-700">
                        Auto-hide out-of-stock products
                    </label>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <button type="submit" class="rounded-xl bg-emerald-800 px-4 py-2 text-xs font-extrabold text-white hover:bg-emerald-900 cursor-pointer">
                        Save Inventory Rules
                    </button>
                    <a href="{{ route('admin.orders.index') }}" class="text-xs font-bold text-emerald-700 hover:underline">
                        Go to Bulk Order Status Update &rarr;
                    </a>
                </div>
            </form>

            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Bulk Product CSV Import &amp; Export</h2>
                        <p class="text-xs text-slate-500">Download current catalog CSV, edit prices/cost/stock in Excel, and re-upload by SKU.</p>
                    </div>
                    <a href="{{ route('admin.inventory.export') }}" class="rounded-xl border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-xs font-extrabold text-emerald-900 hover:bg-emerald-100">
                        ⬇️ Export Products CSV
                    </a>
                </div>

                <form action="{{ route('admin.inventory.import') }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3 pt-1">
                    @csrf
                    <input type="file" name="csv_file" accept=".csv,text/csv" required class="flex-1 min-w-[200px] rounded-xl border border-slate-300 px-3 py-2 text-xs bg-slate-50 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-800 file:px-3 file:py-1 file:text-xs file:font-bold file:text-white">
                    <button type="submit" class="rounded-xl bg-amber-500 px-4 py-2.5 text-xs font-extrabold text-emerald-950 hover:bg-amber-400 cursor-pointer">
                        ⬆️ Import &amp; Sync CSV
                    </button>
                </form>
                <p class="text-[11px] text-slate-500">Columns: <code class="font-mono bg-slate-100 px-1.5 py-0.5 rounded">sku, name, category_slug, price, cost_price, compare_price, stock, is_active, is_featured</code></p>
            </div>
        </div>

        {{-- Product Stock Control Table --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-extrabold text-slate-900">Quick Stock Adjustments</h2>
                <form action="{{ route('admin.inventory.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search product or SKU..." class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                    <select name="filter" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        <option value="">All Stock Levels</option>
                        <option value="low" @selected(request('filter') === 'low')>Low Stock (&le; {{ $lowThreshold }})</option>
                        <option value="out" @selected(request('filter') === 'out')>Out of Stock (0)</option>
                    </select>
                    <button type="submit" class="rounded-xl bg-slate-900 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-slate-800 cursor-pointer">Filter</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="py-2.5 text-left">SKU</th>
                            <th class="py-2.5 text-left">Product</th>
                            <th class="py-2.5 text-right">Stock</th>
                            <th class="py-2.5 text-left pl-4">Adjust Stock</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($products as $product)
                            <tr>
                                <td class="py-3 font-mono text-xs text-slate-600">{{ $product->sku }}</td>
                                <td class="py-3">
                                    <p class="font-bold text-slate-900">{{ $product->name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $product->category?->name ?? 'Uncategorized' }} &bull; @bdt($product->price)</p>
                                </td>
                                <td class="py-3 text-right">
                                    @if($product->stock <= 0)
                                        <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-black text-rose-800">0 (Out)</span>
                                    @elseif($product->stock <= $lowThreshold)
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-black text-amber-800">{{ $product->stock }} (Low)</span>
                                    @else
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-black text-emerald-800">{{ $product->stock }}</span>
                                    @endif
                                </td>
                                <td class="py-3 pl-4">
                                    <form action="{{ route('admin.inventory.adjust', $product) }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                                        @csrf
                                        <select name="mode" class="rounded-lg border border-slate-300 px-2 py-1 text-xs bg-white">
                                            <option value="add">Add / Subtract (+/-)</option>
                                            <option value="set">Set Exact</option>
                                        </select>
                                        <input type="number" name="quantity" value="5" class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-xs" required>
                                        <input type="text" name="reason" value="Manual Restock" placeholder="Reason" class="w-32 rounded-lg border border-slate-300 px-2 py-1 text-xs" required>
                                        <input type="text" name="reference" placeholder="Ref / PO#" class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                        <button type="submit" class="rounded-lg bg-emerald-800 px-3 py-1 text-xs font-bold text-white hover:bg-emerald-900 cursor-pointer">
                                            Apply
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>{{ $products->links() }}</div>
        </div>

        {{-- Inventory Adjustment Audit Log --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <h2 class="text-base font-extrabold text-slate-900">Inventory Adjustment Log</h2>
            @if($logs->isEmpty())
                <p class="text-sm text-slate-500">No inventory movements recorded yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="py-2 text-left">When</th>
                                <th class="py-2 text-left">Product</th>
                                <th class="py-2 text-right">Prev</th>
                                <th class="py-2 text-right">Change</th>
                                <th class="py-2 text-right">New</th>
                                <th class="py-2 text-left pl-4">Reason &amp; Ref</th>
                                <th class="py-2 text-left">By</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($logs as $log)
                                <tr>
                                    <td class="py-2 text-xs text-slate-500">{{ $log->created_at->format('d M Y, h:i A') }}</td>
                                    <td class="py-2 font-semibold text-slate-900">{{ $log->product?->name ?? 'Deleted Product' }}</td>
                                    <td class="py-2 text-right text-slate-600">{{ $log->previous_stock }}</td>
                                    <td class="py-2 text-right font-extrabold {{ $log->change_amount >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ $log->change_amount >= 0 ? '+'.$log->change_amount : $log->change_amount }}
                                    </td>
                                    <td class="py-2 text-right font-bold">{{ $log->new_stock }}</td>
                                    <td class="py-2 pl-4 text-xs text-slate-700">
                                        <span class="font-semibold">{{ $log->reason }}</span>
                                        @if($log->reference) <span class="text-slate-400">&bull; {{ $log->reference }}</span> @endif
                                    </td>
                                    <td class="py-2 text-xs text-slate-600">{{ $log->actor_name }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div>{{ $logs->links() }}</div>
            @endif
        </div>
    </div>
@endsection
