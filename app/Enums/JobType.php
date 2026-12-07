<?php

namespace App\Enums;

/**
 * How the role is engaged. HR picks one per job; the listing offers
 * a type chip per value that has at least one open role.
 */
enum JobType: string
{
    case FullTime = 'full_time';
    case PartTime = 'part_time';
    case Contract = 'contract';
    case Internship = 'internship';

    public function label(): string
    {
        return match ($this) {
            self::FullTime => 'Full-time',
            self::PartTime => 'Part-time',
            self::Contract => 'Contract',
            self::Internship => 'Internship',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::FullTime->value => self::FullTime->label(),
            self::PartTime->value => self::PartTime->label(),
            self::Contract->value => self::Contract->label(),
            self::Internship->value => self::Internship->label(),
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
