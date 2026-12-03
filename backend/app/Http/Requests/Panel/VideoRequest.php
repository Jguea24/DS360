<?php

namespace App\Http\Requests\Panel;

use App\Models\Episode;
use App\Models\Movie;
use App\Rules\MediaReference;
use Illuminate\Foundation\Http\FormRequest;

class VideoRequest extends FormRequest
{
    public function rules(): array
    {
        $creating = $this->route('video') === null;

        return [
            'target' => [$creating ? 'required' : 'exclude', 'regex:/^(movie|episode):\d+$/'],
            'source_url' => ['nullable', ...($creating ? ['required_without:video_file'] : []), 'string', 'max:5000', new MediaReference],
            'video_file' => ['nullable', 'file', 'mimes:mp4,mov', 'max:38912'],
            'provider' => ['required', 'string', 'max:80'],
            'language_code' => ['required', 'string', 'max:12'],
            'quality' => ['nullable', 'string', 'max:30'],
            'subtitle_url' => ['nullable', 'string', 'max:2048', new MediaReference],
            'subtitle_file' => ['nullable', 'file', 'extensions:vtt,srt', 'max:2048'],
            'subtitle_languages' => ['array'],
            'subtitle_languages.*' => ['string', 'max:12'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'target.required' => 'Elige la película o el episodio de este video.',
            'source_url.required_without' => 'Sube un archivo o escribe la dirección del video.',
            'video_file.max' => 'El archivo supera los 38 MB. Usa una dirección de streaming para videos grandes.',
        ];
    }

    /** La película o el episodio elegido. El formulario lo envía como "movie:12". */
    public function targetModel(): Movie|Episode
    {
        [$type, $id] = explode(':', $this->validated('target'));

        return $type === 'movie' ? Movie::findOrFail($id) : Episode::findOrFail($id);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'subtitle_languages' => $this->input('subtitle_languages', []),
        ]);
    }
}
