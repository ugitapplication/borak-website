<?php

namespace App\Support\Media;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;

/**
 * Raised when deletion is blocked because the media is still referenced.
 */
class MediaInUseException extends \RuntimeException implements Arrayable
{
    /**
     * @param  Collection<int, string>  $referencedBy
     */
    public function __construct(public readonly Collection $referencedBy)
    {
        parent::__construct(
            'Media is referenced and cannot be deleted: '.$referencedBy->implode(', '),
        );
    }

    /**
     * @return array<int, string>
     */
    public function toArray(): array
    {
        return $this->referencedBy->values()->all();
    }
}
