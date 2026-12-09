<?php

namespace App\Support\Projects;

use Illuminate\Validation\ValidationException;

/**
 * Single validation/normalisation boundary for the grouped project
 * specifications JSON.
 *
 * Stored shape:
 * [
 *   { "group": "General", "items": [ { "label": "Architect", "value": "..." } ] },
 * ]
 *
 * The Filament repeater is only a UI representation; every write is
 * normalised here so keyed repeater state never leaks into JSON and malformed
 * structures are rejected instead of being persisted.
 */
final class ProjectSpecifications
{
    public const VALIDATION_KEY = 'data.specifications';

    public const MAX_GROUPS = 20;

    public const MAX_ITEMS_PER_GROUP = 50;

    public const MAX_GROUP_LENGTH = 100;

    public const MAX_LABEL_LENGTH = 100;

    public const MAX_VALUE_LENGTH = 500;

    /**
     * Normalise submitted repeater state for persistence.
     *
     * Empty groups and completely empty item rows are discarded; a partially
     * filled item (one half missing) rejects the whole save.
     *
     * @return list<array{group: string, items: list<array{label: string, value: string}>}>|null
     *
     * @throws ValidationException
     */
    public static function normalize(mixed $state): ?array
    {
        if ($state === null || $state === '') {
            return null;
        }

        if (! is_array($state)) {
            throw self::invalid('Specifications must be submitted as a list of groups.');
        }

        if (count($state) > self::MAX_GROUPS) {
            throw self::invalid('A project may have at most '.self::MAX_GROUPS.' specification groups.');
        }

        $groups = [];

        foreach ($state as $group) {
            if (! is_array($group)) {
                throw self::invalid('Each specification group must contain a name and items.');
            }

            $name = trim((string) ($group['group'] ?? ''));
            $rawItems = $group['items'] ?? [];

            if (! is_array($rawItems)) {
                throw self::invalid('Specification items must be submitted as a list.');
            }

            if (count($rawItems) > self::MAX_ITEMS_PER_GROUP) {
                throw self::invalid('A specification group may contain at most '.self::MAX_ITEMS_PER_GROUP.' items.');
            }

            $items = [];

            foreach ($rawItems as $item) {
                if (! is_array($item)) {
                    throw self::invalid('Each specification item must have a label and a value.');
                }

                $label = trim((string) ($item['label'] ?? ''));
                $value = trim((string) ($item['value'] ?? ''));

                if ($label === '' && $value === '') {
                    continue;
                }

                if ($label === '' || $value === '') {
                    throw self::invalid('Every specification item needs both a label and a value.');
                }

                $items[] = [
                    'label' => mb_substr($label, 0, self::MAX_LABEL_LENGTH),
                    'value' => mb_substr($value, 0, self::MAX_VALUE_LENGTH),
                ];
            }

            if ($name === '' && $items === []) {
                continue;
            }

            if ($name === '') {
                throw self::invalid('Every specification group needs a name.');
            }

            if ($items === []) {
                continue;
            }

            $groups[] = [
                'group' => mb_substr($name, 0, self::MAX_GROUP_LENGTH),
                'items' => $items,
            ];
        }

        return $groups === [] ? null : $groups;
    }

    /**
     * Defensive read path for stored data (which may predate validation or
     * have been written programmatically). Never throws; malformed entries
     * are omitted rather than rendered.
     *
     * @param  list<string>  $excludedLabels  Lowercased labels to drop
     *                                        (e.g. items superseded by a
     *                                        dedicated column — the
     *                                        canonical row renders from
     *                                        At-a-Glance instead).
     * @return list<array{group: string, items: list<array{label: string, value: string}>}>
     */
    public static function forDisplay(mixed $stored, array $excludedLabels = []): array
    {
        if (! is_array($stored)) {
            return [];
        }

        $excluded = array_map(mb_strtolower(...), $excludedLabels);

        $groups = [];
        $flatItems = [];

        foreach ($stored as $group) {
            if (! is_array($group)) {
                continue;
            }

            // Legacy rows written as a flat label/value list (old
            // imports) join one unnamed group instead of vanishing.
            if (! isset($group['items']) && (isset($group['label']) || isset($group['value']))) {
                $label = trim((string) ($group['label'] ?? ''));
                $value = trim((string) ($group['value'] ?? ''));

                if ($label !== '' && $value !== '' && ! in_array(mb_strtolower($label), $excluded, true)) {
                    $flatItems[] = [
                        'label' => mb_substr($label, 0, self::MAX_LABEL_LENGTH),
                        'value' => mb_substr($value, 0, self::MAX_VALUE_LENGTH),
                    ];
                }

                continue;
            }

            $name = trim((string) ($group['group'] ?? ''));
            $rawItems = $group['items'] ?? null;

            if ($name === '' || ! is_array($rawItems)) {
                continue;
            }

            $items = [];

            foreach ($rawItems as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $label = trim((string) ($item['label'] ?? ''));
                $value = trim((string) ($item['value'] ?? ''));

                if ($label === '' || $value === '') {
                    continue;
                }

                if (in_array(mb_strtolower($label), $excluded, true)) {
                    continue;
                }

                $items[] = [
                    'label' => mb_substr($label, 0, self::MAX_LABEL_LENGTH),
                    'value' => mb_substr($value, 0, self::MAX_VALUE_LENGTH),
                ];
            }

            if ($items !== []) {
                $groups[] = [
                    'group' => mb_substr($name, 0, self::MAX_GROUP_LENGTH),
                    'items' => $items,
                ];
            }
        }

        if ($flatItems !== []) {
            $groups[] = ['group' => '', 'items' => $flatItems];
        }

        return $groups;
    }

    private static function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages([self::VALIDATION_KEY => $message]);
    }
}
