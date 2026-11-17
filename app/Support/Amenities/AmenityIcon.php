<?php

namespace App\Support\Amenities;

/**
 * Curated icon vocabulary for public amenities.
 *
 * Stored values are these stable keys, never free-form markup. The public
 * Blade component renders only known keys, so an edited or legacy database
 * value can never inject SVG/HTML.
 */
enum AmenityIcon: string
{
    case Parking = 'parking';
    case Pool = 'pool';
    case Gym = 'gym';
    case Garden = 'garden';
    case Security = 'security';
    case Lift = 'lift';
    case Power = 'power';
    case Water = 'water';
    case FireSafety = 'fire_safety';
    case Community = 'community';
    case Children = 'children';
    case Wifi = 'wifi';
    case Cctv = 'cctv';
    case Prayer = 'prayer';
    case Clubhouse = 'clubhouse';
    case Playground = 'playground';

    public function label(): string
    {
        return match ($this) {
            self::Parking => 'Parking',
            self::Pool => 'Swimming pool',
            self::Gym => 'Gym',
            self::Garden => 'Garden / landscaping',
            self::Security => 'Security',
            self::Lift => 'Lift',
            self::Power => 'Power backup',
            self::Water => 'Water supply',
            self::FireSafety => 'Fire safety',
            self::Community => 'Community space',
            self::Children => 'Children’s area',
            self::Wifi => 'Wi-Fi',
            self::Cctv => 'CCTV',
            self::Prayer => 'Prayer room',
            self::Clubhouse => 'Clubhouse',
            self::Playground => 'Playground',
        };
    }

    /**
     * Trusted inline SVG body (24×24 viewBox) used by the public component.
     * Keys that are absent from the database are simply not rendered.
     */
    public function svgBody(): string
    {
        return match ($this) {
            self::Parking => '<path d="M7 4h6a4 4 0 0 1 0 8h-3.5v8H7V4Zm2.5 2.5v3h3.5a1.5 1.5 0 0 0 0-3H9.5Z"/>',
            self::Pool => '<path d="M4 6a2 2 0 1 1 4 0 2 2 0 0 1-4 0Zm2 4.5c2.5 0 4 1.5 6 1.5s3.5-1.5 6-1.5v2c-2.5 0-4 1.5-6 1.5s-3.5-1.5-6-1.5v-2Zm0 5c2.5 0 4 1.5 6 1.5s3.5-1.5 6-1.5v2c-2.5 0-4 1.5-6 1.5s-3.5-1.5-6-1.5v-2Z"/>',
            self::Gym => '<path d="M3 9h2v6H3V9Zm16 0h2v6h-2V9ZM6 7h2v10H6V7Zm10 0h2v10h-2V7ZM9 10.5h6v3H9v-3Z"/>',
            self::Garden => '<path d="M12 3c3 2.5 5 5.5 5 9a5 5 0 0 1-10 0c0-3.5 2-6.5 5-9Zm0 3.2c-1.8 1.9-3 3.9-3 5.8a3 3 0 0 0 6 0c0-1.9-1.2-3.9-3-5.8ZM11 17h2v4h-2v-4Z"/>',
            self::Security => '<path d="M12 2.5 20 6v6c0 4.6-3.2 8-8 9.5C7.2 20 4 16.6 4 12V6l8-3.5Zm0 2.2L6 7.3V12c0 3.5 2.3 6 6 7.3 3.7-1.3 6-3.8 6-7.3V7.3l-6-2.6Z"/>',
            self::Lift => '<path d="M4 3h16v18H4V3Zm2 2v14h12V5H6Zm2.5 6 2-2.5 2 2.5h-4Zm7 2-2 2.5-2-2.5h4Z"/>',
            self::Power => '<path d="M13 2 4 14h6l-1 8 9-12h-6l1-8Z"/>',
            self::Water => '<path d="M12 2.5c3.3 4 6 7.4 6 11a6 6 0 0 1-12 0c0-3.6 2.7-7 6-11Zm0 2.9c-2.4 3-4 5.5-4 8.1a4 4 0 0 0 8 0c0-2.6-1.6-5.1-4-8.1Z"/>',
            self::FireSafety => '<path d="M13 2c.5 4-2 5.5-3.5 7.5C8 11.5 7 13 7 15a5 5 0 0 0 10 0c0-1.7-.6-3.2-1.7-4.7-.8 1.6-2 2.2-3.3 2.7.6-3.5 1.6-7.5 1-11Zm-1 16a3 3 0 0 1-3-3c0-1.2.6-2.3 1.6-3.4.3 1 .9 1.6 1.7 2.1.7.5 1.1 1 1.1 1.8A1.6 1.6 0 0 1 12 18Z"/>',
            self::Community => '<path d="M8 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm8 0a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM2 19c0-3 2.7-5 6-5s6 2 6 5H2Zm12.5 0c-.2-2.2-1.3-4-3-5 1-.4 2-.6 3-.6 3.3 0 6 2 6 5h-6Z"/>',
            self::Children => '<path d="M12 3a3 3 0 1 1 0 6 3 3 0 0 1 0-6Zm-5 16v-3.5C7 13 9 11 12 11s5 2 5 4.5V19h-2v-3.5c0-1.6-1.3-2.5-3-2.5s-3 .9-3 2.5V19H7Z"/>',
            self::Wifi => '<path d="M12 18.5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 14c1.7 0 3.2.7 4.3 1.8l-1.4 1.4A4.1 4.1 0 0 0 12 16c-1.1 0-2.1.4-2.9 1.2l-1.4-1.4A6.1 6.1 0 0 1 12 14Zm0-4c2.8 0 5.3 1.1 7.1 2.9l-1.4 1.4A8.1 8.1 0 0 0 12 12a8.1 8.1 0 0 0-5.7 2.3l-1.4-1.4A10.1 10.1 0 0 1 12 10Zm0-4c3.9 0 7.4 1.6 10 4.1l-1.4 1.4A12.1 12.1 0 0 0 12 8 12.1 12.1 0 0 0 3.4 11.5L2 10.1A14.1 14.1 0 0 1 12 6Z"/>',
            self::Cctv => '<path d="M3 7.5 15 4l1.5 5L5 12.5 3 7.5Zm13.7 3.4 3.6-1 .9 3.2-3.6 1-.9-3.2ZM8.5 14l4 1.2-1 3.3H15v2H6v-2h3.5l-1-3.5Z"/>',
            self::Prayer => '<path d="M12 2.5c1.7 0 3 1.3 3 3 0 2-2 2.5-2 4.5h-2c0-2-2-2.5-2-4.5 0-1.7 1.3-3 3-3ZM7 12h10v3.5c0 2.5-2.2 4.5-5 4.5s-5-2-5-4.5V12Z"/>',
            self::Clubhouse => '<path d="M3 10 12 3l9 7v10h-6v-6H9v6H3V10Zm2 1.6V18h2v-6h10v6h2v-6.4l-7-5.4-7 5.4Z"/>',
            self::Playground => '<path d="M5 20V9l2-4 2 4v11H7v-4H6v4H5Zm5 0v-6l2-3 2 3v6h-4Zm5 0V8l2-4 2 4v12h-2v-5h-1v5h-1Z"/>',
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

    public static function fromStored(?string $value): ?self
    {
        return filled($value) ? self::tryFrom((string) $value) : null;
    }
}
