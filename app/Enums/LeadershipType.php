<?php

namespace App\Enums;

enum LeadershipType: string
{
    case Board = 'board';
    case Executive = 'executive';
    case Advisor = 'advisor';

    public function label(): string
    {
        return match ($this) {
            self::Board => 'Board of Directors',
            self::Executive => 'Executive Management',
            self::Advisor => 'Advisor',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Board => 'Board',
            self::Executive => 'Executive',
            self::Advisor => 'Advisor',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Board->value => self::Board->label(),
            self::Executive->value => self::Executive->label(),
            self::Advisor->value => self::Advisor->label(),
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
