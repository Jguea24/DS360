<?php

namespace App\Http\Requests\Panel;

use App\Rules\MediaReference;
use Illuminate\Foundation\Http\FormRequest;

class BannerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:1000'],
            'image_url' => ['nullable', 'required_without:image_file', 'string', 'max:2048', new MediaReference],
            'image_file' => ['nullable', 'image', 'max:20480'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'movie_id' => ['nullable', 'integer', 'exists:movies,id'],
            'series_id' => ['nullable', 'integer', 'exists:series,id', 'prohibits:movie_id'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'image_url.required_without' => 'Sube una imagen o escribe su dirección.',
            'series_id.prohibits' => 'Elige una película o una serie, no ambas.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active'), 'sort_order' => $this->input('sort_order') ?? 0]);
    }
}
