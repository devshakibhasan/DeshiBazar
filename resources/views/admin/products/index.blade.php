@extends('layouts.admin')

@section('title', 'Products — Admin')
@section('heading', 'Manage Products')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <search>
            <form action="{{ route('admin.products.index') }}" method="GET" class="flex gap-2">
                <label for="admin-prod-q" class="sr-only">Search products</label>
                <input id="admin-prod-q" type="search" name="q" value="{{ request('q') }}" placeholder="Search name or SKU..."
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white cursor-pointer">Search</button>
            </form>
        </search>
        <a href="{{ route('admin.products.create') }}" class="rounded-xl bg-emerald-800 px-5 py-2.5 text-sm font-bold text-white shadow hover:bg-emerald-700 transition">
            + Add New Product
        </a>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Products Table">
            <table class="responsive-table text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                    <tr>
                        <th class="p-3">Product</th>
                        <th class="p-3">Category</th>
                        <th class="p-3">Price</th>
                        <th class="p-3">Stock</th>
                        <th class="p-3">Status</th>
                        <th class="p-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($products as $product)
                        @php $photoCount = count($product->galleryUrls()); @endphp
                        <tr>
                            <td data-label="Product" class="p-3">
                                <div class="flex items-center gap-3">
                                    <div class="relative shrink-0">
                                        <img src="{{ $product->imageUrl() }}" alt="" class="h-11 w-11 rounded-xl object-cover border border-slate-200">
                                        @if($photoCount > 1)
                                            <span class="absolute -bottom-1 -right-1 rounded-full bg-emerald-800 px-1.5 py-0.5 text-[9px] font-bold text-white shadow">
                                                {{ $photoCount }}
                                            </span>
                                        @endif
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $product->name }}</p>
                                        <p class="text-xs font-mono text-slate-400">{{ $product->sku }} &bull; {{ $photoCount }} {{ Str::plural('photo', $photoCount) }}</p>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Category" class="p-3 text-slate-600">{{ $product->category->name ?? '—' }}</td>
                            <td data-label="Price" class="p-3 font-bold text-emerald-800">@bdt($product->price)</td>
                            <td data-label="Stock" class="p-3 font-bold {{ $product->stock <= 10 ? 'text-rose-600' : 'text-slate-700' }}">{{ $product->stock }}</td>
                            <td data-label="Status" class="p-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <form action="{{ route('admin.products.toggle-active', $product) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" title="Toggle Active Visibility"
                                            class="rounded-full px-2.5 py-1 text-xs font-bold transition cursor-pointer {{ $product->is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                            {{ $product->is_active ? 'Active' : 'Hidden' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.products.toggle-featured', $product) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" title="Toggle Featured Badge"
                                            class="rounded-full px-2 py-1 text-xs font-bold transition cursor-pointer {{ $product->is_featured ? 'bg-amber-100 text-amber-800 hover:bg-amber-200' : 'bg-slate-100 text-slate-400 hover:bg-slate-200' }}">
                                            {{ $product->is_featured ? '★ Featured' : '☆' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <td data-label="Actions" class="p-3 text-right space-x-2">
                                <a href="{{ route('admin.products.edit', $product) }}" class="inline-block rounded-lg border border-slate-300 px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100">Edit</a>
                                <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="inline" onsubmit="return confirm('Delete this product?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-rose-50 px-3 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $products->links() }}</div>
    </div>
@endsection
