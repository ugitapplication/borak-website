<?php

namespace App\Http\Controllers\VisualEditor;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Support\Media\MediaUrlResolver;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Media listing for the Visual Editor media picker.
 *
 * Returns public image media authorized for the current user. The editor
 * reuses the existing Media Library — no new media storage infrastructure
 * is introduced. Uploads and URL imports live in MediaUploadController
 * and share this controller's present() shape.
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

        $media = $query->limit(50)->get()->map(
            static fn (Media $m): array => self::present($m),
        );

        return response()->json([
            'media' => $media->values()->all(),
        ]);
    }

    /**
     * The single JSON shape for one media item, shared by the list,
     * upload and from-URL endpoints so the picker can treat a freshly
     * created item exactly like a listed one.
     *
     * @return array{id: int, uuid: string, title: ?string, original_name: ?string, mime_type: ?string, size: int, width: int, height: int, alt_text: ?string, url: ?string, created_at: ?string}
     */
    public static function present(Media $media): array
    {
        return [
            'id' => (int) $media->getKey(),
            'uuid' => (string) $media->uuid,
            'title' => $media->title,
            'original_name' => $media->original_name,
            'mime_type' => $media->mime_type,
            'size' => (int) $media->size,
            'width' => (int) $media->width,
            'height' => (int) $media->height,
            'alt_text' => $media->alt_text,
            // A resolvable URL, not the raw storage path: the picker
            // uses this directly as an <img> src.
            'url' => $media->isPublic() ? app(MediaUrlResolver::class)->url($media) : null,
            'created_at' => $media->created_at?->toISOString(),
        ];
    }
}
