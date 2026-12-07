@extends('layouts.admin')

@section('title', 'Hero Sliders')

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 py-8">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900">Hero Sliders</h1>
            <p class="mt-1 text-sm text-slate-500">Manage the rotating hero banners on the storefront home page.</p>
        </div>
        <a href="{{ route('admin.sliders.create') }}"
           class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-700">
            + New Slider
        </a>
    </div>

    @if(session('success'))
        <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3 font-bold">Order</th>
                    <th class="px-4 py-3 font-bold">Slide</th>
                    <th class="px-4 py-3 font-bold">Buttons</th>
                    <th class="px-4 py-3 font-bold">Stats</th>
                    <th class="px-4 py-3 font-bold">Status</th>
                    <th class="px-4 py-3 text-right font-bold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($sliders as $slider)
                <tr class="align-top hover:bg-slate-50/60">
                    {{-- Order + move --}}
                    <td class="px-4 py-4">
                        <div class="flex items-center gap-1">
                            <form method="POST" action="{{ route('admin.sliders.move', [$slider, 'up']) }}">
                                @csrf @method('PATCH')
                                <button type="submit"
                                        class="flex h-7 w-7 items-center justify-center rounded-md border border-slate-200 text-xs text-slate-500 hover:bg-slate-100 {{ $loop->first ? 'pointer-events-none opacity-30' : '' }}">▲</button>
                            </form>
                            <form method="POST" action="{{ route('admin.sliders.move', [$slider, 'down']) }}">
                                @csrf @method('PATCH')
                                <button type="submit"
                                        class="flex h-7 w-7 items-center justify-center rounded-md border border-slate-200 text-xs text-slate-500 hover:bg-slate-100 {{ $loop->last ? 'pointer-events-none opacity-30' : '' }}">▼</button>
                            </form>
                        </div>
                        <span class="mt-1 block text-xs text-slate-400">sort: {{ $slider->sort_order }}</span>
                    </td>

                    {{-- Slide copy --}}
                    <td class="px-4 py-4">
                        <p class="text-xs font-semibold text-amber-600">
                            {{ $slider->badge_icon }} {{ $slider->badge_text }}
                        </p>
                        <p class="mt-1 font-bold text-slate-900">
                            {{ $slider->title_lead }}
                            <span class="text-emerald-700">{{ $slider->title_accent }}</span>
                        </p>
                        <p class="mt-1 max-w-md text-xs text-slate-500 line-clamp-2">{{ $slider->subtitle }}</p>
                    </td>

                    {{-- Buttons --}}
                    <td class="px-4 py-4 text-xs text-slate-600">
                        @if($slider->primary_button_text)
                            <p><span class="font-bold">P:</span> {{ $slider->primary_button_text }}</p>
                        @endif
                        @if($slider->secondary_button_text)
                            <p class="mt-0.5"><span class="font-bold">S:</span> {{ $slider->secondary_button_text }}</p>
                        @endif
                    </td>

                    {{-- Stats --}}
                    <td class="px-4 py-4 text-xs text-slate-600">
                        @foreach(collect($slider->stats ?? [])->take(3) as $stat)
                            <p><span class="font-bold text-slate-900">{{ $stat['value'] ?? '' }}</span> — {{ $stat['label'] ?? '' }}</p>
                        @endforeach
                    </td>

                    {{-- Status --}}
                    <td class="px-4 py-4">
                        <form method="POST" action="{{ route('admin.sliders.toggle', $slider) }}">
                            @csrf @method('PATCH')
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold transition
                                           {{ $slider->is_active ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $slider->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                {{ $slider->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </form>
                    </td>

                    {{-- Actions --}}
                    <td class="px-4 py-4">
                        <div class="flex items-center justify-end gap-2">
                            <a href="{{ route('admin.sliders.edit', $slider) }}"
                               class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-100">Edit</a>
                            <form method="POST" action="{{ route('admin.sliders.destroy', $slider) }}"
                                  onsubmit="return confirm('Delete this slide permanently?')">
                                @csrf @method('DELETE')
                                <button type="submit"
                                        class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-50">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">
                        No sliders yet.
                        <a href="{{ route('admin.sliders.create') }}" class="font-bold text-emerald-600 hover:underline">Create your first slide →</a>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
