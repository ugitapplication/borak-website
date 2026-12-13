<?php

namespace App\Support\Media;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;

/**
 * Raised when a referenced media record is modified in a way its
 * references do not allow (deletion, visibility change). The exception
 * carries the list of human-readable references so callers can explain
 * exactly what blocks the operation.
 */
class MediaInUseException extends \RuntimeException implements Arrayable
{
    /**
     * @param  Collection<int, string>  $referencedBy
     */
    public function __construct(public readonly Collection $referencedBy)
    {
        parent::__construct(
            'Media is referenced and cannot be modified: '.$referencedBy->implode(', '),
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
