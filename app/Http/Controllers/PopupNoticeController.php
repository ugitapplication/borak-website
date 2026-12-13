<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\PopupNotice;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PopupNoticeController extends Controller
{
    /**
     * Open a published popup notice's PDF in the browser's own PDF
     * viewer (embedded in the popup). The exact same checks as download:
     * the notice must be live and the file public. Preview is never a
     * way around those checks — only the presentation differs (inline,
     * not attachment).
     */
    public function preview(PopupNotice $notice): StreamedResponse
    {
        $media = $this->resolvePublicFile($notice);

        $disk = Storage::disk($media->disk);

        abort_unless($disk->exists($media->path), 404);

        return $disk->response($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => 'inline; filename="'.$media->original_name.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Download a published popup notice's PDF. The file itself is
     * streamed from storage and the underlying path is never revealed.
     * A Private file is never downloadable through this route, even when
     * the notice itself is published — visibility is the only thing
     * standing between a private upload and the public internet.
     */
    public function download(PopupNotice $notice): StreamedResponse
    {
        $media = $this->resolvePublicFile($notice);

        $disk = Storage::disk($media->disk);

        abort_unless($disk->exists($media->path), 404);

        return $disk->download($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Admin preview of a notice's PDF, published or not. The only gate
     * is the `popup_notices.view` permission — the same gate the
     * Filament list uses — so an editor can check the PDF they attached
     * to a draft instead of getting the public route's 404. File
     * visibility does not block an admin: visibility protects the file
     * from the public internet, not from an authorised editor. The
     * public preview route keeps its live check untouched.
     */
    public function adminPreview(PopupNotice $notice): StreamedResponse
    {
        Gate::authorize('view', $notice);

        $media = $this->resolveAdminFile($notice);

        $disk = Storage::disk($media->disk);

        abort_unless($disk->exists($media->path), 404);

        return $disk->response($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => 'inline; filename="'.$media->original_name.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Admin download of a notice's PDF, published or not — the same
     * permission-checked file access as adminPreview.
     */
    public function adminDownload(PopupNotice $notice): StreamedResponse
    {
        Gate::authorize('view', $notice);

        $media = $this->resolveAdminFile($notice);

        $disk = Storage::disk($media->disk);

        abort_unless($disk->exists($media->path), 404);

        return $disk->download($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * The file behind a notice for an authorised admin: the record
     * must have a PDF attached. Live state and file visibility are
     * deliberately not checked here — the `view` gate is the check.
     */
    private function resolveAdminFile(PopupNotice $notice): Media
    {
        $media = $notice->pdfFile;

        abort_unless($media !== null, 404);

        return $media;
    }

    /**
     * The shared gate for download and preview: the notice must be
     * live right now, and the file must exist and be public.
     */
    private function resolvePublicFile(PopupNotice $notice): Media
    {
        abort_unless($notice->isLiveNow(), 404);

        $media = $notice->pdfFile;

        abort_unless($media !== null, 404);
        abort_unless($media->isPublic(), 403);

        return $media;
    }
}
