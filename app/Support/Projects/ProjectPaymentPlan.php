<?php

namespace App\Support\Projects;

use Illuminate\Validation\ValidationException;

/**
 * Payment plan stages stored as JSON:
 * [ { "label": "On booking", "percent": 20, "note": "..." }, ... ]
 */
final class ProjectPaymentPlan
{
    public const VALIDATION_KEY = 'data.payment_plan';

    public const MAX_STAGES = 12;

    /**
     * @return list<array{label: string, percent: int|null, note: string|null}>|null
     */
    public static function normalize(mixed $state): ?array
    {
        if ($state === null || $state === '') {
            return null;
        }

        if (! is_array($state)) {
            throw self::invalid('Payment plan must be submitted as a list of stages.');
        }

        if (count($state) > self::MAX_STAGES) {
            throw self::invalid('A payment plan may have at most '.self::MAX_STAGES.' stages.');
        }

        $stages = [];

        foreach ($state as $stage) {
            if (! is_array($stage)) {
                continue;
            }

            $label = trim((string) ($stage['label'] ?? ''));
            $note = trim((string) ($stage['note'] ?? ''));
            $percent = $stage['percent'] ?? null;
            $percent = $percent === '' || $percent === null ? null : (int) $percent;

            if ($label === '' && $note === '' && $percent === null) {
                continue;
            }

            if ($label === '') {
                throw self::invalid('Every payment plan stage needs a label.');
            }

            if ($percent !== null && ($percent < 0 || $percent > 100)) {
                throw self::invalid('Payment plan percentages must be between 0 and 100.');
            }

            $stages[] = [
                'label' => mb_substr($label, 0, 100),
                'percent' => $percent,
                'note' => $note === '' ? null : mb_substr($note, 0, 255),
            ];
        }

        return $stages === [] ? null : $stages;
    }

    /**
     * @return list<array{label: string, percent: int|null, note: string|null}>
     */
    public static function forDisplay(mixed $stored): array
    {
        if (! is_array($stored)) {
            return [];
        }

        $stages = [];

        foreach ($stored as $stage) {
            if (! is_array($stage)) {
                continue;
            }

            $label = trim((string) ($stage['label'] ?? ''));

            if ($label === '') {
                continue;
            }

            $percent = $stage['percent'] ?? null;
            $percent = is_numeric($percent) ? max(0, min(100, (int) $percent)) : null;
            $note = trim((string) ($stage['note'] ?? ''));

            $stages[] = [
                'label' => mb_substr($label, 0, 100),
                'percent' => $percent,
                'note' => $note === '' ? null : mb_substr($note, 0, 255),
            ];
        }

        return $stages;
    }

    private static function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages([self::VALIDATION_KEY => $message]);
    }
}
