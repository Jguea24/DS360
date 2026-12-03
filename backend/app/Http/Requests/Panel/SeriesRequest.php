<?php

namespace App\Http\Requests\Panel;

use Illuminate\Support\Arr;

class SeriesRequest extends MovieRequest
{
    public function rules(): array
    {
        return [
            ...Arr::except(parent::rules(), ['release_year', 'runtime_minutes', 'trailer_url']),
            'first_air_year' => ['nullable', 'integer', 'between:1888,2100'],
        ];
    }
}
