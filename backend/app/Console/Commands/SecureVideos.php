<?php

namespace App\Console\Commands;

use App\Models\VideoSource;
use App\Services\MediaStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SecureVideos extends Command
{
    protected $signature = 'catalog:secure-videos';

    protected $description = 'Mueve al almacenamiento privado los videos subidos antes a la carpeta pública';

    public function handle(MediaStorage $media): int
    {
        $sources = VideoSource::all()->filter(fn (VideoSource $source) => str_starts_with((string) $source->source_url, '/storage/catalog/videos/'));

        foreach ($sources->groupBy('source_url') as $url => $sharing) {
            $private = $media->makePrivate($url);
            if (! $private) {
                $this->components->warn("No se encontró el archivo {$url}");

                continue;
            }
            $sharing->each->update(['source_url' => $private]);
            Storage::disk('public')->delete(Str::after($url, '/storage/'));
            $this->components->info("Protegido: {$url}");
        }

        return self::SUCCESS;
    }
}
