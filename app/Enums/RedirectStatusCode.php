<?php

namespace App\Enums;

enum RedirectStatusCode: int
{
    case PermanentlyMoved = 301;
    case TemporarilyMoved = 302;
    case Gone = 410;

    public function label(): string
    {
        return match ($this) {
            self::PermanentlyMoved => '301 — Moved permanently',
            self::TemporarilyMoved => '302 — Moved temporarily',
            self::Gone => '410 — Gone (retired)',
        };
    }

    public function isGone(): bool
    {
        return $this === self::Gone;
    }

    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        return array_combine(
            array_map(static fn (self $case): int => $case->value, self::cases()),
            array_map(static fn (self $case): string => $case->label(), self::cases()),
        );
    }

    public static function fromInput(mixed $value, ?self $default = null): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            return self::tryFrom((int) $value) ?? $default;
        }

        return $default;
    }
}
