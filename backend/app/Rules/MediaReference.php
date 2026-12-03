<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Acepta una URL http(s) o un archivo del almacenamiento público de Cine360. */
class MediaReference implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $isUrl = filter_var($value, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $value);

        if (! str_starts_with((string) $value, '/storage/') && ! $isUrl) {
            $fail('Escribe una dirección que empiece por https:// o sube un archivo.');
        }
    }
}
