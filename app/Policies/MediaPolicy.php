<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Permissions;

class MediaPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::MEDIA_VIEW);
    }

    public function view(User $actor, Media $media): bool
    {
        return $actor->can(Permissions::MEDIA_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::MEDIA_UPLOAD);
    }

    public function update(User $actor, Media $media): bool
    {
        return $actor->can(Permissions::MEDIA_UPDATE);
    }

    public function delete(User $actor, Media $media): bool
    {
        if (! $actor->can(Permissions::MEDIA_DELETE)) {
            return false;
        }

        // Referenced media is never silently deleted — enforced here as well
        // as in the storage service, so no path can bypass the rule.
        return ! app(MediaReferenceSynchronizer::class)->hasReferences($media);
    }

    public function restore(User $actor, Media $media): bool
    {
        return $actor->can(Permissions::MEDIA_UPDATE);
    }

    public function forceDelete(User $actor, Media $media): bool
    {
        return false;
    }
}
