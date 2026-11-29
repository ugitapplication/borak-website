<?php

namespace App\Support\Projects;

use App\Models\Media;
use Illuminate\Validation\ValidationException;

/**
 * Unit types stored as JSON:
 * [ { "name": "Type A", "bedrooms": 3, "bathrooms": 2,
 *     "size": "1,450 – 1,620 sq ft", "plan_media_id": 12, "note": null }, ... ]
 */
final class ProjectUnitTypes
{
    public const VALIDATION_KEY = 'data.unit_types';

    public const MAX_TYPES = 12;

    /**
     * @return list<array{name: string, bedrooms: int|null, bathrooms: int|null, size: string|null, plan_media_id: int|null, note: string|null}>|null
     */
    public static function normalize(mixed $state): ?array
    {
        if ($state === null || $state === '') {
            return null;
        }

        if (! is_array($state)) {
            throw self::invalid('Unit types must be submitted as a list.');
        }

        if (count($state) > self::MAX_TYPES) {
            throw self::invalid('A project may have at most '.self::MAX_TYPES.' unit types.');
        }

        $types = [];

        foreach ($state as $type) {
            if (! is_array($type)) {
                continue;
            }

            $name = trim((string) ($type['name'] ?? ''));

            if ($name === '') {
                $hasData = collect($type)->filter(fn ($value) => filled($value))->isNotEmpty();

                if ($hasData) {
                    throw self::invalid('Every unit type needs a name.');
                }

                continue;
            }

            $types[] = [
                'name' => mb_substr($name, 0, 100),
                'bedrooms' => self::count($type['bedrooms'] ?? null),
                'bathrooms' => self::count($type['bathrooms'] ?? null),
                'size' => self::text($type['size'] ?? null, 100),
                'plan_media_id' => self::count($type['plan_media_id'] ?? null),
                'note' => self::text($type['note'] ?? null, 255),
            ];
        }

        return $types === [] ? null : $types;
    }

    /**
     * @return list<array{name: string, bedrooms: int|null, bathrooms: int|null, size: string|null, plan_media_id: int|null, note: string|null}>
     */
    public static function forDisplay(mixed $stored): array
    {
        if (! is_array($stored)) {
            return [];
        }

        $types = [];

        foreach ($stored as $type) {
            if (! is_array($type)) {
                continue;
            }

            $name = trim((string) ($type['name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $types[] = [
                'name' => mb_substr($name, 0, 100),
                'bedrooms' => self::count($type['bedrooms'] ?? null),
                'bathrooms' => self::count($type['bathrooms'] ?? null),
                'size' => self::text($type['size'] ?? null, 100),
                'plan_media_id' => self::count($type['plan_media_id'] ?? null),
                'note' => self::text($type['note'] ?? null, 255),
            ];
        }

        return $types;
    }

    /**
     * Attach each type's public floor plan image as 'planMedia'; a private
     * or non-image reference resolves to null and renders no image.
     *
     * @param  list<array{name: string, bedrooms: int|null, bathrooms: int|null, size: string|null, plan_media_id: int|null, note: string|null}>  $types
     * @return list<array{name: string, bedrooms: int|null, bathrooms: int|null, size: string|null, plan_media_id: int|null, note: string|null, planMedia: Media|null}>
     */
    public static function withPlanMedia(array $types): array
    {
        $media = Media::query()
            ->whereIn('id', collect($types)->pluck('plan_media_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        return array_map(function (array $type) use ($media) {
            $plan = $type['plan_media_id'] !== null ? $media->get($type['plan_media_id']) : null;
            $type['planMedia'] = $plan instanceof Media && $plan->isPublic() && $plan->isImage() ? $plan : null;

            return $type;
        }, $types);
    }

    private static function count(mixed $value): ?int
    {
        return is_numeric($value) ? max(0, (int) $value) : null;
    }

    private static function text(mixed $value, int $max): ?string
    {
        $text = trim((string) ($value ?? ''));

        return $text === '' ? null : mb_substr($text, 0, $max);
    }

    private static function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages([self::VALIDATION_KEY => $message]);
    }
}
