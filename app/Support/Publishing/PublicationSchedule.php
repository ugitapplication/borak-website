<?php

namespace App\Support\Publishing;

use App\Enums\PublicationStatus;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Converts publication datetimes between the admin-facing publication
 * timezone and the application timezone (UTC) that is persisted.
 *
 * The database always receives UTC so comparisons with `now()` and the
 * published scope stay unambiguous, while administrators see and enter
 * wall-clock times in config('publishing.timezone') (Asia/Dhaka by default).
 */
final class PublicationSchedule
{
    public const STORAGE_FORMAT = 'Y-m-d H:i:s';

    public static function timezone(): string
    {
        return (string) config('publishing.timezone', 'Asia/Dhaka');
    }

    /**
     * Parse an admin datetime value in the publication timezone into UTC.
     */
    public static function toUtc(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->utc();
        }

        if (blank($value)) {
            return null;
        }

        $value = trim((string) $value);

        try {
            return CarbonImmutable::parse($value, self::timezone())->utc();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Format a stored UTC datetime for display and form input.
     */
    public static function toLocalString(?DateTimeInterface $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return CarbonImmutable::instance($value)
            ->setTimezone(self::timezone())
            ->format(self::STORAGE_FORMAT);
    }

    public static function isFuture(?DateTimeInterface $value, ?DateTimeInterface $now = null): bool
    {
        if ($value === null) {
            return false;
        }

        $now = $now === null
            ? CarbonImmutable::now()
            : CarbonImmutable::instance($now);

        return CarbonImmutable::instance($value)->gt($now);
    }

    /**
     * Convert the form's virtual `scheduled_for` field into the persisted
     * `published_at` column, for the PublicationStatus-based record types
     * (people, committees, investor documents, governance pages).
     *
     * Pages and projects have their own copies of this conversion inside
     * their Prepares* traits, because they also normalise a Published
     * save; the flag and review types leave Published and Draft to the
     * model hooks, so only the Scheduled branch lives here.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalizeScheduledPublication(array $data, string $statusKey = 'publication_status'): array
    {
        $status = PublicationStatus::fromInput($data[$statusKey] ?? null, PublicationStatus::Draft)
            ?? PublicationStatus::Draft;
        $scheduledFor = $data['scheduled_for'] ?? null;

        unset($data['scheduled_for']);

        if ($status !== PublicationStatus::Scheduled) {
            return $data;
        }

        $utc = self::toUtc($scheduledFor);

        if ($utc === null) {
            throw ValidationException::withMessages([
                'data.scheduled_for' => 'Choose the date and time when this should be published.',
            ]);
        }

        if (! self::isFuture($utc)) {
            throw ValidationException::withMessages([
                'data.scheduled_for' => 'The scheduled publication time must be in the future.',
            ]);
        }

        $data['published_at'] = $utc;

        return $data;
    }
}
