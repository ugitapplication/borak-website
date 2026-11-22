<?php

namespace App\Enums;

enum EnquiryPurpose: string
{
    case Enquire = 'enquire';
    case SiteVisit = 'site_visit';

    public function label(): string
    {
        return match ($this) {
            self::Enquire => 'Enquire',
            self::SiteVisit => 'Book a site visit',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Enquire->value => self::Enquire->label(),
            self::SiteVisit->value => self::SiteVisit->label(),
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
