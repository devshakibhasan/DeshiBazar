@extends('layouts.admin')

@section('title', 'Payments & COD Reconciliation — Admin')
@section('heading', 'Payments, Verification, Partial Advance & COD Reconciliation')

@section('content')
    <div class="space-y-6">
        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-3xl border border-emerald-200 bg-emerald-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-emerald-800">Total Cash / Digital Collected</p>
                <p class="mt-1.5 text-2xl font-black text-emerald-900">@bdt($stats['total_collected'])</p>
            </div>
            <div class="rounded-3xl border border-amber-200 bg-amber-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-amber-800">Pending TrxID Verification</p>
                <p class="mt-1.5 text-2xl font-black text-amber-900">{{ $stats['pending_verification'] }}</p>
            </div>
            <div class="rounded-3xl border border-sky-200 bg-sky-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-sky-800">Unreconciled COD Due</p>
                <p class="mt-1.5 text-2xl font-black text-sky-900">@bdt($stats['cod_due_unreconciled'])</p>
            </div>
            <div class="rounded-3xl border border-rose-200 bg-rose-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-rose-800">Total Refunded / Reversed</p>
                <p class="mt-1.5 text-2xl font-black text-rose-900">@bdt($stats['total_refunded'])</p>
            </div>
        </div>

        {{-- Filters & Bulk COD Reconciliation --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <form action="{{ route('admin.payments.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Order #, Phone, TrxID, Ref..." class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                    <select name="method" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        <option value="">All Methods</option>
                        @foreach($paymentMethods as $mKey => $mInfo)
                            <option value="{{ $mKey }}" @selected(request('method') === $mKey)>{{ strtoupper($mKey) }}</option>
                        @endforeach
                    </select>
                    <select name="filter" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        <option value="">All Payment States</option>
                        <option value="pending_verification" @selected(request('filter') === 'pending_verification')>Pending MFS Verification</option>
                        <option value="partial" @selected(request('filter') === 'partial')>Partial Advance Paid</option>
                        <option value="cod_unreconciled" @selected(request('filter') === 'cod_unreconciled')>COD Awaiting Settlement</option>
                        <option value="refunded" @selected(request('filter') === 'refunded')>Refunded Orders</option>
                    </select>
                    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-1.5 text-xs font-bold text-white cursor-pointer">Filter</button>
                </form>

                <form id="cod-reconcile-form" action="{{ route('admin.payments.reconcile-cod') }}" method="POST" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="text" name="settlement_ref" placeholder="Courier Sheet / Bank Ref (optional)" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                    <button type="submit" class="rounded-xl bg-emerald-800 px-4 py-1.5 text-xs font-extrabold text-white hover:bg-emerald-900 cursor-pointer">
                        ✓ Reconcile Selected COD Cash
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="py-2.5 pr-2 text-left"><input id="pay-select-all" type="checkbox" class="h-4 w-4 accent-emerald-700" aria-label="Select all"></th>
                            <th class="py-2.5 text-left">Order &amp; Buyer</th>
                            <th class="py-2.5 text-left">Method / TrxID / Proof</th>
                            <th class="py-2.5 text-right">Total / Paid / Due</th>
                            <th class="py-2.5 text-left pl-4">Manual Verification / Partial / Refund</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($orders as $order)
                            <tr class="align-top">
                                <td class="py-3 pr-2">
                                    <input type="checkbox" form="cod-reconcile-form" name="order_ids[]" value="{{ $order->id }}" class="js-pay-check h-4 w-4 accent-emerald-700">
                                </td>
                                <td class="py-3">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-bold text-emerald-800 hover:underline">{{ $order->order_number }}</a>
                                    <p class="text-xs font-semibold text-slate-800">{{ $order->customer_name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $order->customer_phone }} &bull; {{ ucfirst($order->order_status) }}</p>
                                </td>
                                <td class="py-3 text-xs space-y-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="rounded-lg bg-slate-100 px-2 py-0.5 font-extrabold uppercase text-slate-800">{{ $order->payment_method }}</span>
                                        <span class="rounded-full px-2 py-0.5 font-bold {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($order->payment_status === 'refunded' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                            {{ str_replace('_', ' ', $order->payment_status) }}
                                        </span>
                                        @if($order->cod_reconciled)
                                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 font-bold text-emerald-800">COD Settled ({{ $order->cod_settlement_ref }})</span>
                                        @endif
                                    </div>
                                    @if($order->payment_trx_id)
                                        <p>TrxID: <code class="font-mono bg-amber-50 px-1.5 py-0.5 rounded font-bold">{{ $order->payment_trx_id }}</code></p>
                                    @endif
                                    @if($order->payment_screenshot)
                                        <a href="{{ $order->payment_screenshot }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-bold text-emerald-700 hover:underline">
                                            🖼️ View Payment Screenshot
                                        </a>
                                    @endif
                                </td>
                                <td class="py-3 text-right text-xs space-y-0.5 whitespace-nowrap">
                                    <p class="font-black text-slate-900">Total: @bdt($order->total)</p>
                                    <p class="font-bold text-emerald-700">Paid: @bdt($order->paid_amount)</p>
                                    <p class="font-bold {{ $order->due_amount > 0 ? 'text-amber-700' : 'text-slate-400' }}">Due: @bdt($order->due_amount)</p>
                                    @if($order->refunded_amount > 0)
                                        <p class="font-bold text-rose-700">Refunded: @bdt($order->refunded_amount)</p>
                                    @endif
                                </td>
                                <td class="py-3 pl-4 space-y-2">
                                    {{-- Verify TrxID / Approve Payment --}}
                                    <form action="{{ route('admin.payments.verify', $order) }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                                        @csrf
                                        <input type="text" name="trx_id" value="{{ $order->payment_trx_id }}" placeholder="TrxID" class="w-28 rounded-lg border border-slate-300 px-2 py-1 text-xs font-mono">
                                        <input type="number" step="0.01" min="0" name="verified_amount" placeholder="Amt (auto)" class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                        <button type="submit" name="decision" value="approve" class="rounded-lg bg-emerald-700 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-800 cursor-pointer">✓ Approve</button>
                                        <button type="submit" name="decision" value="reject" class="rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">✕ Reject</button>
                                    </form>

                                    {{-- Record Partial Advance OR Refund Reversal --}}
                                    <div class="flex flex-wrap items-center gap-2">
                                        <form action="{{ route('admin.payments.record', $order) }}" method="POST" class="flex flex-wrap items-center gap-1">
                                            @csrf
                                            <input type="hidden" name="type" value="advance">
                                            <select name="method" class="rounded-lg border border-slate-300 px-2 py-1 text-[11px] bg-white">
                                                @foreach($paymentMethods as $mKey => $mMeta)
                                                    <option value="{{ $mKey }}">{{ strtoupper($mKey) }}</option>
                                                @endforeach
                                            </select>
                                            <input type="number" step="0.01" min="1" name="amount" placeholder="Advance ৳" required class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-[11px]">
                                            <button type="submit" class="rounded-lg bg-slate-800 px-2.5 py-1 text-[11px] font-bold text-white cursor-pointer">+ Partial Pay</button>
                                        </form>

                                        <form action="{{ route('admin.payments.refund', $order) }}" method="POST" class="flex flex-wrap items-center gap-1">
                                            @csrf
                                            <input type="hidden" name="method" value="{{ $order->payment_method }}">
                                            <input type="number" step="0.01" min="1" name="amount" placeholder="Refund ৳" required class="w-20 rounded-lg border border-rose-200 px-2 py-1 text-[11px]">
                                            <button type="submit" class="rounded-lg bg-rose-700 px-2.5 py-1 text-[11px] font-bold text-white cursor-pointer">↩ Refund</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>{{ $orders->links() }}</div>
        </div>

        {{-- Live Payment Gateway & Merchant Wallets --}}
        <form action="{{ route('admin.payments.gateways') }}" method="POST" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
            @csrf
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Merchant Wallets &amp; Live Payment Gateway APIs</h2>
                <p class="text-xs text-slate-500">Configure MFS Send Money / Payment numbers shown at checkout and live SSLCommerz / bKash Tokenized API keys.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div>
                    <label class="block font-bold uppercase text-slate-600 mb-1">bKash Merchant #</label>
                    <input type="text" name="bkash_merchant" value="{{ $settings['bkash_merchant'] ?? '01711-000888' }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-bold uppercase text-slate-600 mb-1">Nagad Merchant #</label>
                    <input type="text" name="nagad_merchant" value="{{ $settings['nagad_merchant'] ?? '01811-000999' }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-bold uppercase text-slate-600 mb-1">Rocket Merchant #</label>
                    <input type="text" name="rocket_merchant" value="{{ $settings['rocket_merchant'] ?? '01611-000777' }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-bold uppercase text-slate-600 mb-1">Upay Merchant #</label>
                    <input type="text" name="upay_merchant" value="{{ $settings['upay_merchant'] ?? '01911-000666' }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono">
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-2 border-t border-slate-100 text-xs">
                <div class="rounded-2xl border border-slate-200 p-4 space-y-2.5">
                    <label class="flex items-center gap-2 font-extrabold text-slate-900 cursor-pointer">
                        <input type="checkbox" name="sslcommerz_enabled" value="1" @checked(($settings['sslcommerz_enabled'] ?? '0') === '1') class="h-4 w-4 accent-emerald-700">
                        Enable SSLCommerz Card / Netbanking Gateway
                    </label>
                    <label class="flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="sslcommerz_live" value="1" @checked(($settings['sslcommerz_live'] ?? '1') === '1') class="h-3.5 w-3.5 accent-emerald-700">
                        Use Live SSLCommerz Production Endpoint (securepay.sslcommerz.com)
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="sslcommerz_store_id" value="{{ $settings['sslcommerz_store_id'] ?? '' }}" placeholder="SSLCommerz Store ID" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="password" name="sslcommerz_store_passwd" value="{{ $settings['sslcommerz_store_passwd'] ?? '' }}" placeholder="Store Password" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 p-4 space-y-2.5">
                    <label class="flex items-center gap-2 font-extrabold text-slate-900 cursor-pointer">
                        <input type="checkbox" name="bkash_api_enabled" value="1" @checked(($settings['bkash_api_enabled'] ?? '0') === '1') class="h-4 w-4 accent-emerald-700">
                        Enable bKash Tokenized Checkout API Redirect
                    </label>
                    <label class="flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="bkash_live" value="1" @checked(($settings['bkash_live'] ?? '1') === '1') class="h-3.5 w-3.5 accent-emerald-700">
                        Use Live bKash Endpoint (tokenized.pay.bka.sh)
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="bkash_app_key" value="{{ $settings['bkash_app_key'] ?? '' }}" placeholder="bKash App Key" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="password" name="bkash_app_secret" value="{{ $settings['bkash_app_secret'] ?? '' }}" placeholder="bKash App Secret" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="bkash_username" value="{{ $settings['bkash_username'] ?? '' }}" placeholder="bKash Username" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="password" name="bkash_password" value="{{ $settings['bkash_password'] ?? '' }}" placeholder="bKash Password" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2.5 text-xs font-extrabold text-white hover:bg-emerald-900 cursor-pointer">
                    💾 Save Wallets &amp; Payment Gateways
                </button>
            </div>
        </form>

        {{-- Transaction Ledger --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-3">
            <h2 class="text-base font-extrabold text-slate-900">Payment &amp; Refund Ledger</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="border-b border-slate-200 uppercase text-slate-500">
                        <tr>
                            <th class="py-2 text-left">Time</th>
                            <th class="py-2 text-left">Order</th>
                            <th class="py-2 text-left">Type / Method</th>
                            <th class="py-2 text-left">TrxID</th>
                            <th class="py-2 text-right">Amount</th>
                            <th class="py-2 text-left pl-3">Status &amp; Staff</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($transactions as $tx)
                            <tr>
                                <td class="py-2 text-slate-500">{{ $tx->created_at->format('d M Y, h:i A') }}</td>
                                <td class="py-2 font-mono font-bold text-emerald-800">{{ $tx->order_number }}</td>
                                <td class="py-2 uppercase font-semibold">{{ $tx->type }} &bull; {{ $tx->method }}</td>
                                <td class="py-2 font-mono">{{ $tx->trx_id ?? '—' }}</td>
                                <td class="py-2 text-right font-black {{ $tx->amount < 0 ? 'text-rose-700' : 'text-emerald-800' }}">@bdt($tx->amount)</td>
                                <td class="py-2 pl-3">{{ ucfirst($tx->status) }} @if($tx->verifier) ({{ $tx->verifier->name }}) @endif &bull; <span class="text-slate-500">{{ $tx->notes }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-4 text-slate-500">No payment transactions logged yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $transactions->links() }}</div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const master = document.getElementById('pay-select-all');
        const checks = document.querySelectorAll('.js-pay-check');
        master?.addEventListener('change', () => checks.forEach((cb) => cb.checked = master.checked));
    });
    </script>
@endsection
