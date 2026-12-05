<?php

namespace App\Enums;

enum EnquiryPurpose: string
{
    case Enquire = 'enquire';
    case SiteVisit = 'site_visit';
    case Landowner = 'landowner';
    // Book a call (ERA port, Phase 5): the book-a-call modal's
    // purpose — a visitor asking the sales team to phone them back.
    // A distinct purpose so the inbox can tell a call request from
    // a general enquiry at a glance.
    case Call = 'call';

    public function label(): string
    {
        return match ($this) {
            self::Enquire => 'Enquire',
            self::SiteVisit => 'Book a site visit',
            self::Landowner => 'Landowner (joint venture)',
            self::Call => 'Book a call',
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
            self::Landowner->value => self::Landowner->label(),
            self::Call->value => self::Call->label(),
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
