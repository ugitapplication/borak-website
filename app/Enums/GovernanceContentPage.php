<?php

namespace App\Enums;

enum GovernanceContentPage: string
{
    case CodeOfConduct = 'code_of_conduct';
    case Compliance = 'compliance';

    public function label(): string
    {
        return match ($this) {
            self::CodeOfConduct => 'Code of Conduct',
            self::Compliance => 'Compliance',
        };
    }

    /**
     * The public route that renders this page.
     */
    public function routeName(): string
    {
        return match ($this) {
            self::CodeOfConduct => 'governance.code-of-conduct',
            self::Compliance => 'governance.compliance',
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
}
