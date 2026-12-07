@extends('layouts.admin')

@section('title', 'Edit Slider')

@section('content')
<div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 py-8">
    <a href="{{ route('admin.sliders.index') }}" class="text-sm font-semibold text-slate-500 hover:text-slate-900">← Back to sliders</a>

    <h1 class="mt-3 text-2xl font-black text-slate-900">Edit Hero Slide</h1>
    <p class="mt-1 text-sm text-slate-500">Slide #{{ $slider->id }} · sort order {{ $slider->sort_order }}</p>

    <form method="POST" action="{{ route('admin.sliders.update', $slider) }}"
          class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')
        @include('admin.sliders._form', ['slider' => $slider])

        <div class="mt-8 flex items-center justify-between gap-3 border-t border-slate-100 pt-5">
            <button type="submit" form="delete-slider-form"
                    class="text-sm font-bold text-rose-600 hover:text-rose-700">Delete this slide</button>

            <div class="flex items-center gap-3">
                <a href="{{ route('admin.sliders.index') }}"
                   class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">Cancel</a>
                <button type="submit"
                        class="rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-700">
                    Update Slide
                </button>
            </div>
        </div>
    </form>

    <form id="delete-slider-form" method="POST" action="{{ route('admin.sliders.destroy', $slider) }}"
          onsubmit="return confirm('Delete this slide permanently?')" class="hidden">
        @csrf @method('DELETE')
    </form>
</div>
@endsection
