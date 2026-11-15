<?php

namespace App\Support\Media;

use App\Models\Media;
use RuntimeException;

/**
 * Raised when Media::delete() or Media::forceDelete() is invoked directly.
 *
 * Every deletion must go through MediaStorageService::delete(), which runs
 * the reference check inside a transaction with the media row locked. The
 * authorization is scoped to that single operation on that single instance,
 * so no global state can accidentally permit another deletion.
 */
class MediaDeletionNotAuthorizedException extends RuntimeException
{
    public function __construct(Media $media)
    {
        parent::__construct(sprintf(
            'Media #%s (%s) may only be deleted through MediaStorageService::delete(); direct model deletion is refused.',
            $media->getKey(),
            $media->uuid,
        ));
    }
}
