<?php

namespace App\Enums;

enum LandAreaUnit: string
{
    case Sqft = 'sqft';
    case Katha = 'katha';
    case Acre = 'acre';

    public function label(): string
    {
        return match ($this) {
            self::Sqft => 'Square feet',
            self::Katha => 'Katha',
            self::Acre => 'Acre',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Sqft->value => self::Sqft->label(),
            self::Katha->value => self::Katha->label(),
            self::Acre->value => self::Acre->label(),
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
