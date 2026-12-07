@extends('layouts.admin')

@section('title', 'Landing Page Creator — Admin')
@section('heading', 'Landing Page Creator')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <search>
            <form action="{{ route('admin.landing-pages.index') }}" method="GET" class="flex flex-wrap gap-2">
                <label for="lp-q" class="sr-only">Search landing pages</label>
                <input id="lp-q" type="search" name="q" value="{{ request('q') }}" placeholder="Title, slug, or headline..."
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
                <label for="lp-mode" class="sr-only">Filter mode</label>
                <select id="lp-mode" name="mode" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    <option value="">All Types</option>
                    <option value="single" @selected(request('mode') === 'single')>One Product</option>
                    <option value="multi" @selected(request('mode') === 'multi')>Multiple Products</option>
                </select>
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white cursor-pointer">Filter</button>
                @if(request()->hasAny(['q', 'mode']))
                    <a href="{{ route('admin.landing-pages.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600">Reset</a>
                @endif
            </form>
        </search>

        <a href="{{ route('admin.landing-pages.create') }}" class="rounded-xl bg-emerald-800 px-5 py-2.5 text-sm font-bold text-white shadow hover:bg-emerald-700 transition">
            + Create Landing Page
        </a>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Landing Pages Table">
            <table class="responsive-table text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                    <tr>
                        <th class="p-3">Campaign</th>
                        <th class="p-3">Type</th>
                        <th class="p-3">Public URL</th>
                        <th class="p-3">Performance</th>
                        <th class="p-3">Status</th>
                        <th class="p-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($landingPages as $lp)
                        @php $prodCount = count((array) $lp->product_ids); @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td data-label="Campaign" class="p-3">
                                <p class="font-bold text-slate-900">{{ $lp->title }}</p>
                                <p class="text-xs text-slate-500 truncate max-w-60">{{ $lp->headline }}</p>
                            </td>
                            <td data-label="Type" class="p-3">
                                <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold {{ $lp->mode === 'single' ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-100 text-amber-900' }}">
                                    {{ $lp->mode === 'single' ? '1 Product' : "Multi ({$prodCount})" }}
                                </span>
                            </td>
                            <td data-label="Public URL" class="p-3">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('landing.show', $lp->slug) }}" target="_blank" rel="noopener"
                                       class="font-mono text-xs font-bold text-emerald-700 hover:underline">
                                        /lp/{{ $lp->slug }} ↗
                                    </a>
                                    <button type="button" data-copy-url="{{ route('landing.show', $lp->slug) }}"
                                        class="js-copy-lp rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700 hover:bg-slate-200 cursor-pointer">
                                        Copy
                                    </button>
                                </div>
                            </td>
                            <td data-label="Performance" class="p-3 text-xs">
                                <span class="font-bold text-slate-800">{{ $lp->views_count }}</span> views &bull;
                                <span class="font-extrabold text-emerald-700">{{ $lp->orders_count }}</span> orders
                            </td>
                            <td data-label="Status" class="p-3">
                                <form action="{{ route('admin.landing-pages.toggle', $lp) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-full px-2.5 py-1 text-xs font-bold cursor-pointer {{ $lp->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $lp->is_active ? 'Live' : 'Draft' }}
                                    </button>
                                </form>
                            </td>
                            <td data-label="Actions" class="p-3 text-right space-x-1.5">
                                <a href="{{ route('admin.landing-pages.edit', $lp) }}" class="inline-block rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100">Edit</a>
                                <form action="{{ route('admin.landing-pages.destroy', $lp) }}" method="POST" class="inline" onsubmit="return confirm('Delete this landing page?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-rose-50 px-3 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-10 text-center text-slate-500">
                                No landing pages created yet. Click <strong>+ Create Landing Page</strong> to launch your first One-Product or Multi-Product campaign!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $landingPages->links() }}</div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.js-copy-lp').forEach((btn) => {
            btn.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(btn.dataset.copyUrl);
                    const prev = btn.textContent;
                    btn.textContent = 'Copied!';
                    setTimeout(() => { btn.textContent = prev; }, 1500);
                } catch {}
            });
        });
    });
    </script>
@endsection
