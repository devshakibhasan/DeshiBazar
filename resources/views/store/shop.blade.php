@extends('layouts.store')

@section('title', 'Shop All Products — DeshiBazar')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-slate-200 pb-6">
        <div>
            <p class="text-xs font-extrabold uppercase tracking-widest text-emerald-700">Bangladesh Catalog</p>
            <h1 class="mt-1 text-3xl font-black text-slate-900">Explore All Products</h1>
            <p class="mt-1 text-sm text-slate-500">Showing {{ $products->total() }} curated items ready for nationwide delivery</p>
        </div>
    </div>

    <div class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
        {{-- Filter Sidebar --}}
        <aside class="lg:col-span-3 space-y-6">
            <search>
                <form action="{{ route('shop') }}" method="GET" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm space-y-5">
                    <div>
                        <label for="shop-q" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Search</label>
                        <input id="shop-q" type="search" name="q" value="{{ request('q') }}" placeholder="Keyword or SKU..."
                            autocorrect="off" autocapitalize="none" spellcheck="false"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>

                    <div>
                        <label for="shop-cat" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Category</label>
                        <select id="shop-cat" name="category" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                            <option value="">All Categories</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->slug }}" @selected(request('category') === $cat->slug)>
                                    {{ $cat->name }} ({{ $cat->products_count }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="min-price" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Min (৳)</label>
                            <input id="min-price" type="number" name="min_price" value="{{ request('min_price') }}" min="0" placeholder="0"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="max-price" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Max (৳)</label>
                            <input id="max-price" type="number" name="max_price" value="{{ request('max_price') }}" min="0" placeholder="10000"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div>
                        <label for="shop-sort" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Sort By</label>
                        <select id="shop-sort" name="sort" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                            <option value="latest" @selected(request('sort', 'latest') === 'latest')>Latest Arrivals</option>
                            <option value="popular" @selected(request('sort') === 'popular')>Most Popular</option>
                            <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: Low to High</option>
                            <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: High to Low</option>
                        </select>
                    </div>

                    <div class="flex gap-2 pt-1">
                        <button type="submit" class="flex-1 rounded-xl bg-emerald-800 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-700 transition cursor-pointer">
                            Apply Filters
                        </button>
                        <a href="{{ route('shop') }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">
                            Reset
                        </a>
                    </div>
                </form>
            </search>
        </aside>

        {{-- Product Grid --}}
        <div class="lg:col-span-9">
            @if($products->isEmpty())
                <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-14 text-center">
                    <p class="text-3xl mb-3">🔍</p>
                    <h2 class="text-lg font-bold text-slate-900">No matching products found</h2>
                    <p class="mt-1 text-sm text-slate-500">Try clearing your filters or searching another keyword.</p>
                    <a href="{{ route('shop') }}" class="mt-4 inline-flex rounded-xl bg-emerald-800 px-5 py-2.5 text-sm font-bold text-white">View All Products</a>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                    @foreach($products as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>

                <div class="mt-10">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
