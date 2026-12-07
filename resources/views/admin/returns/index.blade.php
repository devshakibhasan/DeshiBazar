@extends('layouts.admin')

@section('title', 'Returns & Refunds — Admin')
@section('heading', 'Returns, Refunds & Exchanges (RMA)')

@section('content')
    <div class="space-y-6">
        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-3xl border border-amber-200 bg-amber-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-amber-800">Pending Review</p>
                <p class="mt-1.5 text-2xl font-black text-amber-900">{{ $stats['pending'] }}</p>
            </div>
            <div class="rounded-3xl border border-sky-200 bg-sky-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-sky-800">Approved (In Transit)</p>
                <p class="mt-1.5 text-2xl font-black text-sky-900">{{ $stats['approved'] }}</p>
            </div>
            <div class="rounded-3xl border border-emerald-200 bg-emerald-50/70 p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-emerald-800">Completed</p>
                <p class="mt-1.5 text-2xl font-black text-emerald-900">{{ $stats['completed'] }}</p>
            </div>
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase text-slate-500">Total Refunded</p>
                <p class="mt-1.5 text-2xl font-black text-slate-900">@bdt($stats['total_refunded'])</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Create RMA Form --}}
            <form action="{{ route('admin.returns.store') }}" method="POST" class="lg:col-span-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                @csrf
                <h2 class="text-base font-extrabold text-slate-900">Log New Return / Exchange</h2>

                <div>
                    <label for="ret-order" class="block text-xs font-bold uppercase text-slate-600 mb-1">Order</label>
                    <select id="ret-order" name="order_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach($recentOrders as $ord)
                            <option value="{{ $ord->id }}">{{ $ord->order_number }} — {{ $ord->customer_name }} (@bdt($ord->total))</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="ret-type" class="block text-xs font-bold uppercase text-slate-600 mb-1">Request Type</label>
                        <select id="ret-type" name="request_type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="refund">Refund</option>
                            <option value="exchange">Exchange</option>
                        </select>
                    </div>
                    <div>
                        <label for="ret-amt" class="block text-xs font-bold uppercase text-slate-600 mb-1">Refund Amount</label>
                        <input id="ret-amt" type="number" step="0.01" min="0" name="refund_amount" placeholder="Auto from order" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    </div>
                </div>

                <div>
                    <label for="ret-reason" class="block text-xs font-bold uppercase text-slate-600 mb-1">Return Reason</label>
                    <select id="ret-reason" name="reason" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach($reasons as $rKey => $rLabel)
                            <option value="{{ $rKey }}">{{ $rLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="ret-details" class="block text-xs font-bold uppercase text-slate-600 mb-1">Customer Issue Notes</label>
                    <textarea id="ret-details" name="details" rows="2" placeholder="Describe issue, size needed, or condition..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white"></textarea>
                </div>

                <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="restock_on_complete" value="1" checked class="h-4 w-4 accent-emerald-700">
                    Automatically restock returned item when Completed
                </label>

                <button type="submit" class="w-full rounded-xl bg-emerald-800 px-4 py-2.5 text-sm font-extrabold text-white hover:bg-emerald-900 cursor-pointer">
                    Create Return Request (RMA)
                </button>
            </form>

            {{-- Return List + Reason Breakdown --}}
            <div class="lg:col-span-8 space-y-4">
                @if($reasonCounts->isNotEmpty())
                    <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-2.5">Return Reason Tracking Breakdown</h3>
                        <div class="flex flex-wrap gap-2">
                            @foreach($reasonCounts as $rc)
                                <span class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-bold text-slate-700">
                                    {{ $reasons[$rc->reason] ?? $rc->reason }}: <span class="text-emerald-800">{{ $rc->total }}</span>
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                    <form action="{{ route('admin.returns.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search RMA #, customer or phone..." class="flex-1 min-w-[180px] rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        <select name="status" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                            <option value="">All Statuses</option>
                            @foreach($statuses as $sKey => $sLabel)
                                <option value="{{ $sKey }}" @selected(request('status') === $sKey)>{{ $sLabel }}</option>
                            @endforeach
                        </select>
                        <select name="reason" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                            <option value="">All Reasons</option>
                            @foreach($reasons as $rKey => $rLabel)
                                <option value="{{ $rKey }}" @selected(request('reason') === $rKey)>{{ $rLabel }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="rounded-xl bg-slate-900 px-3.5 py-1.5 text-xs font-bold text-white cursor-pointer">Filter</button>
                    </form>

                    @if($returns->isEmpty())
                        <p class="text-sm text-slate-500 py-4">No return requests match the selected filters.</p>
                    @else
                        <div class="space-y-3">
                            @foreach($returns as $ret)
                                <div class="rounded-2xl border border-slate-200 p-4 space-y-3">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono text-xs font-black text-emerald-900">{{ $ret->rma_number }}</span>
                                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold uppercase text-slate-700">{{ $ret->request_type }}</span>
                                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $ret->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($ret->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                                    {{ $statuses[$ret->status] ?? $ret->status }}
                                                </span>
                                                @if($ret->restocked_at)
                                                    <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">Restocked</span>
                                                @endif
                                            </div>
                                            <p class="mt-1 text-sm font-bold text-slate-900">
                                                {{ $ret->customer_name }} ({{ $ret->customer_phone }}) &bull; Order {{ $ret->order?->order_number ?? '#'.$ret->order_id }}
                                            </p>
                                            <p class="text-xs text-slate-600">
                                                Item: <strong>{{ $ret->product?->name ?? 'Order Bundle' }}</strong> &bull;
                                                Reason: <strong>{{ $reasons[$ret->reason] ?? $ret->reason }}</strong> &bull;
                                                Refund: <strong>@bdt($ret->refund_amount)</strong>
                                            </p>
                                            @if($ret->details)
                                                <p class="mt-1 text-xs text-slate-500 italic">&ldquo;{{ $ret->details }}&rdquo;</p>
                                            @endif
                                        </div>

                                        <form action="{{ route('admin.returns.destroy', $ret) }}" method="POST" onsubmit="return confirm('Delete {{ $ret->rma_number }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-bold text-rose-600 hover:underline cursor-pointer">Delete</button>
                                        </form>
                                    </div>

                                    <form action="{{ route('admin.returns.status', $ret) }}" method="POST" class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs bg-white">
                                            @foreach($statuses as $sKey => $sLabel)
                                                <option value="{{ $sKey }}" @selected($ret->status === $sKey)>{{ $sLabel }}</option>
                                            @endforeach
                                        </select>
                                        <input type="number" step="0.01" min="0" name="refund_amount" value="{{ $ret->refund_amount }}" class="w-24 rounded-lg border border-slate-300 px-2.5 py-1 text-xs" placeholder="Refund">
                                        <input type="text" name="admin_note" value="{{ $ret->admin_note }}" placeholder="Staff approval / resolution note..." class="flex-1 min-w-[160px] rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                                        <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 cursor-pointer">
                                            <input type="hidden" name="restock_on_complete" value="0">
                                            <input type="checkbox" name="restock_on_complete" value="1" @checked($ret->restock_on_complete) class="h-3.5 w-3.5 accent-emerald-700">
                                            Restock
                                        </label>
                                        <button type="submit" class="rounded-lg bg-emerald-800 px-3 py-1 text-xs font-bold text-white hover:bg-emerald-900 cursor-pointer">
                                            Update Status
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                        <div>{{ $returns->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
