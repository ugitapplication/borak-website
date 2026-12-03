<?php

namespace App\Enums;

enum InvestorDocumentCategory: string
{
    case Financials = 'financials';
    case AnnualReport = 'annual-report';
    case Agm = 'agm';
    case Dividend = 'dividend';
    case Shareholding = 'shareholding';
    case Ipo = 'ipo';
    case Disclosure = 'disclosure';
    case Policy = 'policy';
    case CodeOfConduct = 'code-of-conduct';
    case Notice = 'notice';

    public function label(): string
    {
        return match ($this) {
            self::Financials => 'Audited financial statements',
            self::AnnualReport => 'Annual report',
            self::Agm => 'AGM / EGM',
            self::Dividend => 'Dividend',
            self::Shareholding => 'Shareholding pattern',
            self::Ipo => 'IPO',
            self::Disclosure => 'Disclosure',
            self::Policy => 'Policy',
            self::CodeOfConduct => 'Code of Conduct',
            self::Notice => 'Notice',
        };
    }

    /**
     * Categories rendered with the Template A document library (fiscal-year
     * sidebar, grouped by year then period). AGM, dividends and shareholding
     * keep their own templates.
     */
    public function usesDocumentLibrary(): bool
    {
        return in_array($this, [self::Financials, self::AnnualReport, self::Disclosure, self::Notice, self::Ipo], true);
    }

    /**
     * The public hub page that lists documents of this category.
     */
    public function hubRoute(): string
    {
        return match ($this) {
            self::Financials => 'investors.financials',
            self::AnnualReport => 'investors.annual-reports',
            self::Agm => 'investors.agm',
            self::Dividend => 'investors.dividends',
            self::Shareholding => 'investors.shareholding',
            self::Ipo => 'investors.ipo',
            self::Disclosure, self::Notice => 'investors.disclosures',
            self::Policy => 'governance.policies',
            self::CodeOfConduct => 'governance.code-of-conduct',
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
