<?php

namespace App\Enums;

enum PopupNoticeShowOn: string
{
    case Homepage = 'homepage';
    case AllPages = 'all_pages';

    public function label(): string
    {
        return match ($this) {
            self::Homepage => 'Homepage only',
            self::AllPages => 'All pages',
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
