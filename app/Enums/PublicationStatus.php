<?php

namespace App\Enums;

enum PublicationStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Changed = 'changed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Scheduled => 'Scheduled',
            self::Published => 'Published',
            self::Changed => 'Edits pending',
        };
    }

    /**
     * Plain-language explanation shown in the publication panel. An
     * "Edits pending" record is still live — only its latest edits are
     * waiting.
     */
    public function description(): string
    {
        return match ($this) {
            self::Draft => 'Not visible to visitors yet.',
            self::Scheduled => 'Will go live at the scheduled time.',
            self::Published => 'Live on the public site.',
            self::Changed => 'Live, but your latest edits are not live yet — press Publish changes.',
        };
    }

    /**
     * Statuses an editor may choose when saving. Changed is never
     * choosable: it is only ever the result of saving a published record.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Draft->value => self::Draft->label(),
            self::Scheduled->value => self::Scheduled->label(),
            self::Published->value => self::Published->label(),
        ];
    }

    /**
     * Every status, for table filters. Changed is filterable — an editor
     * must be able to isolate the records whose latest edits are not live
     * yet — but it is never a choosable save status (see options()).
     *
     * @return array<string, string>
     */
    public static function filterOptions(): array
    {
        return [
            self::Draft->value => self::Draft->label(),
            self::Scheduled->value => self::Scheduled->label(),
            self::Published->value => self::Published->label(),
            self::Changed->value => self::Changed->label(),
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function fromInput(mixed $value, ?self $default = null): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (! is_string($value)) {
            return $default;
        }

        return self::tryFrom($value) ?? $default;
    }
}
