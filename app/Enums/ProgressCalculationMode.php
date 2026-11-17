<?php

namespace App\Enums;

/**
 * How a project's overall construction progress is determined.
 *
 * Manual    — the value entered by management is authoritative.
 * Automatic — derived from weighted active work items.
 *
 * This is independent of ProjectStatus (lifecycle) and PublicationStatus.
 */
enum ProgressCalculationMode: string
{
    case Manual = 'manual';
    case Automatic = 'automatic';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Automatic => 'Automatic',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Manual->value => self::Manual->label(),
            self::Automatic->value => self::Automatic->label(),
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
