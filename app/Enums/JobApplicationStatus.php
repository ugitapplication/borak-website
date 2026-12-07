<?php

namespace App\Enums;

/**
 * Where an application sits in the HR inbox. New arrivals are
 * `new`; an HR user marks one `reviewed` once it has been read and
 * followed up (or set aside).
 */
enum JobApplicationStatus: string
{
    case New = 'new';
    case Reviewed = 'reviewed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Reviewed => 'Reviewed',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::New->value => self::New->label(),
            self::Reviewed->value => self::Reviewed->label(),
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
