<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SliderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // tighten with a Policy if needed
    }

    public function rules(): array
    {
        return [
            'badge_icon'            => ['nullable', 'string', 'max:20'],
            'badge_text'            => ['nullable', 'string', 'max:150'],
            'title_lead'            => ['required', 'string', 'max:150'],
            'title_accent'          => ['required', 'string', 'max:150'],
            'subtitle'              => ['nullable', 'string', 'max:1000'],
            'primary_button_text'   => ['nullable', 'string', 'max:80'],
            'primary_button_url'    => ['nullable', 'string', 'max:255'],
            'secondary_button_text' => ['nullable', 'string', 'max:80'],
            'secondary_button_url'  => ['nullable', 'string', 'max:255'],
            'stats'                 => ['nullable', 'array', 'max:6'],
            'stats.*.value'         => ['nullable', 'string', 'max:30'],
            'stats.*.label'         => ['nullable', 'string', 'max:60'],
            'sort_order'            => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active'             => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title_lead.required'   => 'The lead title is required (e.g. "Crafted Heritage Meets").',
            'title_accent.required' => 'The accent title is required (e.g. "Modern Living").',
        ];
    }

    /**
     * Normalised payload ready for create()/update().
     * Drops blank stat rows and re-indexes them 0..n.
     */
    public function payload(): array
    {
        $data = $this->safe()->except('stats');

        $data['stats'] = collect($this->input('stats', []))
            ->map(fn ($stat) => [
                'value' => trim((string) ($stat['value'] ?? '')),
                'label' => trim((string) ($stat['label'] ?? '')),
            ])
            ->filter(fn ($stat) => $stat['value'] !== '' || $stat['label'] !== '')
            ->values()
            ->all();

        $data['is_active']  = $this->boolean('is_active');
        $data['sort_order'] = (int) $this->input('sort_order', 0);

        return $data;
    }
}
