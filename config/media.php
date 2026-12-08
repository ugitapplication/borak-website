<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Media disks
    |--------------------------------------------------------------------------
    |
    | Visibility controls access, not indexability. Public media is served
    | from the configured public disk (requires `php artisan storage:link`
    | when using the filesystem "public" driver). Private media lives on a
    | private disk and is delivered exclusively through the authenticated
    | `media.file` route — its paths and URLs are never exposed.
    |
    */

    'disks' => [
        'public' => env('MEDIA_PUBLIC_DISK', 'public'),
        'private' => env('MEDIA_PRIVATE_DISK', 'local'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Upload limits
    |--------------------------------------------------------------------------
    |
    | max_file_size is in bytes. Image dimensions are also bounded to mitigate
    | decompression bombs: a file that decodes to more pixels than allowed is
    | rejected before variants are generated.
    |
    */

    'max_file_size' => (int) env('MEDIA_MAX_FILE_SIZE', 50 * 1024 * 1024), // 50 MB

    'max_dimensions' => [
        'width' => (int) env('MEDIA_MAX_WIDTH', 8000),
        'height' => (int) env('MEDIA_MAX_HEIGHT', 8000),
        'pixels' => (int) env('MEDIA_MAX_PIXELS', 40000000), // 40 MP
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed uploads
    |--------------------------------------------------------------------------
    |
    | SVG is deliberately excluded: it can carry scripts and must never be
    | rendered inline by the CMS. Allowed types are matched against the
    | file's actual MIME type (finfo), not only its extension.
    |
    */

    'allowed' => [
        'image' => [
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png' => ['png'],
            'image/webp' => ['webp'],
            'image/gif' => ['gif'],
        ],
        'document' => [
            'application/pdf' => ['pdf'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Image variants
    |--------------------------------------------------------------------------
    |
    | Only `thumb` and `medium` are generated in the original format,
    | synchronously at upload time. Originals are never modified. Animated
    | GIF originals are preserved as-is; their variants are generated from
    | the first (static) frame.
    |
    | `webp`, `avif` and `placeholder` are optional variants (Phase 4):
    | they are attempted at upload, but a failure to encode one — for
    | example AVIF support missing from the server's GD build — returns
    | null and never fails the upload. Views must check the file exists
    | (MediaUrlResolver::variantExists) before referencing one.
    |
    | `placeholder` is a tiny 32px image used as a low-quality placeholder
    | (blurred background) while the full image loads.
    |
    */

    'variants' => [
        'thumb' => ['width' => 200, 'height' => 200, 'fit' => 'cover'],
        'medium' => ['width' => 1280, 'height' => 960, 'fit' => 'inside'],
        'webp' => ['width' => 1280, 'height' => 960, 'fit' => 'inside', 'format' => 'webp', 'optional' => true],
        'avif' => ['width' => 1280, 'height' => 960, 'fit' => 'inside', 'format' => 'avif', 'optional' => true],
        'placeholder' => ['width' => 32, 'height' => 32, 'fit' => 'cover', 'format' => 'webp', 'optional' => true],
    ],

    'variant_quality' => (int) env('MEDIA_VARIANT_QUALITY', 82),

    /*
    |--------------------------------------------------------------------------
    | Trash retention
    |--------------------------------------------------------------------------
    |
    | Deleting media in the CMS is a soft delete, so the record (and its files)
    | stay recoverable while the page or project that used it is restored.
    | Media that has been in the trash for longer than this many days AND has
    | no remaining references may be permanently pruned with
    | `php artisan media:prune-trashed --force`.
    |
    | The 30-day default trades disk space for a full month of recoverability:
    | long enough to catch an accidental delete during a content pass, short
    | enough that a busy site does not accumulate orphaned bytes indefinitely.
    | Lower it only if disk pressure outweighs that recovery window.
    |
    | A value of 0 (or less) disables permanent pruning entirely. It never
    | means "prune everything", so a misconfigured environment cannot wipe the
    | trash by accident.
    |
    */

    'trash_retention_days' => (int) env('MEDIA_TRASH_RETENTION_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Storage paths
    |--------------------------------------------------------------------------
    */

    'originals_path' => 'media/originals',

    'variants_path' => 'media/variants',

];
