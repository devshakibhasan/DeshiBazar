@extends('layouts.store')

@section('title', 'DeshiBazar — Modern Bangladesh E-Commerce Store')

@section('content')
    {{-- Hero (dynamic slider + floating showcase cards) --}}
    @include('store.partials.hero')

    {{-- Trust & BD Payment Strip --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-7 relative z-10">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            @foreach([
                ['⚡', '24–48h Dhaka Delivery', '৳60 flat or free over ৳3,000'],
                ['💵', 'Cash on Delivery', 'Pay after inspecting at door'],
                ['📱', 'bKash & Nagad Ready', 'Instant mobile wallet checkout'],
                ['🔄', '7-Day Easy Return', 'Hassle-free exchange guarantee'],
            ] as [$icon, $title, $desc])
                <div class="reveal-card rounded-2xl border border-slate-200/90 bg-white p-4 shadow-md shadow-slate-900/5 flex items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-xl">{{ $icon }}</span>
                    <div>
                        <p class="text-sm font-bold text-slate-900">{{ $title }}</p>
                        <p class="text-xs text-slate-500">{{ $desc }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Categories Grid --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16">
        <div class="flex items-end justify-between gap-4">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-widest text-emerald-700">Browse By Department</p>
                <h2 class="mt-1 text-2xl sm:text-3xl font-black text-slate-900">{{ __('store.popular_categories') }}</h2>
            </div>
            <a href="{{ route('shop') }}" class="text-sm font-bold text-emerald-700 hover:text-emerald-900">View all →</a>
        </div>

        <div class="mt-6 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            @foreach($categories as $category)
                <a href="{{ route('shop', ['category' => $category->slug]) }}"
                   class="reveal-card group rounded-3xl border border-slate-200 bg-white p-5 text-center shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-emerald-400 hover:shadow-lg">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-3xl group-hover:scale-110 transition-transform">
                        {{ $category->icon }}
                    </div>
                    <h3 class="mt-3 text-sm font-bold text-slate-900 group-hover:text-emerald-700">{{ $category->name }}</h3>
                    <p class="mt-1 text-xs text-slate-500">{{ $category->products_count }} items</p>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Flash Deals with Live Countdown --}}
    @if($flashDeals->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-18">
            <div class="rounded-3xl bg-gradient-to-r from-amber-50 via-orange-50 to-emerald-50 border border-amber-200/80 p-6 sm:p-8">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-600 px-3 py-1 text-xs font-extrabold text-white">
                            🔥 FLASH DEALS
                        </span>
                        <h2 class="mt-2 text-2xl sm:text-3xl font-black text-slate-900">{{ __('store.flash_deals') }}</h2>
                    </div>
                    <div class="flex items-center gap-3 rounded-2xl bg-slate-900 px-5 py-3 text-white shadow-lg">
                        <span class="text-xs font-semibold uppercase tracking-wider text-amber-300">Ends In</span>
                        <span id="flash-countdown" class="font-mono text-lg font-extrabold text-white">08h : 42m : 00s</span>
                    </div>
                </div>

                <div class="mt-7 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach($flashDeals as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Featured Products --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-18">
        <div class="flex items-end justify-between gap-4">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-widest text-emerald-700">Best Sellers</p>
                <h2 class="mt-1 text-2xl sm:text-3xl font-black text-slate-900">{{ __('store.trending_title') }}</h2>
            </div>
            <a href="{{ route('shop', ['sort' => 'popular']) }}" class="text-sm font-bold text-emerald-700 hover:text-emerald-900">See popular →</a>
        </div>

        <div class="mt-7 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($featuredProducts as $product)
                @include('partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </section>

    {{-- Eid / Festival Promo Banner --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-18">
        <div class="reveal-card relative overflow-hidden rounded-3xl bg-gradient-to-r from-emerald-900 to-teal-800 p-8 sm:p-12 text-white shadow-xl">
            <div class="max-w-2xl space-y-4">
                <span class="inline-block rounded-full bg-amber-400 px-3 py-1 text-xs font-black text-emerald-950">FESTIVE OFFER</span>
                <h2 class="text-3xl sm:text-4xl font-black leading-tight">Save 20% Today with Code <span class="underline decoration-amber-400">EID20</span></h2>
                <p class="text-emerald-100/90 text-sm sm:text-base">
                    Valid on orders above ৳1,500 across Dhakai Jamdani, Panjabi, Savar Leather, and Tech accessories. Also try <strong class="text-amber-300">DHAKA100</strong> for flat ৳100 off!
                </p>
                <div class="pt-2">
                    <a href="{{ route('shop') }}" class="inline-flex items-center rounded-2xl bg-white px-6 py-3 text-sm font-extrabold text-emerald-950 hover:bg-amber-300 transition">
                        Shop With Promo Code →
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
