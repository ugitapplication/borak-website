<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Support\Permissions;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaFileController extends Controller
{
    /**
     * Private media is delivered only through this route; the underlying
     * path is never revealed. Public files may also be requested here,
     * but should normally be resolved via their public storage URL.
     */
    public function show(Media $media): StreamedResponse
    {
        $actor = request()->user();

        abort_unless($actor?->can(Permissions::MEDIA_VIEW), 403);

        $disk = Storage::disk($media->disk);

        abort_unless($disk->exists($media->path), 404);

        return $disk->response($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
