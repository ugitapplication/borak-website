<?php

namespace App\Enums;

enum PopupNoticeContentType: string
{
    case Text = 'text';
    case Image = 'image';
    case Pdf = 'pdf';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Text',
            self::Image => 'Image',
            self::Pdf => 'PDF',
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
