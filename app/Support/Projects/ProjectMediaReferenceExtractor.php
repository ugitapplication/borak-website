<?php

namespace App\Support\Projects;

use App\Support\Pages\PageMediaReferenceExtractor;
use Illuminate\Validation\ValidationException;

/**
 * Extracts and validates the Media IDs embedded in a project's stored HTML.
 *
 * Thin project-specific wrapper over the Page extractor: the full parsing,
 * de-duplication, row-locking and public-image checks are preserved as-is.
 * Only the validation key (so the error lands on the detailed_description
 * field) and the wording are project-specific. Page behavior is unchanged.
 */
final class ProjectMediaReferenceExtractor
{
    /**
     * Key used for user-facing validation errors, matching the Filament form
     * state path so the message appears on the detailed_description field.
     */
    public const VALIDATION_KEY = 'data.detailed_description';

    public const REFERENCE_FIELD = 'description';

    private const INVALID_MESSAGE = 'Detailed description contains an invalid image reference. Remove or replace it before saving.';

    private const UNAVAILABLE_MESSAGE = 'Detailed description references an image that is missing, private, not an image, or deleted. Remove or replace it before saving.';

    public function __construct(
        private readonly PageMediaReferenceExtractor $pageExtractor,
    ) {}

    /**
     * @return array<int, int> validated, de-duplicated, ascending Media IDs
     *
     * @throws ValidationException when any reference is malformed or resolves
     *                             to anything other than a public image
     */
    public function extract(string $html): array
    {
        try {
            return $this->pageExtractor->extract($html);
        } catch (ValidationException $exception) {
            throw $this->translate($exception);
        }
    }

    /**
     * Map the Page-worded error to the project field key and message.
     */
    private function translate(ValidationException $exception): ValidationException
    {
        $original = $exception->errors()[PageMediaReferenceExtractor::VALIDATION_KEY][0] ?? '';

        $message = str_contains($original, 'missing, private')
            ? self::UNAVAILABLE_MESSAGE
            : self::INVALID_MESSAGE;

        return ValidationException::withMessages([
            self::VALIDATION_KEY => $message,
        ]);
    }
}
