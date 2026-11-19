<?php

namespace App\Support\Media;

/**
 * Raised when an upload fails validation before any file is stored.
 */
class MediaValidationException extends \RuntimeException
{
    /**
     * @param  array<int, string>  $messages
     */
    public function __construct(public readonly array $messages)
    {
        parent::__construct(implode("\n", $messages));
    }
}
