<?php

namespace App\Http\Controllers;

use App\Models\VideoSource;
use App\Services\MediaStorage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaController extends Controller
{
    /** Entrega un video privado. La ruta exige una firma vigente; admite saltos (Range). */
    public function video(VideoSource $video, MediaStorage $media): BinaryFileResponse
    {
        $path = $media->privateVideoPath($video);
        abort_if(! $video->is_active || $path === null, 404);

        return response()->file($path, ['Cache-Control' => 'private, max-age=3600']);
    }
}
