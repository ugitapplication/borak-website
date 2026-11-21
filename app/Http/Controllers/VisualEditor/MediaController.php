<?php

namespace App\Http\Controllers\VisualEditor;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Media listing for the Visual Editor media picker.
 *
 * Returns public image media authorized for the current user. The editor
 * reuses the existing Media Library — no new media storage or upload
 * infrastructure is introduced. Uploading new files is out of scope for
 * VE-5; this endpoint only exposes existing authorized media for selection.
 */
final class MediaController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()->can(Permissions::MEDIA_VIEW), 403);

        $query = Media::query()
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->orderByDesc('created_at');

        $search = $request->string('search');
        if ($search->isNotEmpty()) {
            $query->where(function ($q) use ($search) {
                $q->where('original_name', 'like', '%'.$search->value().'%')
                    ->orWhere('title', 'like', '%'.$search->value().'%');
            });
        }

        $media = $query->limit(50)->get()->map(function (Media $m): array {
            return [
                'id' => (int) $m->getKey(),
                'uuid' => (string) $m->uuid,
                'title' => $m->title,
                'original_name' => $m->original_name,
                'mime_type' => $m->mime_type,
                'size' => (int) $m->size,
                'width' => (int) $m->width,
                'height' => (int) $m->height,
                'alt_text' => $m->alt_text,
                'url' => $m->isPublic() ? $m->path : null,
                'created_at' => $m->created_at?->toISOString(),
            ];
        });

        return response()->json([
            'media' => array_values($media),
        ]);
    }
}
