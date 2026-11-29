<?php

namespace App\Support\Projects;

use Illuminate\Validation\ValidationException;

/**
 * Nearby landmarks stored as JSON:
 * [ { "name": "Hazrat Shahjalal Intl Airport", "distance": "25 min drive" }, ... ]
 */
final class ProjectLandmarks
{
    public const VALIDATION_KEY = 'data.landmarks';

    public const MAX_LANDMARKS = 12;

    /**
     * @return list<array{name: string, distance: string|null}>|null
     */
    public static function normalize(mixed $state): ?array
    {
        if ($state === null || $state === '') {
            return null;
        }

        if (! is_array($state)) {
            throw self::invalid('Landmarks must be submitted as a list.');
        }

        if (count($state) > self::MAX_LANDMARKS) {
            throw self::invalid('A project may list at most '.self::MAX_LANDMARKS.' landmarks.');
        }

        $landmarks = [];

        foreach ($state as $landmark) {
            if (! is_array($landmark)) {
                continue;
            }

            $name = trim((string) ($landmark['name'] ?? ''));
            $distance = trim((string) ($landmark['distance'] ?? ''));

            if ($name === '' && $distance === '') {
                continue;
            }

            if ($name === '') {
                throw self::invalid('Every landmark needs a name.');
            }

            $landmarks[] = [
                'name' => mb_substr($name, 0, 100),
                'distance' => $distance === '' ? null : mb_substr($distance, 0, 100),
            ];
        }

        return $landmarks === [] ? null : $landmarks;
    }

    /**
     * @return list<array{name: string, distance: string|null}>
     */
    public static function forDisplay(mixed $stored): array
    {
        if (! is_array($stored)) {
            return [];
        }

        $landmarks = [];

        foreach ($stored as $landmark) {
            if (! is_array($landmark)) {
                continue;
            }

            $name = trim((string) ($landmark['name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $distance = trim((string) ($landmark['distance'] ?? ''));

            $landmarks[] = [
                'name' => mb_substr($name, 0, 100),
                'distance' => $distance === '' ? null : mb_substr($distance, 0, 100),
            ];
        }

        return $landmarks;
    }

    private static function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages([self::VALIDATION_KEY => $message]);
    }
}
