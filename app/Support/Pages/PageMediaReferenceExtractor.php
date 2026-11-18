<?php

namespace App\Support\Pages;

use App\Models\Media;
use Illuminate\Validation\ValidationException;

/**
 * Extracts and validates the Media IDs a Page's stored HTML references.
 *
 * The RichEditor only writes `data-media-id` from the Media Library picker,
 * but stored content is still untrusted input: it may be old, hand-edited, or
 * crafted. Every ID is therefore re-resolved against the database and must
 * point at a non-deleted, public image. Invalid references reject the whole
 * save instead of being silently dropped.
 */
final class PageMediaReferenceExtractor
{
    /**
     * Key used for user-facing validation errors, matching the Filament form
     * state path so the message appears on the content field.
     */
    public const VALIDATION_KEY = 'data.content';

    public const REFERENCE_FIELD = 'content';

    private const MEDIA_ID_ATTRIBUTE_PATTERN = '/\bdata-media-id\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+))/i';

    /**
     * @return array<int, int> validated, de-duplicated, ascending Media IDs
     *
     * @throws ValidationException when any reference is malformed or resolves
     *                             to anything other than a public image
     */
    public function extract(string $html, string $errorKey = self::VALIDATION_KEY): array
    {
        $this->guardAgainstMalformedAttributes($html, $errorKey);

        $candidates = $this->attributeValues($html);

        if ($candidates === []) {
            return [];
        }

        $ids = [];

        foreach ($candidates as $value) {
            if (preg_match('/^[1-9][0-9]*$/', $value) !== 1) {
                throw $this->invalidReference($errorKey);
            }

            $id = (int) $value;

            // Reject values that overflow the platform integer type instead
            // of silently resolving them to a different Media record.
            if ((string) $id !== $value) {
                throw $this->invalidReference($errorKey);
            }

            $ids[$id] = $id;
        }

        $ids = array_values($ids);

        // Lock rows in ascending ID order so two concurrent Page saves that
        // reference the same media in different HTML orders cannot deadlock.
        sort($ids);

        $allowed = Media::query()
            ->whereIn('id', $ids)
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->lockForUpdate()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if (count($allowed) !== count($ids)) {
            throw $this->unavailableReference($errorKey);
        }

        sort($allowed);

        return $allowed;
    }

    private function guardAgainstMalformedAttributes(string $html, string $errorKey): void
    {
        // Detect bare attribute without '=' — malformed, reject instead of silently ignoring
        // Regex matches "data-media-id" followed by something that's NOT a word character/hyphen
        // AND NOT followed by optional whitespace then '='. This excludes:
        //  - data-media-id="123" (valid)
        //  - data-media-id='123' (valid)
        //  - data-media-id=123 (valid)
        //  - data-media-id something (bare attribute) -> matched, reject
        //  - data-media-id> (bare attribute at end of tag) -> matched, reject
        //  - data-media-id- (start of longer attribute name) -> NOT matched (good)
        if (preg_match('/\\bdata-media-id(?![\\w-])(?!\\s*=)/i', $html) === 1) {
            throw $this->invalidReference($errorKey);
        }

        // Detect attribute with '=' but no value — malformed, reject instead of silently ignoring
        // Regex matches "data-media-id" followed by '=' then whitespace or end of string
        // This excludes data-media-id="123" etc. because those have non-whitespace after '='
        if (preg_match('/\\bdata-media-id\\s*=\\s*(?=\\s|>|$)/i', $html) === 1) {
            throw $this->invalidReference($errorKey);
        }
    }

    /**
     * Raw attribute values in document order, before validation. Values are
     * not trimmed: whitespace inside a quoted attribute is malformed.
     *
     * @return array<int, string>
     */
    private function attributeValues(string $html): array
    {
        if (preg_match_all(self::MEDIA_ID_ATTRIBUTE_PATTERN, $html, $matches, PREG_SET_ORDER) === false) {
            return [];
        }

        return array_map(
            static function (array $match): string {
                foreach ([1, 2, 3] as $group) {
                    if (isset($match[$group]) && $match[$group] !== '') {
                        return (string) $match[$group];
                    }
                }

                return '';
            },
            $matches,
        );
    }

    private function invalidReference(string $errorKey): ValidationException
    {
        return ValidationException::withMessages([
            $errorKey => 'Page content contains an invalid image reference. Remove or replace it before saving.',
        ]);
    }

    private function unavailableReference(string $errorKey): ValidationException
    {
        return ValidationException::withMessages([
            $errorKey => 'Page content references an image that is missing, private, not an image, or deleted. Remove or replace it before saving.',
        ]);
    }
}
