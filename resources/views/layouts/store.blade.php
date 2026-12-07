<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'DeshiBazar — Modern Bangladesh E-Commerce')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @php
        $gaId = ($storeSettings['ga_enabled'] ?? '0') === '1'
            ? preg_replace('/[^A-Za-z0-9-]/', '', (string) ($storeSettings['ga_measurement_id'] ?? ''))
            : '';
        $fbPixelId = ($storeSettings['fb_pixel_enabled'] ?? '0') === '1'
            ? preg_replace('/\D+/', '', (string) ($storeSettings['fb_pixel_id'] ?? ''))
            : '';
    @endphp
    @if($gaId !== '')
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', @json($gaId));
        </script>
    @endif
    @if($fbPixelId !== '')
        <script>
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
            n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
            n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
            t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}
            (window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', @json($fbPixelId));
            fbq('track', 'PageView');
        </script>
    @endif

    {{-- Account dropdown polish (respects reduced-motion) --}}
    <style>
        #account-menu-panel:not(.hidden) {
            animation: accountMenuIn 140ms cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes accountMenuIn {
            from { opacity: 0; transform: translateY(-6px) scale(0.97); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        @media (prefers-reduced-motion: reduce) {
            #account-menu-panel:not(.hidden) { animation: none; }
        }
        #account-menu-trigger[aria-expanded="true"] .account-chevron { transform: rotate(180deg); }
        .account-chevron { transition: transform 140ms ease; }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 selection:bg-emerald-200 selection:text-emerald-950">
    {{-- Accessible Announcement Bar with WCAG 2.2.2 Pause Control --}}
    <div class="bg-emerald-950 text-emerald-50 text-xs sm:text-sm py-2 px-4 border-b border-emerald-900">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
            <div class="overflow-hidden flex-1">
                <div id="marquee-track" data-running="true" class="marquee-track font-medium whitespace-nowrap">
                    <span>🚚 Same-Day Delivery in Dhaka Metro (৳60) &bull; Free over ৳3,000</span>
                    <span>💳 Cash on Delivery, bKash, Nagad & Cards Accepted Across 64 Districts</span>
                    <span>🎁 Use Code <strong class="text-amber-300">EID20</strong> for 20% Off Orders Above ৳1,500</span>
                    <span>🚚 Same-Day Delivery in Dhaka Metro (৳60) &bull; Free over ৳3,000</span>
                    <span>💳 Cash on Delivery, bKash, Nagad & Cards Accepted Across 64 Districts</span>
                    <span>🎁 Use Code <strong class="text-amber-300">EID20</strong> for 20% Off Orders Above ৳1,500</span>
                </div>
            </div>
            <button id="marquee-toggle" type="button" aria-label="Pause announcements"
                class="shrink-0 rounded-md border border-emerald-700 bg-emerald-900/70 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-100 hover:bg-emerald-800 transition">
                Pause
            </button>
        </div>
    </div>

    {{-- Sticky Shrinking Header --}}
    <header id="site-header" class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/85 backdrop-blur-xl transition-all duration-300 py-3.5">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <button id="mobile-drawer-open" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="mobile-drawer"
                    class="lg:hidden inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                    <div>
                        <span class="block text-lg font-extrabold tracking-tight text-slate-900 leading-none">Deshi<span class="text-emerald-700">Bazar</span></span>
                        <span class="block text-[10px] font-semibold uppercase tracking-widest text-amber-600">Bangladesh</span>
                    </div>
                </a>
            </div>

            <nav class="hidden lg:flex items-center gap-6 text-sm font-semibold text-slate-600" aria-label="Main Navigation">
                <a href="{{ route('home') }}" class="hover:text-emerald-700 transition {{ request()->routeIs('home') ? 'text-emerald-700' : '' }}">{{ __('store.home') }}</a>
                <a href="{{ route('shop') }}" class="hover:text-emerald-700 transition {{ request()->routeIs('shop') ? 'text-emerald-700' : '' }}">{{ __('store.all_products') }}</a>
                @foreach($navCategories->take(3) as $cat)
                    <a href="{{ route('shop', ['category' => $cat->slug]) }}" class="hover:text-emerald-700 transition">{{ $cat->name }}</a>
                @endforeach
                <a href="{{ route('order.track') }}" class="hover:text-emerald-700 transition {{ request()->routeIs('order.track') ? 'text-emerald-700' : '' }}">{{ __('store.track_order') }}</a>
            </nav>

            <div class="flex items-center gap-2.5">
                <search class="hidden md:block relative">
                    <form action="{{ route('shop') }}" method="GET" class="relative" autocomplete="off">
                        <label for="header-search" class="sr-only">Search products</label>
                        <input id="header-search" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('store.search_placeholder') }}"
                            data-suggest-url="{{ route('search.suggestions') }}"
                            aria-expanded="false" aria-controls="header-search-results"
                            autocorrect="off" autocapitalize="none" spellcheck="false"
                            class="w-56 lg:w-64 rounded-full border border-slate-200 bg-slate-100/80 pl-4 pr-10 py-2 text-sm focus:bg-white focus:border-emerald-600 transition">
                        <button type="submit" aria-label="Submit search" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-emerald-700">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z"/>
                            </svg>
                        </button>
                    </form>
                    <div id="header-search-results" class="hidden absolute right-0 mt-2 w-80 rounded-2xl border border-slate-200 bg-white shadow-2xl overflow-hidden z-50"></div>
                </search>

                @auth
                    {{-- ============ ACCOUNT DROPDOWN ============ --}}
                    <div class="relative" id="account-menu">
                        <button id="account-menu-trigger" type="button"
                            aria-haspopup="true" aria-expanded="false" aria-controls="account-menu-panel"
                            aria-label="Open account menu for {{ auth()->user()->name }}"
                            class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white pl-1.5 pr-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:border-emerald-600 hover:text-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 transition">

                            @if(!empty(auth()->user()->avatar_url))
                                <img src="{{ auth()->user()->avatar_url }}" alt=""
                                     class="h-7 w-7 rounded-full object-cover ring-2 ring-emerald-600/20">
                            @else
                                <span aria-hidden="true"
                                    class="flex h-7 w-7 items-center justify-center rounded-full bg-gradient-to-br from-emerald-800 to-emerald-500 text-[11px] font-extrabold text-white ring-2 ring-emerald-600/20">
                                    {{ Str::upper(Str::substr(auth()->user()->name ?? 'U', 0, 1)) }}
                                </span>
                            @endif

                            <span class="hidden sm:inline max-w-[7.5rem] truncate">{{ Str::words(auth()->user()->name, 1, '') }}</span>

                            <svg class="account-chevron h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>

                        {{-- Dropdown panel --}}
                        <div id="account-menu-panel" role="menu" aria-labelledby="account-menu-trigger"
                            class="hidden absolute right-0 mt-2 w-72 origin-top-right overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/10 z-50">

                            {{-- Identity block --}}
                            <div class="border-b border-slate-100 bg-gradient-to-br from-emerald-50 to-white px-4 py-3.5" role="none">
                                <div class="flex items-center gap-3">
                                    @if(!empty(auth()->user()->avatar_url))
                                        <img src="{{ auth()->user()->avatar_url }}" alt="" class="h-10 w-10 rounded-full object-cover ring-2 ring-white shadow">
                                    @else
                                        <span aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-emerald-800 to-emerald-500 text-sm font-extrabold text-white shadow">
                                            {{ Str::upper(Str::substr(auth()->user()->name ?? 'U', 0, 1)) }}
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-slate-900">{{ auth()->user()->name }}</p>
                                        @if(!empty(auth()->user()->email))
                                            <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                                        @elseif(!empty(auth()->user()->phone))
                                            <p class="truncate text-xs text-slate-500">{{ auth()->user()->phone }}</p>
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    @if(auth()->user()->isAdmin())
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide text-amber-800">
                                            ⚡ Administrator
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide text-emerald-800">
                                            ✓ Verified Customer
                                        </span>
                                    @endif
                                    @if(!empty(auth()->user()->phone_verified_at))
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">
                                            📱 {{ auth()->user()->phone }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Shopping group --}}
                            <div class="py-1.5" role="none">
                                <p class="px-4 pt-1 pb-1 text-[10px] font-extrabold uppercase tracking-widest text-slate-400" role="none">Shopping</p>

                                <a role="menuitem" tabindex="-1" href="{{ route('account.index') }}"
                                    class="group flex items-center gap-3 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 focus:bg-emerald-50 focus:text-emerald-800 focus:outline-none">
                                    <svg class="h-4 w-4 shrink-0 text-slate-400 group-hover:text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0"/>
                                    </svg>
                                    <span class="flex-1">My Account</span>
                                </a>

                                <a role="menuitem" tabindex="-1" href="{{ route('account.index') }}#orders"
                                    class="group flex items-center gap-3 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 focus:bg-emerald-50 focus:text-emerald-800 focus:outline-none">
                                    <svg class="h-4 w-4 shrink-0 text-slate-400 group-hover:text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12A1.125 1.125 0 0 1 19.75 21H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 6.75h12.974c.576 0 1.059.435 1.119 1.007Z"/>
                                    </svg>
                                    <span class="flex-1">My Orders</span>
                                    <span class="rounded-full bg-slate-100 px-1.5 py-0.5 text-[10px] font-extrabold text-slate-500">Track</span>
                                </a>

                                <a role="menuitem" tabindex="-1" href="{{ route('account.index') }}#wishlist"
                                    class="group flex items-center gap-3 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 focus:bg-emerald-50 focus:text-emerald-800 focus:outline-none">
                                    <svg class="h-4 w-4 shrink-0 text-slate-400 group-hover:text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/>
                                    </svg>
                                    <span class="flex-1">Wishlist</span>
                                </a>

                                <a role="menuitem" tabindex="-1" href="{{ route('cart.index') }}"
                                    class="group flex items-center gap-3 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 focus:bg-emerald-50 focus:text-emerald-800 focus:outline-none">
                                    <svg class="h-4 w-4 shrink-0 text-slate-400 group-hover:text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z"/>
                                    </svg>
                                    <span class="flex-1">Shopping Cart</span>
                                    <span class="rounded-full bg-emerald-700 px-1.5 py-0.5 text-[10px] font-extrabold text-white">{{ $cartSummary['count'] }}</span>
                                </a>

                                <a role="menuitem" tabindex="-1" href="{{ route('order.track') }}"
                                    class="group flex items-center gap-3 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 focus:bg-emerald-50 focus:text-emerald-800 focus:outline-none">
                                    <svg class="h-4 w-4 shrink-0 text-slate-400 group-hover:text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/>
                                    </svg>
                                    <span class="flex-1">Track an Order</span>
                                </a>
                            </div>

                            {{-- Settings group --}}
                            <div class="border-t border-slate-100 py-1.5" role="none">
                                <p class="px-4 pt-1 pb-1 text-[10px] font-extrabold uppercase tracking-widest text-slate-400" role="none">Settings</p>

                                <a role="menuitem" tabindex="-1" href="{{ route('account.index') }}#profile"
                                    class="group flex items-center gap-3 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 focus:bg-emerald-50 focus:text-emerald-800 focus:outline-none">
                                    <svg class="h-4 w-4 shrink-0 text-slate-400 group-hover:text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                    </svg>
                                    <span class="flex-1">Profile Details</span>
                                </a>

                                <a role="menuitem" tabindex="-1" href="{{ route('account.index') }}#password"
                                    class="group flex items-center gap-3 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 focus:bg-emerald-50 focus:text-emerald-800 focus:outline-none">
                                    <svg class="h-4 w-4 shrink-0 text-slate-400 group-hover:text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/>
                                    </svg>
                                    <span class="flex-1">Change Password</span>
                                </a>

                                @if(auth()->user()->isAdmin())
                                    <a role="menuitem" tabindex="-1" href="{{ route('admin.dashboard') }}"
                                        class="group flex items-center gap-3 px-4 py-2 text-sm font-extrabold text-amber-800 hover:bg-amber-50 focus:bg-amber-50 focus:outline-none">
                                        <svg class="h-4 w-4 shrink-0 text-amber-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m3.75 13.5 10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z"/>
                                        </svg>
                                        <span class="flex-1">Admin Dashboard</span>
                                        <span class="rounded-md bg-amber-200 px-1.5 py-0.5 text-[10px] font-extrabold text-amber-900">PRO</span>
                                    </a>
                                @endif
                            </div>

                            {{-- Sign out --}}
                            <div class="border-t border-slate-100 p-1.5" role="none">
                                <form method="POST" action="{{ route('logout') }}" role="none">
                                    @csrf
                                    <button type="submit" role="menuitem" tabindex="-1"
                                        class="flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-sm font-bold text-rose-600 hover:bg-rose-50 focus:bg-rose-50 focus:outline-none">
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/>
                                        </svg>
                                        <span class="flex-1 text-left">Sign Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    {{-- ============ /ACCOUNT DROPDOWN ============ --}}
                @else
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('login') }}"
                            class="inline-flex items-center rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:border-emerald-600 hover:text-emerald-700 transition">
                            {{ __('store.sign_in') }}
                        </a>
                        <a href="{{ route('register') }}"
                            class="hidden sm:inline-flex items-center rounded-full bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800 transition">
                            Register
                        </a>
                    </div>
                @endauth

                <button id="cart-drawer-open" type="button" data-drawer-url="{{ route('cart.drawer') }}" aria-label="Open shopping cart"
                    class="relative inline-flex items-center gap-2 rounded-full bg-emerald-800 px-4 py-2 text-xs font-bold text-white shadow-md shadow-emerald-900/20 hover:bg-emerald-700 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13 5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm-8 2a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z"/>
                    </svg>
                    <span class="hidden sm:inline">{{ __('store.cart') }}</span>
                    <span id="cart-count-badge" class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 text-[11px] font-extrabold text-emerald-950">
                        {{ $cartSummary['count'] }}
                    </span>
                </button>
            </div>
        </div>
    </header>

    {{-- Swipeable Mobile Navigation Drawer (<dialog>) --}}
    <dialog class="NavDrawer" id="mobile-drawer" aria-label="Mobile Navigation Drawer">
        <div class="NavDrawer-scroller">
            <nav class="NavDrawer-sheet p-5">
                <div class="flex items-center justify-between border-b border-emerald-800 pb-4">
                    <span class="text-lg font-extrabold text-white">Deshi<span class="text-amber-400">Bazar</span></span>
                    <button id="mobile-drawer-close" type="button" autofocus aria-label="Close menu"
                        class="rounded-lg bg-emerald-900 p-2 text-emerald-100 hover:bg-emerald-800">
                        ✕
                    </button>
                </div>
                <div class="mt-5 space-y-3 text-sm font-medium">
                    <search>
                        <form action="{{ route('shop') }}" method="GET" class="flex gap-2">
                            <label for="mobile-search" class="sr-only">Search products</label>
                            <input id="mobile-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search products..."
                                class="w-full rounded-xl border border-emerald-700 bg-emerald-900/70 px-3 py-2 text-sm text-white placeholder:text-emerald-300/70">
                            <button type="submit" aria-label="Search" class="rounded-xl bg-amber-400 px-3 py-2 text-xs font-extrabold text-emerald-950">Go</button>
                        </form>
                    </search>
                    <div class="grid grid-cols-2 gap-2 pb-1">
                        <a href="{{ route('lang.switch', 'en') }}" class="rounded-xl px-3 py-2 text-center text-xs font-extrabold {{ app()->getLocale() === 'en' ? 'bg-amber-400 text-emerald-950' : 'bg-emerald-900 text-emerald-100' }}">English (EN)</a>
                        <a href="{{ route('lang.switch', 'bn') }}" class="rounded-xl px-3 py-2 text-center text-xs font-extrabold {{ app()->getLocale() === 'bn' ? 'bg-amber-400 text-emerald-950' : 'bg-emerald-900 text-emerald-100' }}">বাংলা (BN)</a>
                    </div>
                    <a href="{{ route('home') }}" class="block rounded-xl px-3 py-2.5 hover:bg-emerald-900">🏠 {{ __('store.home') }}</a>
                    <a href="{{ route('shop') }}" class="block rounded-xl px-3 py-2.5 hover:bg-emerald-900">🛍️ {{ __('store.all_products') }}</a>
                    @foreach($navCategories as $cat)
                        <a href="{{ route('shop', ['category' => $cat->slug]) }}" class="block rounded-xl px-3 py-2.5 hover:bg-emerald-900">
                            {{ $cat->icon }} {{ $cat->name }}
                        </a>
                    @endforeach
                    <a href="{{ route('order.track') }}" class="block rounded-xl px-3 py-2.5 hover:bg-emerald-900">📦 {{ __('store.track_order') }}</a>
                    <a href="{{ route('cart.index') }}" class="block rounded-xl px-3 py-2.5 hover:bg-emerald-900">🛒 View Full Cart</a>

                    @auth
                        {{-- Mobile account section (mirrors the header dropdown) --}}
                        <div class="rounded-2xl border border-emerald-800 bg-emerald-900/70 p-3">
                            <div class="flex items-center gap-3 border-b border-emerald-800 pb-3">
                                <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-400 text-sm font-extrabold text-emerald-950">
                                    {{ Str::upper(Str::substr(auth()->user()->name ?? 'U', 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-white">{{ auth()->user()->name }}</p>
                                    <p class="truncate text-[11px] text-emerald-300/80">{{ auth()->user()->email }}</p>
                                </div>
                            </div>
                            <div class="mt-2 space-y-0.5 text-sm">
                                <a href="{{ route('account.index') }}" class="block rounded-lg px-2 py-2 hover:bg-emerald-800">👤 My Account</a>
                                <a href="{{ route('account.index') }}#orders" class="block rounded-lg px-2 py-2 hover:bg-emerald-800">📋 My Orders</a>
                                <a href="{{ route('account.index') }}#wishlist" class="block rounded-lg px-2 py-2 hover:bg-emerald-800">❤️ Wishlist</a>
                                <a href="{{ route('account.index') }}#profile" class="block rounded-lg px-2 py-2 hover:bg-emerald-800">⚙️ Profile Details</a>
                                <a href="{{ route('account.index') }}#password" class="block rounded-lg px-2 py-2 hover:bg-emerald-800">🔒 Change Password</a>
                                @if(auth()->user()->isAdmin())
                                    <a href="{{ route('admin.dashboard') }}" class="block rounded-lg bg-amber-500/20 px-2 py-2 font-bold text-amber-300">⚡ Admin Dashboard</a>
                                @endif
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full rounded-lg px-2 py-2 text-left font-bold text-rose-300 hover:bg-rose-500/20">🚪 Sign Out</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="block rounded-xl bg-emerald-700 px-3 py-2.5 text-center font-bold">Sign In / Register</a>
                    @endauth
                </div>
            </nav>
        </div>
    </dialog>

    {{-- Slide-over Cart Drawer --}}
    @include('partials.cart-drawer')

    {{-- Session Flash Messages --}}
    @if(session('success') || session('error'))
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4">
            @if(session('success'))
                <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 flex items-center justify-between">
                    <span>✅ {{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900 flex items-center justify-between">
                    <span>⚠️ {{ session('error') }}</span>
                </div>
            @endif
        </div>
    @endif

    <main class="flex-1 page-fade">
        @yield('content')
    </main>

    {{-- Toast Host --}}
    <div id="toast-host" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none max-w-sm"></div>

    {{-- Footer --}}
    <footer class="mt-20 bg-emerald-950 text-emerald-100 border-t border-emerald-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 grid grid-cols-1 md:grid-cols-4 gap-10">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-700 text-white font-black">দে</span>
                    <span class="text-xl font-extrabold text-white">{{ $storeSettings['store_name'] ?? 'DeshiBazar' }}</span>
                </div>
                <p class="mt-4 text-sm text-emerald-200/80 leading-relaxed">
                    {{ $storeSettings['store_tagline'] ?? "Bangladesh's modern curated marketplace for authentic Dhakai crafts, smart electronics, organic food, and Savar leatherware." }}
                </p>
                <p class="mt-3 text-xs text-emerald-300/80">📍 {{ $storeSettings['store_address'] ?? 'House 24, Road 11, Banani, Dhaka 1213' }}</p>
                <p class="text-xs text-emerald-300/80">📞 Hotline: {{ $storeSettings['support_phone'] ?? '+880 1711-000888' }}</p>
                @if(!empty($storeSettings['support_email']))
                    <p class="text-xs text-emerald-300/80">✉️ {{ $storeSettings['support_email'] }}</p>
                @endif
                <div class="mt-3 flex flex-wrap gap-2 text-xs font-bold">
                    @if(!empty($storeSettings['whatsapp_number']))
                        <a href="https://wa.me/{{ preg_replace('/\D+/', '', (string) $storeSettings['whatsapp_number']) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-emerald-800 px-2.5 py-1 text-emerald-100 hover:bg-emerald-700">WhatsApp</a>
                    @endif
                    @if(!empty($storeSettings['facebook_url']))
                        <a href="{{ $storeSettings['facebook_url'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-emerald-800 px-2.5 py-1 text-emerald-100 hover:bg-emerald-700">Facebook</a>
                    @endif
                    @if(!empty($storeSettings['instagram_url']))
                        <a href="{{ $storeSettings['instagram_url'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-emerald-800 px-2.5 py-1 text-emerald-100 hover:bg-emerald-700">Instagram</a>
                    @endif
                </div>
            </div>

            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-white">Shop Categories</h3>
                <ul class="mt-4 space-y-2.5 text-sm text-emerald-200/80">
                    @foreach($navCategories as $cat)
                        <li><a href="{{ route('shop', ['category' => $cat->slug]) }}" class="hover:text-amber-300 transition">{{ $cat->name }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-white">Customer Care &amp; Policies</h3>
                <ul class="mt-4 space-y-2.5 text-sm text-emerald-200/80">
                    <li><a href="{{ route('order.track') }}" class="hover:text-amber-300 transition">Track Your Order</a></li>
                    <li><a href="{{ route('cart.index') }}" class="hover:text-amber-300 transition">Shopping Cart</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-amber-300 transition">Customer Account</a></li>
                </ul>
                @if(!empty($storeSettings['return_policy']) || !empty($storeSettings['privacy_policy']) || !empty($storeSettings['terms_conditions']))
                    <details class="mt-3 text-xs text-emerald-200/80">
                        <summary class="cursor-pointer font-bold text-amber-300 hover:underline">Store Return, Privacy &amp; Terms</summary>
                        <div class="mt-2 space-y-1.5 rounded-xl bg-emerald-900/60 p-3 border border-emerald-800">
                            @if(!empty($storeSettings['return_policy']))<p><strong>Returns:</strong> {{ $storeSettings['return_policy'] }}</p>@endif
                            @if(!empty($storeSettings['privacy_policy']))<p><strong>Privacy:</strong> {{ $storeSettings['privacy_policy'] }}</p>@endif
                            @if(!empty($storeSettings['terms_conditions']))<p><strong>Terms:</strong> {{ $storeSettings['terms_conditions'] }}</p>@endif
                        </div>
                    </details>
                @endif
            </div>

            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-white">Bangladesh Payments</h3>
                <p class="mt-4 text-xs text-emerald-200/80">Nationwide Cash on Delivery & Instant Mobile Banking:</p>
                <div class="mt-3 flex flex-wrap gap-2 text-xs font-bold">
                    <span class="rounded-lg bg-pink-600/90 px-3 py-1.5 text-white">bKash</span>
                    <span class="rounded-lg bg-orange-600/90 px-3 py-1.5 text-white">Nagad</span>
                    <span class="rounded-lg bg-purple-600/90 px-3 py-1.5 text-white">Rocket</span>
                    <span class="rounded-lg bg-emerald-800 px-3 py-1.5 text-amber-300 border border-emerald-700">COD (64 Districts)</span>
                </div>
            </div>
        </div>
        <div class="border-t border-emerald-900/80 py-5 text-center text-xs text-emerald-300/70">
            &copy; {{ date('Y') }} {{ $storeSettings['store_name'] ?? 'DeshiBazar' }} Bangladesh. Built with Laravel {{ app()->version() }} & Tailwind CSS v4.
        </div>
    </footer>

    {{-- Account dropdown behaviour: click, Escape, outside click, Arrow/Home/End keys --}}
    <script>
    (function () {
        var root = document.getElementById('account-menu');
        if (!root) return;

        var trigger = document.getElementById('account-menu-trigger');
        var panel = document.getElementById('account-menu-panel');
        if (!trigger || !panel) return;

        function items() {
            return Array.prototype.slice.call(panel.querySelectorAll('[role="menuitem"]'));
        }

        function isOpen() {
            return trigger.getAttribute('aria-expanded') === 'true';
        }

        function openMenu() {
            panel.classList.remove('hidden');
            trigger.setAttribute('aria-expanded', 'true');
            var first = items()[0];
            if (first) first.focus({ preventScroll: true });
        }

        function closeMenu(returnFocus) {
            if (!isOpen()) return;
            panel.classList.add('hidden');
            trigger.setAttribute('aria-expanded', 'false');
            if (returnFocus) trigger.focus({ preventScroll: true });
        }

        trigger.addEventListener('click', function (event) {
            event.stopPropagation();
            if (isOpen()) {
                closeMenu(true);
            } else {
                openMenu();
            }
        });

        // Close on click outside
        document.addEventListener('click', function (event) {
            if (isOpen() && !root.contains(event.target)) {
                closeMenu(false);
            }
        });

        // Close when focus leaves the widget entirely
        root.addEventListener('focusout', function (event) {
            if (event.relatedTarget && !root.contains(event.relatedTarget)) {
                closeMenu(false);
            }
        });

        // Keyboard support
        root.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && isOpen()) {
                event.preventDefault();
                closeMenu(true);
                return;
            }

            var keys = ['ArrowDown', 'ArrowUp', 'Home', 'End'];
            if (keys.indexOf(event.key) === -1) return;

            if (!isOpen()) {
                event.preventDefault();
                openMenu();
                return;
            }

            event.preventDefault();
            var list = items();
            if (!list.length) return;

            var index = list.indexOf(document.activeElement);
            var next = 0;

            if (event.key === 'ArrowDown') {
                next = index < 0 ? 0 : (index + 1) % list.length;
            } else if (event.key === 'ArrowUp') {
                next = index <= 0 ? list.length - 1 : index - 1;
            } else if (event.key === 'Home') {
                next = 0;
            } else if (event.key === 'End') {
                next = list.length - 1;
            }

            list[next].focus({ preventScroll: true });
        });
    })();
    </script>
</body>
</html>
