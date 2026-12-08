<?php

namespace App\Http\Controllers\VisualEditor;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Support\Media\MediaStorageService;
use App\Support\Media\MediaValidationException;
use App\Support\Permissions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * Upload and URL-import endpoints for the Visual Editor media picker.
 *
 * Both create a public image through the central MediaStorageService —
 * the same path the Media Library admin uses — so validation, variant
 * generation and storage stay in one place. The picker only ever lists
 * public images, so everything created here is public.
 */
final class MediaUploadController extends Controller
{
    /**
     * Raster image MIME types the picker accepts. SVG is deliberately
     * excluded (config/media.php: it can carry scripts and must never be
     * rendered inline by the CMS), and PDFs are documents, not images.
     *
     * @var array<string, string> MIME type => extension
     */
    private const IMAGE_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    public function __construct(
        private readonly MediaStorageService $storage,
    ) {}

    /**
     * Store one uploaded image file as public media.
     */
    public function upload(Request $request): JsonResponse
    {
        abort_unless($request->user()->can(Permissions::MEDIA_UPLOAD), 403);

        // Same cap as the Media Library (config/media.php) — the storage
        // service enforces it again, this keeps the 422 message honest.
        $maxKilobytes = (int) ceil(config('media.max_file_size', 50 * 1024 * 1024) / 1024);

        $validated = $request->validate([
            'file' => ['required', 'file', 'image', 'max:'.$maxKilobytes],
        ]);

        /** @var UploadedFile $file */
        $file = $validated['file'];

        try {
            $media = $this->storage->store($file, [
                'visibility' => Media::VISIBILITY_PUBLIC,
            ], $request->user());
        } catch (MediaValidationException $e) {
            throw ValidationException::withMessages(['file' => $e->messages]);
        }

        return response()->json([
            'media' => MediaController::present($media),
        ], 201);
    }

    /**
     * Download an image from a URL and store it as public media.
     *
     * Only http/https URLs are fetched, and only raster image responses
     * are accepted. The downloaded bytes are re-validated by the storage
     * service exactly like an upload (MIME, dimensions, size), so a URL
     * that does not actually serve an image is rejected.
     */
    public function fromUrl(Request $request): JsonResponse
    {
        abort_unless($request->user()->can(Permissions::MEDIA_UPLOAD), 403);

        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048', 'url'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $url = (string) $validated['url'];

        $this->assertFetchableUrl($url);

        $maxBytes = (int) config('media.max_file_size', 50 * 1024 * 1024);
        $maxLabel = number_format($maxBytes / 1024 / 1024, 1).' MB';

        $tempPath = tempnam(sys_get_temp_dir(), 'borak-media-');

        if ($tempPath === false) {
            return response()->json([
                'message' => 'Could not download an image from that URL.',
            ], 422);
        }

        // Download straight to a temp file (Guzzle sink): the body never
        // sits in memory, so a server that lies about (or omits) its
        // Content-Length cannot OOM the worker. Deliberately no
        // `stream => true`: the PHP stream handler's TLS stack is
        // unreliable in this environment (intermittent "wrong version
        // number" handshake failures), while the cURL handler works.
        try {
            $response = Http::timeout(10)->withOptions(['sink' => $tempPath])->get($url);
        } catch (ConnectionException) {
            @unlink($tempPath);

            return response()->json([
                'message' => 'Could not download an image from that URL.',
            ], 422);
        }

        if (! $response->successful()) {
            @unlink($tempPath);

            return response()->json([
                'message' => 'Could not download an image from that URL.',
            ], 422);
        }

        $contentType = strtolower(trim(explode(';', $response->header('Content-Type'))[0]));

        if (! array_key_exists($contentType, self::IMAGE_TYPES)) {
            @unlink($tempPath);

            return response()->json([
                'message' => 'That URL does not serve a supported image (JPG, PNG, WebP or GIF).',
            ], 422);
        }

        $contentLength = $response->header('Content-Length');

        if ($contentLength !== '' && (int) $contentLength > $maxBytes) {
            @unlink($tempPath);

            return response()->json([
                'message' => 'That image exceeds the maximum allowed size of '.$maxLabel.'.',
            ], 422);
        }

        // The sink wrote the body to disk: enforce the cap on what
        // actually arrived, not what the server claimed.
        if (filesize($tempPath) > $maxBytes) {
            @unlink($tempPath);

            return response()->json([
                'message' => 'That image exceeds the maximum allowed size of '.$maxLabel.'.',
            ], 422);
        }

        if (filesize($tempPath) === 0) {
            @unlink($tempPath);

            return response()->json([
                'message' => 'That URL returned an empty response.',
            ], 422);
        }

        $this->assertFetchableUrl($this->finalUrl($response, $url));

        $extension = self::IMAGE_TYPES[$contentType];
        $originalName = $this->originalNameFromUrl($url, $extension);

        $storedPath = $tempPath.'.'.$extension;

        if (! rename($tempPath, $storedPath)) {
            @unlink($tempPath);

            return response()->json([
                'message' => 'Could not download an image from that URL.',
            ], 422);
        }

        try {
            $file = new UploadedFile($storedPath, $originalName, $contentType, null, true);

            try {
                $media = $this->storage->store($file, [
                    'visibility' => Media::VISIBILITY_PUBLIC,
                    'alt_text' => $validated['alt_text'] ?? null,
                ], $request->user());
            } catch (MediaValidationException $e) {
                throw ValidationException::withMessages(['url' => $e->messages]);
            }
        } finally {
            if (is_file($storedPath)) {
                @unlink($storedPath);
            }
        }

        return response()->json([
            'media' => MediaController::present($media),
        ], 201);
    }

    /**
     * Reject URLs that must never be fetched server-side: anything that
     * is not http/https, anything without a host, and IP-literal hosts in
     * private or reserved ranges (SSRF guard for the trivial cases).
     */
    private function assertFetchableUrl(string $url): void
    {
        $parts = parse_url($url);

        if ($parts === false) {
            $parts = [];
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw ValidationException::withMessages([
                'url' => 'Enter a valid http or https image URL.',
            ]);
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            throw ValidationException::withMessages([
                'url' => 'That host is not allowed.',
            ]);
        }
    }

    /**
     * The URL the download actually came from, following redirects.
     * Guzzle records the effective URI on the response; fall back to
     * the requested URL when it is unavailable (e.g. faked responses).
     */
    private function finalUrl(Response $response, string $requestedUrl): string
    {
        $effective = (string) $response->effectiveUri();

        return $effective !== '' ? $effective : $requestedUrl;
    }

    private function originalNameFromUrl(string $url, string $extension): string
    {
        $path = (string) (parse_url($url, PHP_URL_PATH) ?? '');
        $basename = basename($path);

        if ($basename === '' || $basename === '.' || $basename === '/') {
            return 'image.'.$extension;
        }

        // Many image URLs carry no extension (e.g. /200/300): the storage
        // service matches the extension against the file's MIME type, so
        // give the download the extension its content type implies.
        $current = strtolower((string) pathinfo($basename, PATHINFO_EXTENSION));

        if (! in_array($current, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $basename .= '.'.$extension;
        }

        return mb_substr($basename, 0, 255);
    }
}
