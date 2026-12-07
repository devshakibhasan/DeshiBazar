@extends('layouts.store')

@section('title', 'Shopping Cart — DeshiBazar')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" id="cart-page-root"
     data-update-url="{{ route('cart.update') }}"
     data-remove-url="{{ route('cart.remove') }}">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl font-black text-slate-900">Your Shopping Cart</h1>
        <a href="{{ route('shop') }}" class="text-sm font-bold text-emerald-700 hover:text-emerald-900">← Continue Shopping</a>
    </div>

    <div id="cart-empty-state" class="{{ $summary['items']->isEmpty() ? '' : 'hidden' }} mt-8 rounded-3xl border border-slate-200 bg-white p-14 text-center shadow-sm">
        <p class="text-4xl mb-3">🛒</p>
        <h2 class="text-xl font-bold text-slate-900">Your cart is currently empty</h2>
        <p class="mt-1 text-sm text-slate-500">Add Jamdani, Gadgets, Organic Honey, or Savar Leather items to begin checkout.</p>
        <a href="{{ route('shop') }}" class="mt-6 inline-flex rounded-2xl bg-emerald-800 px-6 py-3 text-sm font-bold text-white hover:bg-emerald-700 transition">
            Browse Catalog →
        </a>
    </div>

    @if($summary['items']->isNotEmpty())
        <div id="cart-filled-grid" class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-8 space-y-4" id="cart-items-list">
                @foreach($summary['items'] as $row)
                    @php
                        $p = $row['product'];
                        $cartKey = $row['cart_key'];
                        $rowDomId = md5($cartKey);
                    @endphp
                    <div class="js-cart-row flex flex-col sm:flex-row sm:items-center gap-4 rounded-3xl border border-slate-200 bg-white p-4 sm:p-5 shadow-sm transition-all duration-200"
                         data-cart-key="{{ $cartKey }}"
                         data-stock="{{ $p->stock }}">
                        <a href="{{ route('product.show', $p->slug) }}" class="shrink-0">
                            <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" class="h-24 w-24 rounded-2xl object-cover border border-slate-200 bg-slate-50">
                        </a>

                        <div class="flex-1 min-w-0">
                            <span class="text-xs font-bold uppercase text-emerald-700">{{ $p->category->name ?? 'Product' }}</span>
                            <a href="{{ route('product.show', $p->slug) }}" class="block text-base font-bold text-slate-900 hover:text-emerald-700">
                                {{ $p->name }}
                            </a>
                            @if(!empty($row['variant']))
                                <span class="mt-1 inline-block rounded-lg bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-xs font-bold text-emerald-800">
                                    {{ $row['variant'] }}
                                </span>
                            @endif
                            @if(!empty($row['custom_note']))
                                <p class="mt-1 text-xs font-medium text-slate-500">Note: {{ $row['custom_note'] }}</p>
                            @endif
                            <p class="mt-1 text-sm font-semibold text-slate-600">@bdt($row['unit_price']) each</p>
                            <p class="mt-0.5 text-xs text-slate-400">Available stock: {{ $p->stock }}</p>
                        </div>

                        <div class="flex items-center gap-3">
                            {{-- Auto-updating - / qty / + Stepper (no Update button required) --}}
                            <form action="{{ route('cart.update') }}" method="POST" class="inline-flex items-center rounded-xl border border-slate-300 bg-slate-50 p-1">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="cart_key" value="{{ $cartKey }}">
                                <button type="submit" name="quantity" value="{{ max(1, $row['quantity'] - 1) }}"
                                    data-step="-1"
                                    @disabled($row['quantity'] <= 1)
                                    aria-label="Decrease quantity of {{ $p->name }}"
                                    class="js-qty-step flex h-9 w-9 items-center justify-center rounded-lg bg-white text-base font-extrabold text-slate-700 shadow-xs hover:bg-emerald-800 hover:text-white disabled:opacity-40 disabled:hover:bg-white disabled:hover:text-slate-700 transition cursor-pointer">
                                    −
                                </button>
                                <label for="qty-{{ $rowDomId }}" class="sr-only">Quantity for {{ $p->name }}</label>
                                <input id="qty-{{ $rowDomId }}" type="number" min="1" max="{{ $p->stock }}"
                                    value="{{ $row['quantity'] }}"
                                    class="js-qty-input w-12 bg-transparent text-center text-sm font-extrabold text-slate-900 focus:outline-none">
                                <button type="submit" name="quantity" value="{{ min($p->stock, $row['quantity'] + 1) }}"
                                    data-step="1"
                                    @disabled($row['quantity'] >= $p->stock)
                                    aria-label="Increase quantity of {{ $p->name }}"
                                    class="js-qty-step flex h-9 w-9 items-center justify-center rounded-lg bg-white text-base font-extrabold text-slate-700 shadow-xs hover:bg-emerald-800 hover:text-white disabled:opacity-40 disabled:hover:bg-white disabled:hover:text-slate-700 transition cursor-pointer">
                                    +
                                </button>
                            </form>

                            <form action="{{ route('cart.remove') }}" method="POST" class="js-row-remove-form">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="cart_key" value="{{ $cartKey }}">
                                <button type="submit" aria-label="Remove {{ $p->name }}"
                                    class="rounded-xl bg-rose-50 px-3 py-2.5 text-xs font-bold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                    Remove
                                </button>
                            </form>
                        </div>

                        <div class="js-row-line-total text-right text-lg font-extrabold text-slate-900 sm:min-w-26">
                            @bdt($row['line_total'])
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="lg:col-span-4 space-y-5">
                {{-- Coupon Box --}}
                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                    <h2 class="text-base font-extrabold text-slate-900">Promo Code</h2>
                    @if($summary['coupon_code'])
                        <div class="flex items-center justify-between rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-sm">
                            <span class="font-bold text-emerald-800">🏷️ {{ $summary['coupon_code'] }} applied</span>
                            <form action="{{ route('cart.coupon.remove') }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-bold text-rose-600 hover:underline cursor-pointer">Remove</button>
                            </form>
                        </div>
                    @else
                        <form action="{{ route('cart.coupon.apply') }}" method="POST" class="flex gap-2">
                            @csrf
                            <label for="coupon-code" class="sr-only">Promo code</label>
                            <input id="coupon-code" type="text" name="code" placeholder="Try EID20 or DHAKA100" required
                                autocapitalize="characters" spellcheck="false"
                                class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase">
                            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-800 transition cursor-pointer">
                                Apply
                            </button>
                        </form>
                    @endif
                </div>

                {{-- Summary --}}
                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-extrabold text-slate-900">Order Summary</h2>
                        <span id="cart-sync-indicator" class="hidden text-[11px] font-bold text-emerald-700">Updating...</span>
                    </div>
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Subtotal (<span id="cart-page-count">{{ $summary['count'] }}</span> items)</dt>
                            <dd id="cart-page-subtotal" class="font-bold text-slate-900">@bdt($summary['subtotal'])</dd>
                        </div>
                        <div id="cart-discount-row" class="{{ $summary['discount'] > 0 ? '' : 'hidden' }} flex justify-between text-emerald-700">
                            <dt>Promo Discount</dt>
                            <dd id="cart-page-discount" class="font-bold">-@bdt($summary['discount'])</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Est. Dhaka Shipping</dt>
                            <dd id="cart-page-shipping" class="font-bold text-slate-900">{{ $summary['shipping'] > 0 ? \App\Support\BangladeshData::formatBdt($summary['shipping']) : 'FREE' }}</dd>
                        </div>
                        <div class="border-t border-slate-200 pt-3 flex justify-between text-base">
                            <dt class="font-extrabold text-slate-900">Estimated Total</dt>
                            <dd id="cart-page-total" class="text-xl font-black text-emerald-800">@bdt($summary['total'])</dd>
                        </div>
                    </dl>

                    <a href="{{ route('checkout.index') }}" class="block w-full rounded-2xl bg-emerald-800 py-3.5 text-center text-sm font-extrabold text-white shadow-lg shadow-emerald-900/20 hover:bg-emerald-700 transition">
                        Proceed to Checkout →
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('cart-page-root');
    if (!root) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const updateUrl = root.dataset.updateUrl;
    const removeUrl = root.dataset.removeUrl;

    const countEl = document.getElementById('cart-page-count');
    const subtotalEl = document.getElementById('cart-page-subtotal');
    const discountRow = document.getElementById('cart-discount-row');
    const discountEl = document.getElementById('cart-page-discount');
    const shippingEl = document.getElementById('cart-page-shipping');
    const totalEl = document.getElementById('cart-page-total');
    const syncEl = document.getElementById('cart-sync-indicator');
    const filledGrid = document.getElementById('cart-filled-grid');
    const emptyState = document.getElementById('cart-empty-state');
    const headerBadge = document.getElementById('cart-count-badge');
    const drawerSubtotal = document.getElementById('cart-drawer-subtotal');

    function syncCartPageUI(data) {
        if (headerBadge) {
            headerBadge.textContent = String(data.count ?? 0);
            headerBadge.classList.remove('badge-pop');
            void headerBadge.offsetWidth;
            headerBadge.classList.add('badge-pop');
        }
        if (drawerSubtotal) drawerSubtotal.textContent = data.subtotal_formatted || '৳ 0';

        if (!data.items || data.items.length === 0) {
            filledGrid?.classList.add('hidden');
            emptyState?.classList.remove('hidden');
            return;
        }

        if (countEl) countEl.textContent = String(data.count);
        if (subtotalEl) subtotalEl.textContent = data.subtotal_formatted;
        if (shippingEl) shippingEl.textContent = data.shipping_formatted;
        if (totalEl) totalEl.textContent = data.total_formatted;

        if (discountRow && discountEl) {
            if (data.discount > 0) {
                discountRow.classList.remove('hidden');
                discountEl.textContent = `-${data.discount_formatted}`;
            } else {
                discountRow.classList.add('hidden');
            }
        }

        const itemsMap = new Map(data.items.map((item) => [String(item.cart_key || item.id), item]));
        document.querySelectorAll('.js-cart-row').forEach((row) => {
            const key = row.dataset.cartKey;
            const item = itemsMap.get(key);
            if (!item) {
                row.remove();
                return;
            }
            const input = row.querySelector('.js-qty-input');
            const minusBtn = row.querySelector('[data-step="-1"]');
            const plusBtn = row.querySelector('[data-step="1"]');
            const lineTotalEl = row.querySelector('.js-row-line-total');

            if (input) input.value = String(item.quantity);
            if (minusBtn) {
                minusBtn.value = String(Math.max(1, item.quantity - 1));
                minusBtn.disabled = item.quantity <= 1;
            }
            if (plusBtn) {
                plusBtn.value = String(Math.min(item.stock, item.quantity + 1));
                plusBtn.disabled = item.quantity >= item.stock;
            }
            if (lineTotalEl) lineTotalEl.textContent = item.line_total_formatted;
        });
    }

    async function sendQtyUpdate(row, nextQty) {
        const cartKey = row.dataset.cartKey;
        const stock = Number(row.dataset.stock || 50);
        const clamped = Math.max(1, Math.min(stock, Number(nextQty) || 1));

        if (syncEl) syncEl.classList.remove('hidden');
        row.classList.add('opacity-75');

        try {
            const res = await fetch(updateUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ cart_key: cartKey, quantity: clamped }),
            });
            if (res.ok) {
                syncCartPageUI(await res.json());
            }
        } finally {
            row.classList.remove('opacity-75');
            if (syncEl) syncEl.classList.add('hidden');
        }
    }

    root.addEventListener('click', (e) => {
        const stepBtn = e.target.closest('.js-qty-step');
        if (!stepBtn) return;
        e.preventDefault();
        const row = stepBtn.closest('.js-cart-row');
        if (!row) return;
        const input = row.querySelector('.js-qty-input');
        const current = Number(input?.value || 1);
        const delta = Number(stepBtn.dataset.step || 0);
        sendQtyUpdate(row, current + delta);
    });

    root.addEventListener('change', (e) => {
        const input = e.target.closest('.js-qty-input');
        if (!input) return;
        const row = input.closest('.js-cart-row');
        if (row) sendQtyUpdate(row, input.value);
    });

    root.addEventListener('submit', async (e) => {
        const removeForm = e.target.closest('.js-row-remove-form');
        if (!removeForm) return;
        e.preventDefault();
        const row = removeForm.closest('.js-cart-row');
        const cartKey = row?.dataset.cartKey;
        if (!cartKey) return;

        row.classList.add('opacity-50', 'scale-95');
        const res = await fetch(removeUrl, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ cart_key: cartKey }),
        });
        if (res.ok) {
            syncCartPageUI(await res.json());
        }
    });
});
</script>
@endsection
