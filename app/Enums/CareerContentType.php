<?php

namespace App\Enums;

/**
 * Which Careers section a CareerContent row belongs to. Principles
 * feed the dark accordion, benefits feed the payslip, and FAQs feed
 * the questions list. All three sections stay hidden on the public
 * page until HR adds at least one active row of the type.
 */
enum CareerContentType: string
{
    case Principle = 'principle';
    case Benefit = 'benefit';
    case Faq = 'faq';

    public function label(): string
    {
        return match ($this) {
            self::Principle => 'Principle',
            self::Benefit => 'Benefit',
            self::Faq => 'FAQ',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Principle->value => self::Principle->label(),
            self::Benefit->value => self::Benefit->label(),
            self::Faq->value => self::Faq->label(),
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
