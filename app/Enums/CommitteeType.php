<?php

namespace App\Enums;

enum CommitteeType: string
{
    case Audit = 'audit';
    case NominationRemuneration = 'nomination-remuneration';
    case InvestmentRisk = 'investment-risk';
    case CsrSustainability = 'csr-sustainability';

    public function label(): string
    {
        return match ($this) {
            self::Audit => 'Audit Committee',
            self::NominationRemuneration => 'Nomination & Remuneration Committee',
            self::InvestmentRisk => 'Investment & Risk Management Committee',
            self::CsrSustainability => 'CSR & Sustainability Committee',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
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
