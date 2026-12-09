<?php

namespace App\Enums;

enum ProjectType: string
{
    case Apartment = 'apartment';
    case Land = 'land';
    case Commercial = 'commercial';
    case Condominium = 'condominium';

    public function label(): string
    {
        return match ($this) {
            self::Apartment => 'Apartment',
            self::Land => 'Land',
            self::Commercial => 'Commercial',
            self::Condominium => 'Condominium',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Apartment->value => self::Apartment->label(),
            self::Land->value => self::Land->label(),
            self::Commercial->value => self::Commercial->label(),
            self::Condominium->value => self::Condominium->label(),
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
