<?php

namespace App\Services;

use App\Models\VideoSource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Guarda los archivos del catálogo y construye sus enlaces.
 *
 * Las imágenes y subtítulos son públicos ("/storage/..."). Los videos se guardan
 * en el disco privado ("private:...") y solo se entregan con un enlace firmado.
 */
class MediaStorage
{
    public const PRIVATE_PREFIX = 'private:';

    private const LINK_HOURS = 6;

    public function storeImage(UploadedFile $file): string
    {
        return '/storage/'.$file->store('catalog/images', 'public');
    }

    /** Cambia los archivos de un formulario validado por su referencia, p. ej. poster_file => poster_url. */
    public function replaceWithUploads(array $data, array $fields): array
    {
        foreach ($fields as $file => $column) {
            if (($data[$file] ?? null) instanceof UploadedFile) {
                $data[$column] = $this->storeImage($data[$file]);
            }
            unset($data[$file]);
        }

        return $data;
    }

    public function storeVideo(UploadedFile $file): string
    {
        return self::PRIVATE_PREFIX.$file->store('catalog/videos', 'local');
    }

    /** Los navegadores solo leen WebVTT, así que los SRT se convierten al subirlos. */
    public function storeSubtitle(UploadedFile $file): string
    {
        $path = 'catalog/subtitles/'.Str::random(40).'.vtt';
        Storage::disk('public')->put($path, $this->toWebVtt($file->getContent()));

        return '/storage/'.$path;
    }

    public function url(?string $path): ?string
    {
        return $path && str_starts_with($path, '/storage/') ? url($path) : $path;
    }

    public function playbackUrl(VideoSource $source): ?string
    {
        if (! $this->isPrivate($source->source_url)) {
            return $this->url($source->source_url);
        }

        // La firma es relativa para que siga siendo válida detrás de un proxy.
        return url(URL::temporarySignedRoute(
            'media.video', now()->addHours(self::LINK_HOURS), ['video' => $source->id], absolute: false,
        ));
    }

    /** Ruta absoluta del video privado, o null si no es privado o ya no existe. */
    public function privateVideoPath(VideoSource $source): ?string
    {
        if (! $this->isPrivate($source->source_url)) {
            return null;
        }
        $path = Str::after($source->source_url, self::PRIVATE_PREFIX);

        return Storage::disk('local')->exists($path) ? Storage::disk('local')->path($path) : null;
    }

    /** Borra el archivo de un video privado. Las URL externas no se tocan. */
    public function deleteVideo(?string $sourceUrl): void
    {
        if ($this->isPrivate($sourceUrl)) {
            Storage::disk('local')->delete(Str::after($sourceUrl, self::PRIVATE_PREFIX));
        }
    }

    public function isPrivate(?string $path): bool
    {
        return $path !== null && str_starts_with($path, self::PRIVATE_PREFIX);
    }

    /** Convierte un video público antiguo en privado. Devuelve la nueva referencia. */
    public function makePrivate(string $publicUrl): ?string
    {
        $path = Str::after($publicUrl, '/storage/');
        $stream = Storage::disk('public')->readStream($path);
        if (! $stream) {
            return null;
        }
        $copied = Storage::disk('local')->writeStream($path, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }

        return $copied ? self::PRIVATE_PREFIX.$path : null;
    }

    private function toWebVtt(string $content): string
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        if (str_starts_with($content, 'WEBVTT')) {
            return $content;
        }
        $content = str_replace(["\r\n", "\r"], "\n", $content);

        return "WEBVTT\n\n".preg_replace('/(\d{2}:\d{2}:\d{2}),(\d{3})/', '$1.$2', $content);
    }
}
