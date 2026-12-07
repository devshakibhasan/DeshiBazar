<dialog class="CartDrawer" id="cart-drawer" aria-label="Shopping Cart Drawer"
    data-update-url="{{ route('cart.update') }}"
    data-remove-url="{{ route('cart.remove') }}">
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Your Cart</h2>
                <p class="text-xs text-slate-500">Free Dhaka delivery on orders over ৳3,000</p>
            </div>
            <button id="cart-drawer-close" type="button" aria-label="Close cart drawer"
                class="rounded-xl border border-slate-200 p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-900 transition cursor-pointer">
                ✕
            </button>
        </div>

        <div id="cart-drawer-items" class="flex-1 overflow-y-auto p-5 space-y-3">
            @forelse($cartSummary['items'] as $row)
                <div class="flex gap-3 rounded-2xl border border-slate-100 bg-slate-50/70 p-3">
                    <img src="{{ $row['product']->imageUrl() }}" alt="" class="h-18 w-18 shrink-0 rounded-xl object-cover bg-white border border-slate-200">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('product.show', $row['product']->slug) }}" class="block truncate text-sm font-semibold text-slate-900 hover:text-emerald-700">
                            {{ $row['product']->name }}
                        </a>
                        @if(!empty($row['variant']))
                            <span class="mt-0.5 inline-block rounded-md bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800">{{ $row['variant'] }}</span>
                        @endif
                        @if(!empty($row['custom_note']))
                            <p class="mt-0.5 truncate text-[10px] font-medium text-slate-500">Note: {{ $row['custom_note'] }}</p>
                        @endif
                        <p class="mt-0.5 text-xs font-medium text-emerald-700">@bdt($row['unit_price']) × {{ $row['quantity'] }}</p>
                        <div class="mt-2 flex items-center justify-between">
                            <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white">
                                <button type="button" data-cart-qty="{{ $row['cart_key'] }}" data-next="{{ $row['quantity'] - 1 }}" class="px-2.5 py-1 text-xs font-bold text-slate-600 hover:text-emerald-700" aria-label="Decrease quantity">−</button>
                                <span class="px-2 text-xs font-semibold">{{ $row['quantity'] }}</span>
                                <button type="button" data-cart-qty="{{ $row['cart_key'] }}" data-next="{{ $row['quantity'] + 1 }}" class="px-2.5 py-1 text-xs font-bold text-slate-600 hover:text-emerald-700" aria-label="Increase quantity">+</button>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-bold text-slate-900">@bdt($row['line_total'])</span>
                                <button type="button" data-cart-remove="{{ $row['cart_key'] }}" class="text-xs font-medium text-rose-600 hover:text-rose-800">Remove</button>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="flex flex-col items-center justify-center py-14 text-center">
                    <div class="mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-3xl">🛒</div>
                    <p class="font-semibold text-slate-800">Your DeshiBazar cart is empty</p>
                    <p class="mt-1 text-sm text-slate-500">Explore Jamdani, Gadgets, Organic Honey & more.</p>
                </div>
            @endforelse
        </div>

        <div class="border-t border-slate-200 bg-slate-50 p-5 space-y-3">
            <div class="flex items-center justify-between text-sm">
                <span class="font-medium text-slate-600">Subtotal</span>
                <span id="cart-drawer-subtotal" class="text-lg font-extrabold text-slate-900">@bdt($cartSummary['subtotal'])</span>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <a href="{{ route('cart.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-100 transition">
                    View Cart
                </a>
                <a href="{{ route('checkout.index') }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white shadow-md shadow-emerald-900/15 hover:bg-emerald-600 transition">
                    Checkout →
                </a>
            </div>
        </div>
    </div>
</dialog>
