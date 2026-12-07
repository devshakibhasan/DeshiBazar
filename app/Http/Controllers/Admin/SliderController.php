<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SliderRequest;
use App\Models\Slider;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SliderController extends Controller
{
    public function index(): View
    {
        $sliders = Slider::ordered()->get();

        return view('admin.sliders.index', compact('sliders'));
    }

    public function create(): View
    {
        $slider = new Slider([
            'badge_icon' => '🇧🇩',
            'is_active'  => true,
            'stats'      => [
                ['value' => '', 'label' => ''],
                ['value' => '', 'label' => ''],
                ['value' => '', 'label' => ''],
            ],
        ]);
        $slider->sort_order = (int) Slider::max('sort_order') + 1;

        return view('admin.sliders.create', compact('slider'));
    }

    public function store(SliderRequest $request): RedirectResponse
    {
        Slider::create($request->payload());

        return redirect()
            ->route('admin.sliders.index')
            ->with('success', 'Slider created successfully.');
    }

    public function edit(Slider $slider): View
    {
        return view('admin.sliders.edit', compact('slider'));
    }

    public function update(SliderRequest $request, Slider $slider): RedirectResponse
    {
        $slider->update($request->payload());

        return redirect()
            ->route('admin.sliders.index')
            ->with('success', 'Slider updated successfully.');
    }

    public function destroy(Slider $slider): RedirectResponse
    {
        $slider->delete();

        return redirect()
            ->route('admin.sliders.index')
            ->with('success', 'Slider deleted.');
    }

    public function toggle(Slider $slider): RedirectResponse
    {
        $slider->update(['is_active' => ! $slider->is_active]);

        return back()->with('success', $slider->is_active
            ? 'Slider activated.'
            : 'Slider deactivated.');
    }

    public function move(Slider $slider, string $direction): RedirectResponse
    {
        $direction = $direction === 'up' ? 'up' : 'down';

        $neighbour = Slider::where(
                'sort_order',
                $direction === 'up' ? '<' : '>',
                $slider->sort_order
            )
            ->orderBy('sort_order', $direction === 'up' ? 'desc' : 'asc')
            ->first();

        if ($neighbour) {
            $current = $slider->sort_order;
            $slider->update(['sort_order' => $neighbour->sort_order]);
            $neighbour->update(['sort_order' => $current]);
        }

        return back()->with('success', 'Slider order updated.');
    }
}
