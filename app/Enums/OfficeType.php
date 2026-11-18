<?php

namespace App\Enums;

/**
 * The role an office plays in the company's public presence.
 */
enum OfficeType: string
{
    case Registered = 'registered';
    case Corporate = 'corporate';
    case Branch = 'branch';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Registered office',
            self::Corporate => 'Corporate office',
            self::Branch => 'Branch',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Registered->value => self::Registered->label(),
            self::Corporate->value => self::Corporate->label(),
            self::Branch->value => self::Branch->label(),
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
