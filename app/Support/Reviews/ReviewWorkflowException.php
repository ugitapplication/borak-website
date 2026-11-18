<?php

namespace App\Support\Reviews;

use RuntimeException;

/**
 * Raised when a review action cannot be performed (no pending submission,
 * self-review, blank feedback, ...). Filament actions catch it and surface
 * the message as a notification; the request is aborted without writing
 * anything.
 */
final class ReviewWorkflowException extends RuntimeException {}
