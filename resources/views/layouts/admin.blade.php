<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel — DeshiBazar')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* ---------- Independent scroll shells ---------- */
        html { scroll-behavior: smooth; }

        /* Full-height app shell that never scrolls itself */
        .app-shell {
            height: 100vh;      /* fallback */
            height: 100dvh;     /* mobile-safe (URL bar aware) */
        }

        /* ---------- Sidebar scrollbar (thin, amber on emerald) ---------- */
        .sidebar-scroll {
            scrollbar-width: thin;
            scrollbar-color: rgba(251, 191, 36, .35) transparent;
            overscroll-behavior: contain;
        }
        .sidebar-scroll::-webkit-scrollbar { width: 6px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb {
            background-color: rgba(251, 191, 36, .25);
            border-radius: 9999px;
            transition: background-color .2s ease;
        }
        .sidebar-scroll:hover::-webkit-scrollbar-thumb {
            background-color: rgba(251, 191, 36, .55);
        }

        /* ---------- Content scrollbar (wider, slate) ---------- */
        .content-scroll {
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
            overscroll-behavior: contain;
        }
        .content-scroll::-webkit-scrollbar { width: 10px; }
        .content-scroll::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 9999px;
        }
        .content-scroll::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            background-clip: padding-box;
            border: 3px solid #f1f5f9;
            border-radius: 9999px;
        }
        .content-scroll::-webkit-scrollbar-thumb:hover { background-color: #94a3b8; }

        /* ---------- Printing: let everything flow again ---------- */
        @media print {
            .app-shell { display: block !important; height: auto !important; overflow: visible !important; }
            .app-main  { overflow: visible !important; height: auto !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900">
    <div class="app-shell flex overflow-hidden">

        {{-- Sidebar (own scroll area) --}}
        <aside class="print:hidden hidden lg:flex w-64 shrink-0 flex-col h-full bg-emerald-950 text-emerald-100 border-r border-emerald-900">
            {{-- Fixed brand header --}}
            <div class="shrink-0 p-6 border-b border-emerald-900">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-400 text-emerald-950 font-black">দে</span>
                    <div>
                        <span class="block font-extrabold text-white leading-none">DeshiBazar</span>
                        <span class="text-[10px] font-bold uppercase tracking-widest text-amber-300">Admin Console</span>
                    </div>
                </a>
            </div>

            {{-- Scrollable navigation --}}
            <nav class="sidebar-scroll flex-1 min-h-0 overflow-y-auto p-4 space-y-1.5 text-sm font-semibold" aria-label="Admin Sidebar">
                @php
                    $staffUser = auth()->user();
                    $newLostCount = \Illuminate\Support\Facades\Schema::hasTable('lost_customers')
                        ? \App\Models\LostCustomer::where('status', 'new')->count()
                        : 0;
                    $pendingAlertCount = \Illuminate\Support\Facades\Schema::hasTable('stock_alerts')
                        ? \App\Models\StockAlert::where('status', 'pending')->count()
                        : 0;
                    $pendingReturnCount = \Illuminate\Support\Facades\Schema::hasTable('return_requests')
                        ? \App\Models\ReturnRequest::where('status', 'pending')->count()
                        : 0;
                    $flaggedRiskCount = \Illuminate\Support\Facades\Schema::hasTable('orders')
                        ? \App\Models\Order::where('fraud_status', 'flagged')->count()
                        : 0;
                    $pendingPayVerifyCount = \Illuminate\Support\Facades\Schema::hasTable('orders')
                        ? \App\Models\Order::where('payment_status', 'pending_verification')->count()
                        : 0;
                @endphp
                @if($staffUser->hasPermission('dashboard'))
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.dashboard') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span>📊</span> Dashboard
                    </a>
                @endif
                @if($staffUser->hasPermission('orders'))
                    <a href="{{ route('admin.orders.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.orders.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span>📦</span> Orders
                    </a>
                @endif
                @if($staffUser->hasPermission('payments'))
                    <a href="{{ route('admin.payments.index') }}" class="flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.payments.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span class="flex items-center gap-3"><span>💳</span> Payments &amp; COD</span>
                        @if($pendingPayVerifyCount > 0)
                            <span class="rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-black text-emerald-950">{{ $pendingPayVerifyCount }}</span>
                        @endif
                    </a>
                @endif
                @if($staffUser->hasPermission('shipping'))
                    <a href="{{ route('admin.shipping.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.shipping.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span>🚚</span> Shipping &amp; Couriers
                    </a>
                @endif
                @if($staffUser->hasPermission('fraud'))
                    <a href="{{ route('admin.fraud.index') }}" class="flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.fraud.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span class="flex items-center gap-3"><span>🚨</span> Fraud Detection</span>
                        @if($flaggedRiskCount > 0)
                            <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[10px] font-black text-white">{{ $flaggedRiskCount }}</span>
                        @endif
                    </a>
                @endif
                @if($staffUser->hasPermission('products'))
                    <a href="{{ route('admin.products.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.products.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span>🛍️</span> Products
                    </a>
                @endif
                @if($staffUser->hasPermission('landing_pages'))
                    <a href="{{ route('admin.landing-pages.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.landing-pages.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span>🚀</span> Landing Pages
                    </a>
                @endif

                {{-- 👇 NEW --}}
@if($staffUser->hasPermission('landing_pages'))
    <a href="{{ route('admin.sliders.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.sliders.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
        <span>🎠</span> Hero Sliders
    </a>
@endif
                @if($staffUser->hasPermission('categories'))
                    <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.categories.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span>🗂️</span> Categories
                    </a>
                @endif
                @if($staffUser->hasPermission('options'))
                    <a href="{{ route('admin.options.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.options.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span>🎛️</span> Variant Options
                    </a>
                @endif
                @if($staffUser->hasPermission('coupons'))
                    <a href="{{ route('admin.coupons.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.coupons.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span>🏷️</span> Coupons
                    </a>
                @endif
                @if($staffUser->hasPermission('customers'))
                    <a href="{{ route('admin.customers.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.customers.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span>👥</span> Customers
                    </a>
                @endif
                @if($staffUser->hasPermission('lost_customers'))
                    <a href="{{ route('admin.lost-customers.index') }}" class="flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.lost-customers.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span class="flex items-center gap-3"><span>🕵️</span> Lost Customers</span>
                        @if($newLostCount > 0)
                            <span class="rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-black text-emerald-950">{{ $newLostCount }}</span>
                        @endif
                    </a>
                @endif
                @if($staffUser->hasPermission('stock_alerts'))
                    <a href="{{ route('admin.stock-alerts.index') }}" class="flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.stock-alerts.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span class="flex items-center gap-3"><span>🔔</span> Stock Alerts</span>
                        @if($pendingAlertCount > 0)
                            <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[10px] font-black text-white">{{ $pendingAlertCount }}</span>
                        @endif
                    </a>
                @endif
                @if($staffUser->hasPermission('reviews'))
                    <a href="{{ route('admin.reviews.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.reviews.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span>⭐</span> Reviews
                    </a>
                @endif
                @if($staffUser->hasPermission('staff'))
                    <a href="{{ route('admin.staff.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.staff.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span>🛡️</span> Staff &amp; Activity Log
                    </a>
                @endif
                @if($staffUser->hasPermission('reports'))
                    <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.reports.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span>📈</span> Analytics &amp; Reports
                    </a>
                @endif
                @if($staffUser->hasPermission('inventory'))
                    <a href="{{ route('admin.inventory.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.inventory.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span>🏭</span> Bulk &amp; Inventory
                    </a>
                @endif
                @if($staffUser->hasPermission('returns'))
                    <a href="{{ route('admin.returns.index') }}" class="flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.returns.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span class="flex items-center gap-3"><span>↩️</span> Returns &amp; Refunds</span>
                        @if($pendingReturnCount > 0)
                            <span class="rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-black text-emerald-950">{{ $pendingReturnCount }}</span>
                        @endif
                    </a>
                @endif
                @if($staffUser->hasPermission('settings'))
                    <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.settings.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span>⚙️</span> Settings &amp; VAT
                    </a>
                @endif
                @if($staffUser->hasPermission('security'))
                    <a href="{{ route('admin.security.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.security.*') ? 'bg-emerald-800 text-white shadow' : 'hover:bg-emerald-900/70' }}">
                        <span>🔐</span> Security &amp; Backups
                    </a>
                @endif
            </nav>

            {{-- Fixed footer actions --}}
            <div class="shrink-0 p-4 border-t border-emerald-900 space-y-2">
                <a href="{{ route('home') }}" class="block rounded-xl border border-emerald-700 px-3.5 py-2 text-center text-xs font-bold text-emerald-100 hover:bg-emerald-900 transition">
                    ↗ Visit Storefront
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full rounded-xl bg-rose-600/90 px-3.5 py-2 text-xs font-bold text-white hover:bg-rose-600 transition cursor-pointer">
                        Sign Out
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content (own scroll area) --}}
        <div class="flex-1 flex flex-col min-w-0 h-full">
            <header class="print:hidden shrink-0 bg-white border-b border-slate-200 px-4 sm:px-8 py-4 space-y-3">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h1 class="text-lg sm:text-xl font-extrabold text-slate-900">@yield('heading', 'Dashboard')</h1>
                        <p class="text-xs text-slate-500">DeshiBazar Bangladesh Operations</p>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <a href="{{ route('home') }}" class="lg:hidden rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-100">Store</a>
                        <span class="hidden sm:inline-flex items-center gap-2 rounded-full bg-emerald-50 border border-emerald-200 px-3.5 py-1.5 text-xs font-bold text-emerald-800">
                            🛡️ {{ auth()->user()->name }} ({{ auth()->user()->roleLabel() }})
                        </span>
                    </div>
                </div>

                {{-- Full Responsive Mobile Admin Nav --}}
                <nav class="lg:hidden flex items-center gap-2 overflow-x-auto pb-1 text-xs font-bold" aria-label="Mobile Admin Navigation">
                    @if($staffUser->hasPermission('dashboard'))<a href="{{ route('admin.dashboard') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.dashboard') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">📊 Dashboard</a>@endif
                    @if($staffUser->hasPermission('orders'))<a href="{{ route('admin.orders.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.orders.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">📦 Orders</a>@endif
                    @if($staffUser->hasPermission('payments'))<a href="{{ route('admin.payments.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.payments.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">💳 Payments @if($pendingPayVerifyCount > 0) ({{ $pendingPayVerifyCount }}) @endif</a>@endif
                    @if($staffUser->hasPermission('shipping'))<a href="{{ route('admin.shipping.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.shipping.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">🚚 Shipping</a>@endif
                    @if($staffUser->hasPermission('fraud'))<a href="{{ route('admin.fraud.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.fraud.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">🚨 Fraud @if($flaggedRiskCount > 0) ({{ $flaggedRiskCount }}) @endif</a>@endif
                    @if($staffUser->hasPermission('products'))<a href="{{ route('admin.products.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.products.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">🛍️ Products</a>@endif
                    @if($staffUser->hasPermission('landing_pages'))<a href="{{ route('admin.landing-pages.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.landing-pages.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">🚀 Landing Pages</a>@endif
                    {{-- 👇 NEW --}}
@if($staffUser->hasPermission('landing_pages'))
    <a href="{{ route('admin.sliders.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.sliders.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">
        🎠 Sliders
    </a>
@endif
                    @if($staffUser->hasPermission('categories'))<a href="{{ route('admin.categories.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.categories.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">🗂️ Categories</a>@endif
                    @if($staffUser->hasPermission('options'))<a href="{{ route('admin.options.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.options.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">🎛️ Variant Options</a>@endif
                    @if($staffUser->hasPermission('coupons'))<a href="{{ route('admin.coupons.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.coupons.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">🏷️ Coupons</a>@endif
                    @if($staffUser->hasPermission('customers'))<a href="{{ route('admin.customers.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.customers.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">👥 Customers</a>@endif
                    @if($staffUser->hasPermission('lost_customers'))<a href="{{ route('admin.lost-customers.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.lost-customers.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">🕵️ Lost Customers @if($newLostCount > 0) ({{ $newLostCount }}) @endif</a>@endif
                    @if($staffUser->hasPermission('stock_alerts'))<a href="{{ route('admin.stock-alerts.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.stock-alerts.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">🔔 Stock Alerts @if($pendingAlertCount > 0) ({{ $pendingAlertCount }}) @endif</a>@endif
                    @if($staffUser->hasPermission('reviews'))<a href="{{ route('admin.reviews.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.reviews.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">⭐ Reviews</a>@endif
                    @if($staffUser->hasPermission('staff'))<a href="{{ route('admin.staff.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.staff.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">🛡️ Staff &amp; Logs</a>@endif
                    @if($staffUser->hasPermission('reports'))<a href="{{ route('admin.reports.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.reports.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">📈 Reports</a>@endif
                    @if($staffUser->hasPermission('inventory'))<a href="{{ route('admin.inventory.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.inventory.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">🏭 Inventory</a>@endif
                    @if($staffUser->hasPermission('returns'))<a href="{{ route('admin.returns.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.returns.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">↩️ Returns @if($pendingReturnCount > 0) ({{ $pendingReturnCount }}) @endif</a>@endif
                    @if($staffUser->hasPermission('settings'))<a href="{{ route('admin.settings.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.settings.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">⚙️ Settings</a>@endif
                    @if($staffUser->hasPermission('security'))<a href="{{ route('admin.security.index') }}" class="shrink-0 rounded-xl px-3 py-1.5 {{ request()->routeIs('admin.security.*') ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">🔐 Security</a>@endif
                </nav>
            </header>

            <main class="app-main content-scroll flex-1 min-h-0 overflow-y-auto p-4 sm:p-8 space-y-6 page-fade">
                @if($flaggedRiskCount > 0 && $staffUser->hasPermission('fraud') && !request()->routeIs('admin.fraud.*'))
                    <div role="alert" class="print:hidden flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs sm:text-sm font-bold text-rose-950">
                        <span>🚨 COD Fraud Alert: {{ $flaggedRiskCount }} risky order(s) require phone/address verification before processing or courier dispatch.</span>
                        <a href="{{ route('admin.fraud.index') }}" class="rounded-xl bg-rose-700 px-3.5 py-1.5 text-xs font-extrabold text-white hover:bg-rose-800">
                            Review Flagged Orders &rarr;
                        </a>
                    </div>
                @endif
                @if(session('success'))
                    <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                        ✅ {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-900">
                        ⚠️ {{ session('error') }}
                    </div>
                @endif
                @if($errors->any())
                    <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
