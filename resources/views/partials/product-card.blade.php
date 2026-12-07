@php
    $discount = $product->discountPercent();
    $isSaved = in_array($product->id, $wishlistProductIds ?? [], true);
    $galleryUrls = $product->galleryUrls();
    $primaryImage = $galleryUrls[0];
    $hoverImage = $galleryUrls[1] ?? null;
@endphp
<article class="reveal-card group relative flex flex-col overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1.5 hover:shadow-xl hover:border-emerald-200">
    <div class="relative aspect-square overflow-hidden bg-slate-100">
        <a href="{{ route('product.show', $product->slug) }}" class="relative block h-full w-full">
            <img src="{{ $primaryImage }}" alt="{{ $product->name }}" loading="lazy"
                class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
            @if($hoverImage)
                <img src="{{ $hoverImage }}" alt="" loading="lazy" aria-hidden="true"
                    class="absolute inset-0 h-full w-full object-cover opacity-0 transition-opacity duration-500 group-hover:opacity-100">
            @endif
        </a>

        <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
            @if($product->badge)
                <span class="rounded-full bg-emerald-900/90 backdrop-blur px-2.5 py-1 text-[11px] font-bold text-white shadow-sm">
                    {{ $product->badge }}
                </span>
            @endif
            @if($discount)
                <span class="rounded-full bg-amber-400 px-2.5 py-1 text-[11px] font-extrabold text-emerald-950 shadow-sm">
                    -{{ $discount }}%
                </span>
            @endif
        </div>

        @if(count($galleryUrls) > 1)
            <span class="pointer-events-none absolute bottom-2.5 right-2.5 rounded-full bg-slate-900/75 backdrop-blur px-2.5 py-0.5 text-[10px] font-bold text-white">
                📷 {{ count($galleryUrls) }}
            </span>
        @endif

        <button type="button"
            class="js-wishlist-btn absolute top-3 right-3 flex h-9 w-9 items-center justify-center rounded-full bg-white/90 backdrop-blur shadow-sm transition hover:scale-110 {{ $isSaved ? 'text-rose-500' : 'text-slate-400' }}"
            data-url="{{ route('wishlist.toggle') }}"
            data-login-url="{{ route('login') }}"
            data-product-id="{{ $product->id }}"
            aria-label="Toggle wishlist for {{ $product->name }}"
            aria-pressed="{{ $isSaved ? 'true' : 'false' }}">
            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
            </svg>
        </button>
    </div>

    <div class="flex flex-1 flex-col p-4 sm:p-5">
        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">
            {{ $product->category->name ?? 'DeshiBazar' }}
        </span>
        <h3 class="mt-1 text-base font-bold text-slate-900 line-clamp-2 group-hover:text-emerald-800 transition-colors">
            <a href="{{ route('product.show', $product->slug) }}">{{ $product->name }}</a>
        </h3>

        <div class="mt-auto pt-4 flex items-end justify-between gap-2">
            <div>
                <div class="text-lg font-extrabold text-slate-900">@bdt($product->price)</div>
                @if($product->compare_price && $product->compare_price > $product->price)
                    <div class="text-xs text-slate-400 line-through">@bdt($product->compare_price)</div>
                @endif
            </div>

            <form action="{{ route('cart.add') }}" method="POST" class="js-add-to-cart">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" @disabled($product->stock < 1)
                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-800 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700 active:scale-95 disabled:opacity-40 cursor-pointer">
                    <span>{{ $product->stock > 0 ? 'Add To Cart' : 'Sold Out' }}</span>
                </button>
            </form>
        </div>
    </div>
</article>
