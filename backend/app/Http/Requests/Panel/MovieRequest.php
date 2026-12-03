<?php

namespace App\Http\Requests\Panel;

use App\Rules\MediaReference;
use Illuminate\Foundation\Http\FormRequest;

class MovieRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'synopsis' => ['nullable', 'string', 'max:10000'],
            'release_year' => ['nullable', 'integer', 'between:1888,2100'],
            'runtime_minutes' => ['nullable', 'integer', 'between:1,1000'],
            'rating' => ['nullable', 'string', 'max:30'],
            'trailer_url' => ['nullable', 'url:http,https', 'max:2048'],
            'poster_url' => ['nullable', 'string', 'max:2048', new MediaReference],
            'backdrop_url' => ['nullable', 'string', 'max:2048', new MediaReference],
            'poster_file' => ['nullable', 'image', 'max:10240'],
            'backdrop_file' => ['nullable', 'image', 'max:20480'],
            'genre_ids' => ['array'],
            'genre_ids.*' => ['integer', 'distinct', 'exists:genres,id'],
            'is_featured' => ['boolean'],
            'is_recommended' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'genre_ids' => $this->input('genre_ids', []),
            'is_featured' => $this->boolean('is_featured'),
            'is_recommended' => $this->boolean('is_recommended'),
        ]);
    }
}
