document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // 1. Shrinking Sticky Navbar Shadow on Scroll
    const header = document.getElementById('site-header');
    if (header) {
        const syncHeader = () => {
            if (window.scrollY > 24) {
                header.classList.add('shadow-lg', 'bg-white/95', 'py-2');
                header.classList.remove('py-3.5');
            } else {
                header.classList.remove('shadow-lg', 'bg-white/95', 'py-2');
                header.classList.add('py-3.5');
            }
        };
        window.addEventListener('scroll', syncHeader, { passive: true });
        syncHeader();
    }

    // 2. Announcement Bar Pause / Play (WCAG 2.2.2)
    const marqueeTrack = document.getElementById('marquee-track');
    const marqueeToggle = document.getElementById('marquee-toggle');
    if (marqueeTrack && marqueeToggle) {
        marqueeToggle.addEventListener('click', () => {
            const running = marqueeTrack.getAttribute('data-running') === 'true';
            marqueeTrack.setAttribute('data-running', running ? 'false' : 'true');
            marqueeToggle.textContent = running ? 'Play' : 'Pause';
            marqueeToggle.setAttribute('aria-label', running ? 'Resume announcements' : 'Pause announcements');
        });
    }

    // 3. Fallback Scroll Reveal for browsers without animation-timeline: view()
    if (
        !CSS.supports('(animation-timeline: view()) and (animation-range: entry)') &&
        window.matchMedia('(prefers-reduced-motion: no-preference)').matches
    ) {
        const revealObserver = new IntersectionObserver(
            (entries, obs) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    }
                }
            },
            { threshold: 0.08 }
        );

        document.querySelectorAll('.reveal-card').forEach((el) => revealObserver.observe(el));
    }

    // 4. Toast Notification Helper
    const toastHost = document.getElementById('toast-host');
    function showToast(message, type = 'success') {
        if (!toastHost || !message) return;
        const item = document.createElement('div');
        const colors =
            type === 'error'
                ? 'bg-rose-600 text-white border-rose-500'
                : 'bg-emerald-900 text-white border-emerald-700';
        item.className = `toast-enter pointer-events-auto flex items-center gap-3 rounded-xl border px-4 py-3 text-sm font-medium shadow-xl ${colors}`;
        item.setAttribute('role', 'status');
        item.innerHTML = `<span>${type === 'error' ? '⚠️' : '✅'}</span><span></span>`;
        item.querySelector('span:last-child').textContent = message;
        toastHost.appendChild(item);
        setTimeout(() => item.remove(), 3500);
    }

    // 5. Swipeable Mobile Navigation Drawer (<dialog>)
    const navDrawer = document.getElementById('mobile-drawer');
    const navOpenBtn = document.getElementById('mobile-drawer-open');
    const navCloseBtn = document.getElementById('mobile-drawer-close');
    if (navDrawer && navOpenBtn && navCloseBtn) {
        const navScroller = navDrawer.querySelector('.NavDrawer-scroller');
        const navSheet = navDrawer.querySelector('.NavDrawer-sheet');

        async function openNavDrawer() {
            navDrawer.showModal();
            if (!CSS.supports('scroll-initial-target', 'nearest')) {
                navScroller.scrollTo({ left: navScroller.offsetWidth, behavior: 'instant' });
                await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
            }
            navScroller.scrollTo({ left: 0, behavior: 'auto' });
        }

        function closeNavDrawer() {
            navScroller.scrollTo({ left: navScroller.offsetWidth, behavior: 'auto' });
        }

        if (!CSS.supports('animation-timeline: scroll()')) {
            navScroller.addEventListener('scroll', () => {
                const ratio = 1 - navScroller.scrollLeft / Math.max(1, navSheet.offsetWidth);
                navDrawer.style.setProperty('--drawer-backdrop', String(Math.max(0, Math.min(1, ratio))));
            });
        }

        const visibleThreshold = 1 / Math.max(1, window.innerWidth);
        const navObserver = new IntersectionObserver(
            (entries) => {
                const entry = entries.at(-1);
                if (!entry) return;
                if (entry.intersectionRatio < visibleThreshold && navDrawer.open) {
                    navDrawer.close();
                    navOpenBtn.setAttribute('aria-expanded', 'false');
                }
                if (entry.intersectionRatio === 1) {
                    navOpenBtn.setAttribute('aria-expanded', 'true');
                }
            },
            { root: navDrawer, threshold: [visibleThreshold, 1] }
        );
        navObserver.observe(navSheet);

        navOpenBtn.addEventListener('click', openNavDrawer);
        navCloseBtn.addEventListener('click', closeNavDrawer);
        navDrawer.addEventListener('click', (e) => {
            if (!navSheet.contains(e.target)) closeNavDrawer();
        });
        navDrawer.addEventListener('cancel', (e) => {
            if (e.cancelable) {
                e.preventDefault();
                closeNavDrawer();
            }
        });
    }

    // 6. Slide-over Cart Drawer (<dialog>) + Live AJAX Cart Operations
    const cartDrawer = document.getElementById('cart-drawer');
    const cartOpenBtn = document.getElementById('cart-drawer-open');
    const cartCloseBtn = document.getElementById('cart-drawer-close');
    const cartDrawerItems = document.getElementById('cart-drawer-items');
    const cartDrawerSubtotal = document.getElementById('cart-drawer-subtotal');
    const cartBadge = document.getElementById('cart-count-badge');

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function renderCartPayload(data) {
        if (cartBadge) {
            cartBadge.textContent = String(data.count ?? 0);
            cartBadge.classList.remove('badge-pop');
            void cartBadge.offsetWidth;
            cartBadge.classList.add('badge-pop');
        }
        if (cartDrawerSubtotal) {
            cartDrawerSubtotal.textContent = data.subtotal_formatted || '৳ 0';
        }
        if (!cartDrawerItems) return;

        if (!data.items || data.items.length === 0) {
            cartDrawerItems.innerHTML = `
                <div class="flex flex-col items-center justify-center py-14 text-center">
                    <div class="mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-3xl">🛒</div>
                    <p class="font-semibold text-slate-800">Your DeshiBazar cart is empty</p>
                    <p class="mt-1 text-sm text-slate-500">Explore Jamdani, Gadgets, Organic Honey & more.</p>
                </div>`;
            return;
        }

        cartDrawerItems.innerHTML = data.items
            .map((item) => {
                const key = escapeHtml(item.cart_key || item.id);
                const variantBadge = item.variant
                    ? `<span class="mt-0.5 inline-block rounded-md bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800">${escapeHtml(item.variant)}</span>`
                    : '';
                const customNoteLine = item.custom_note
                    ? `<p class="mt-0.5 truncate text-[10px] font-medium text-slate-500">Note: ${escapeHtml(item.custom_note)}</p>`
                    : '';

                return `
            <div class="flex gap-3 rounded-2xl border border-slate-100 bg-slate-50/70 p-3 transition hover:border-emerald-200">
                <img src="${escapeHtml(item.image)}" alt="" class="h-18 w-18 shrink-0 rounded-xl object-cover bg-white border border-slate-200">
                <div class="min-w-0 flex-1">
                    <a href="${escapeHtml(item.url)}" class="block truncate text-sm font-semibold text-slate-900 hover:text-emerald-700">${escapeHtml(item.name)}</a>
                    ${variantBadge}
                    ${customNoteLine}
                    <p class="mt-0.5 text-xs font-medium text-emerald-700">${escapeHtml(item.unit_price_formatted)} × ${Number(item.quantity)}</p>
                    <div class="mt-2 flex items-center justify-between">
                        <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white">
                            <button type="button" data-cart-qty="${key}" data-next="${Number(item.quantity) - 1}" class="px-2.5 py-1 text-xs font-bold text-slate-600 hover:text-emerald-700" aria-label="Decrease quantity">−</button>
                            <span class="px-2 text-xs font-semibold">${Number(item.quantity)}</span>
                            <button type="button" data-cart-qty="${key}" data-next="${Number(item.quantity) + 1}" class="px-2.5 py-1 text-xs font-bold text-slate-600 hover:text-emerald-700" aria-label="Increase quantity">+</button>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-bold text-slate-900">${escapeHtml(item.line_total_formatted)}</span>
                            <button type="button" data-cart-remove="${key}" class="text-xs font-medium text-rose-600 hover:text-rose-800" aria-label="Remove item">Remove</button>
                        </div>
                    </div>
                </div>
            </div>`;
            })
            .join('');
    }

    if (cartDrawer && cartOpenBtn && cartCloseBtn) {
        cartOpenBtn.addEventListener('click', async () => {
            cartDrawer.showModal();
            try {
                const res = await fetch(cartOpenBtn.dataset.drawerUrl, { headers: { Accept: 'application/json' } });
                if (res.ok) renderCartPayload(await res.json());
            } catch {
                // Silent fallback: initial SSR items remain visible
            }
        });
        cartCloseBtn.addEventListener('click', () => cartDrawer.close());
        cartDrawer.addEventListener('click', (e) => {
            if (e.target === cartDrawer) cartDrawer.close();
        });
    }

    // Intercept AJAX Add-to-Cart forms
    document.addEventListener('submit', async (e) => {
        const form = e.target;
        if (!form.matches('.js-add-to-cart')) return;
        const submitter = e.submitter;
        if (submitter && submitter.name === 'buy_now') return; // Allow normal Buy Now redirect to checkout

        e.preventDefault();
        const formData = new FormData(form);
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: formData,
            });
            const data = await res.json();
            if (!res.ok) {
                showToast(data.message || 'Could not add item.', 'error');
                return;
            }
            renderCartPayload(data);
            showToast(data.message || 'Added to cart!');
            if (cartDrawer && !cartDrawer.open) {
                cartDrawer.showModal();
            }
        } catch {
            form.submit();
        }
    });

    // Cart Drawer qty & remove clicks
    document.addEventListener('click', async (e) => {
        const qtyBtn = e.target.closest('[data-cart-qty]');
        if (qtyBtn && cartDrawer) {
            const cartKey = qtyBtn.getAttribute('data-cart-qty');
            const quantity = qtyBtn.getAttribute('data-next');
            const res = await fetch(cartDrawer.dataset.updateUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ cart_key: cartKey, quantity: Number(quantity) }),
            });
            if (res.ok) renderCartPayload(await res.json());
            return;
        }

        const removeBtn = e.target.closest('[data-cart-remove]');
        if (removeBtn && cartDrawer) {
            const cartKey = removeBtn.getAttribute('data-cart-remove');
            const res = await fetch(cartDrawer.dataset.removeUrl, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ cart_key: cartKey }),
            });
            if (res.ok) {
                renderCartPayload(await res.json());
                showToast('Item removed from cart.');
            }
        }
    });

    // 6b. Header Instant Search Autocomplete
    const headerSearchInput = document.getElementById('header-search');
    const headerSearchResults = document.getElementById('header-search-results');
    if (headerSearchInput && headerSearchResults) {
        let searchTimer = null;
        let searchAbort = null;

        const hideSearchResults = () => {
            headerSearchResults.classList.add('hidden');
            headerSearchInput.setAttribute('aria-expanded', 'false');
        };

        headerSearchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            const term = headerSearchInput.value.trim();
            if (term.length < 2) {
                headerSearchResults.innerHTML = '';
                hideSearchResults();
                return;
            }

            searchTimer = setTimeout(async () => {
                if (searchAbort) searchAbort.abort();
                searchAbort = new AbortController();
                const suggestUrl = headerSearchInput.dataset.suggestUrl;
                if (!suggestUrl) return;

                try {
                    const res = await fetch(`${suggestUrl}?q=${encodeURIComponent(term)}`, {
                        headers: { Accept: 'application/json' },
                        signal: searchAbort.signal,
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const items = data.items || [];

                    if (items.length === 0) {
                        headerSearchResults.innerHTML = `
                            <div class="px-4 py-4 text-center text-xs font-medium text-slate-500">
                                No matching products for "${escapeHtml(term)}". Press Enter to search all.
                            </div>`;
                    } else {
                        headerSearchResults.innerHTML = items
                            .map(
                                (item) => `
                            <a href="${escapeHtml(item.url)}" class="flex items-center gap-3 px-3.5 py-2.5 hover:bg-emerald-50/70 transition border-b border-slate-100 last:border-b-0">
                                <img src="${escapeHtml(item.image)}" alt="" class="h-11 w-11 shrink-0 rounded-xl object-cover border border-slate-200 bg-white">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-bold text-slate-900">${escapeHtml(item.name)}</p>
                                    <p class="text-[11px] text-slate-500">${escapeHtml(item.category)}</p>
                                </div>
                                <span class="shrink-0 text-xs font-extrabold text-emerald-700">${escapeHtml(item.price)}</span>
                            </a>`
                            )
                            .join('');
                    }
                    headerSearchResults.classList.remove('hidden');
                    headerSearchInput.setAttribute('aria-expanded', 'true');
                } catch {
                    // Ignore aborted or network errors during typing
                }
            }, 220);
        });

        headerSearchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                hideSearchResults();
            }
        });

        document.addEventListener('click', (e) => {
            if (!headerSearchResults.contains(e.target) && e.target !== headerSearchInput) {
                hideSearchResults();
            }
        });
    }

    // 7. AJAX Wishlist Toggle
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.js-wishlist-btn');
        if (!btn) return;
        e.preventDefault();
        try {
            const res = await fetch(btn.dataset.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ product_id: btn.dataset.productId }),
            });
            if (res.status === 401) {
                window.location.href = btn.dataset.loginUrl;
                return;
            }
            const data = await res.json();
            if (res.ok) {
                btn.setAttribute('aria-pressed', data.saved ? 'true' : 'false');
                btn.classList.toggle('text-rose-500', data.saved);
                btn.classList.toggle('text-slate-400', !data.saved);
                showToast(data.message);
            }
        } catch {
            showToast('Unable to update wishlist.', 'error');
        }
    });

    // 8. Flash Deal Live Countdown Timer
    const countdownEl = document.getElementById('flash-countdown');
    if (countdownEl) {
        const end = Date.now() + 8 * 60 * 60 * 1000 + 42 * 60 * 1000;
        const tick = () => {
            const diff = Math.max(0, end - Date.now());
            const h = String(Math.floor(diff / 3600000)).padStart(2, '0');
            const m = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
            const s = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
            countdownEl.textContent = `${h}h : ${m}m : ${s}s`;
        };
        tick();
        setInterval(tick, 1000);
    }

    // 9. Accessible Password Visibility Toggle
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.getAttribute('data-toggle-password'));
            if (!target) return;
            const isHidden = target.type === 'password';
            target.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            btn.textContent = isHidden ? 'Hide' : 'Show';
        });
    });

    // 10. Light-dismiss fallback for <dialog closedby="any">
    if (!('closedBy' in HTMLDialogElement.prototype)) {
        const outside = (e, dialog) => {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        for (const dialog of document.querySelectorAll('dialog[closedby="any"]')) {
            let pressedOutside = false;
            dialog.addEventListener('pointerdown', (e) => {
                pressedOutside = outside(e, dialog);
            });
            dialog.addEventListener('pointerup', (e) => {
                if (pressedOutside && outside(e, dialog)) dialog.close();
            });
        }
    }
});
