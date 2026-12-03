<?php

return [
    'after_or_equal' => 'La fecha de :attribute debe ser igual o posterior a la de :date.',
    'between' => ['numeric' => 'Escribe un valor de :attribute entre :min y :max.'],
    'boolean' => 'El valor de :attribute no es válido.',
    'confirmed' => 'Las contraseñas no coinciden.',
    'current_password' => 'La contraseña actual no es correcta.',
    'date' => 'La fecha de :attribute no es válida.',
    'email' => 'Escribe un correo válido.',
    'exists' => 'El valor elegido en :attribute ya no existe.',
    'extensions' => 'El archivo de :attribute debe ser :values.',
    'image' => 'El archivo de :attribute debe ser una imagen.',
    'integer' => 'Escribe un número entero en :attribute.',
    'max' => [
        'numeric' => 'El valor de :attribute no puede ser mayor que :max.',
        'file' => 'El archivo de :attribute supera los :max KB.',
        'string' => 'El texto de :attribute supera los :max caracteres.',
        'array' => 'Hay más de :max elementos en :attribute.',
    ],
    'mimes' => 'El archivo de :attribute debe ser :values.',
    'min' => [
        'numeric' => 'El valor de :attribute debe ser :min o mayor.',
        'string' => 'Escribe al menos :min caracteres en :attribute.',
    ],
    'regex' => 'El valor de :attribute no es válido.',
    'required' => 'Falta completar :attribute.',
    'required_without' => 'Falta completar :attribute.',
    'string' => 'El valor de :attribute no es válido.',
    'unique' => 'Ese valor de :attribute ya está en uso.',
    'uploaded' => 'No se pudo subir el archivo de :attribute. Puede ser demasiado grande.',
    'url' => 'Escribe en :attribute una dirección que empiece por https://.',

    'attributes' => [
        'backdrop_file' => 'imagen panorámica', 'banner_file' => 'imagen panorámica', 'cover_file' => 'imagen de portada',
        'current_password' => 'contraseña actual', 'email' => 'correo', 'ends_at' => 'fin', 'episode_number' => 'número de episodio',
        'first_air_year' => 'año de estreno', 'first_name' => 'nombre', 'image_file' => 'imagen', 'language_code' => 'idioma',
        'last_name' => 'apellido', 'name' => 'nombre', 'password' => 'contraseña', 'poster_file' => 'cartel', 'provider' => 'proveedor',
        'rating' => 'clasificación', 'release_year' => 'año', 'runtime_minutes' => 'duración', 'season_number' => 'número de temporada',
        'sort_order' => 'orden', 'starts_at' => 'inicio', 'still_file' => 'imagen del episodio', 'subtitle_file' => 'subtítulos',
        'synopsis' => 'sinopsis', 'title' => 'título', 'trailer_url' => 'tráiler', 'video_file' => 'video',
    ],
];
