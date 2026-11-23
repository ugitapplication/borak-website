<?php

namespace App\Support\Amenities;

/**
 * Curated, vendored icon vocabulary for public amenities.
 *
 * Geometry is taken from Lucide (https://lucide.dev, ISC licence) and is
 * rendered as inline SVG with `stroke="currentColor"`, so an icon inherits
 * the surrounding text colour and never makes a network request.
 *
 * Stored values are these stable keys, never free-form markup. The public
 * Blade components render only known keys, so an edited or legacy database
 * value can never inject SVG/HTML.
 */
enum AmenityIcon: string
{
    case Parking = 'parking';
    case Lift = 'lift';
    case Security = 'security';
    case Cctv = 'cctv';
    case FireSafety = 'fire_safety';
    case Power = 'power';
    case Water = 'water';
    case Wifi = 'wifi';
    case BackupPower = 'backup_power';
    case Gas = 'gas';
    case Pool = 'pool';
    case Gym = 'gym';
    case Garden = 'garden';
    case Community = 'community';
    case Children = 'children';
    case Prayer = 'prayer';
    case Clubhouse = 'clubhouse';
    case Playground = 'playground';
    case Lounge = 'lounge';
    case Restaurant = 'restaurant';
    case Cafe = 'cafe';
    case Retail = 'retail';
    case Pharmacy = 'pharmacy';
    case School = 'school';
    case Hospital = 'hospital';
    case Bank = 'bank';
    case Atm = 'atm';
    case Jogging = 'jogging';
    case Cycling = 'cycling';
    case Sports = 'sports';
    case Pets = 'pets';
    case Park = 'park';
    case Rooftop = 'rooftop';
    case ScenicView = 'scenic_view';
    case Spa = 'spa';
    case Laundry = 'laundry';
    case Kitchen = 'kitchen';
    case Lobby = 'lobby';
    case Concierge = 'concierge';
    case BusinessCenter = 'business_center';
    case MeetingRoom = 'meeting_room';
    case Library = 'library';
    case Clinic = 'clinic';
    case FirstAid = 'first_aid';
    case Accessibility = 'accessibility';
    case EvCharging = 'ev_charging';
    case Waste = 'waste';

    /**
     * Provenance of the vendored geometry. Shown in the admin picker so
     * editors know the icons are a licensed, offline set.
     */
    public const SOURCE = 'Lucide';

    public const LICENSE = 'ISC';

    public function label(): string
    {
        return match ($this) {
            self::Parking => 'Parking',
            self::Lift => 'Lift / elevator',
            self::Security => 'Security',
            self::Cctv => 'CCTV',
            self::FireSafety => 'Fire safety',
            self::Power => 'Electricity',
            self::Water => 'Water supply',
            self::Wifi => 'Wi-Fi',
            self::BackupPower => 'Power backup / generator',
            self::Gas => 'Gas connection',
            self::Pool => 'Swimming pool',
            self::Gym => 'Gym',
            self::Garden => 'Garden / landscaping',
            self::Community => 'Community space',
            self::Children => 'Children’s area',
            self::Prayer => 'Prayer room',
            self::Clubhouse => 'Clubhouse',
            self::Playground => 'Playground',
            self::Lounge => 'Lounge',
            self::Restaurant => 'Restaurant / dining',
            self::Cafe => 'Café',
            self::Retail => 'Shops / retail',
            self::Pharmacy => 'Pharmacy',
            self::School => 'School',
            self::Hospital => 'Hospital',
            self::Bank => 'Bank',
            self::Atm => 'ATM',
            self::Jogging => 'Jogging track',
            self::Cycling => 'Cycling track',
            self::Sports => 'Sports facility',
            self::Pets => 'Pet area',
            self::Park => 'Park',
            self::Rooftop => 'Rooftop terrace',
            self::ScenicView => 'Scenic view',
            self::Spa => 'Spa / wellness',
            self::Laundry => 'Laundry',
            self::Kitchen => 'Kitchen',
            self::Lobby => 'Lobby / entrance',
            self::Concierge => 'Concierge',
            self::BusinessCenter => 'Business centre',
            self::MeetingRoom => 'Meeting room',
            self::Library => 'Library',
            self::Clinic => 'Clinic',
            self::FirstAid => 'First aid',
            self::Accessibility => 'Accessibility',
            self::EvCharging => 'EV charging',
            self::Waste => 'Waste disposal',
        };
    }

    /**
     * Extra search terms an editor might type instead of the label.
     *
     * @return list<string>
     */
    public function keywords(): array
    {
        return match ($this) {
            self::Parking => ['car', 'garage', 'vehicle'],
            self::Lift => ['elevator'],
            self::Security => ['guard', 'safety'],
            self::Cctv => ['camera', 'surveillance'],
            self::FireSafety => ['extinguisher', 'emergency'],
            self::Power => ['electricity', 'electric'],
            self::Water => ['supply', 'tap'],
            self::BackupPower => ['generator', 'ips', 'battery'],
            self::Gas => ['lpg', 'pipeline'],
            self::Pool => ['swimming'],
            self::Gym => ['fitness', 'exercise', 'workout'],
            self::Garden => ['landscaping', 'green', 'plants'],
            self::Community => ['hall', 'meeting', 'gathering'],
            self::Children => ['kids', 'child'],
            self::Prayer => ['mosque', 'namaz', 'worship'],
            self::Clubhouse => ['club', 'hall'],
            self::Playground => ['kids', 'play'],
            self::Lounge => ['seating', 'common'],
            self::Restaurant => ['dining', 'food'],
            self::Cafe => ['coffee', 'tea'],
            self::Retail => ['shop', 'store'],
            self::Pharmacy => ['medicine', 'chemist'],
            self::School => ['education', 'students'],
            self::Hospital => ['medical', 'health'],
            self::Bank => ['finance', 'money'],
            self::Atm => ['cash', 'money'],
            self::Jogging => ['run', 'walking', 'track'],
            self::Cycling => ['bike', 'bicycle'],
            self::Sports => ['game', 'court', 'play'],
            self::Pets => ['dog', 'cat', 'animal'],
            self::Park => ['green', 'nature', 'trees'],
            self::Rooftop => ['terrace', 'roof'],
            self::ScenicView => ['panorama', 'scenery', 'lake'],
            self::Spa => ['wellness', 'sauna', 'massage'],
            self::Laundry => ['washing', 'washer', 'dryer'],
            self::Kitchen => ['cooking', 'pantry'],
            self::Lobby => ['entrance', 'reception'],
            self::Concierge => ['reception', 'service', 'front desk'],
            self::BusinessCenter => ['office', 'work', 'coworking'],
            self::MeetingRoom => ['conference', 'boardroom'],
            self::Library => ['books', 'reading', 'study'],
            self::Clinic => ['medical', 'doctor', 'health'],
            self::FirstAid => ['medical', 'emergency'],
            self::Accessibility => ['disabled', 'wheelchair', 'ramp'],
            self::EvCharging => ['electric', 'charger', 'car'],
            self::Waste => ['garbage', 'trash', 'bin', 'disposal'],
            default => [],
        };
    }

    /**
     * Everything the admin picker should match against when searching.
     */
    public function searchText(): string
    {
        return trim(implode(' ', [
            $this->label(),
            str_replace('_', ' ', $this->value),
            implode(' ', $this->keywords()),
        ]));
    }

    /**
     * Trusted inline SVG body (24×24 viewBox, Lucide stroke geometry) used by
     * the public and admin components. Keys that are absent from the database
     * are simply not rendered.
     */
    public function svgBody(): string
    {
        return match ($this) {
            self::Parking => '<path d="M9 12h4a2 2 0 0 0 0-4H9.5a.5.5 0 0 0-.5.5V16" /><rect width="18" height="18" x="3" y="3" rx="2" />',
            self::Lift => '<path d="m21 16-4 4-4-4" /><path d="M17 20V4" /><path d="m3 8 4-4 4 4" /><path d="M7 4v16" />',
            self::Security => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" /><path d="m9 12 2 2 4-4" />',
            self::Cctv => '<path d="M16.75 12h3.632a1 1 0 0 1 .894 1.447l-2.034 4.069a1 1 0 0 1-1.708.134l-2.124-2.97" /><path d="M17.106 9.053a1 1 0 0 1 .447 1.341l-3.106 6.211a1 1 0 0 1-1.342.447L3.61 12.3a2.92 2.92 0 0 1-1.3-3.91L3.69 5.6a2.92 2.92 0 0 1 3.92-1.3z" /><path d="M2 19h3.76a2 2 0 0 0 1.8-1.1L9 15" /><path d="M2 21v-4" /><path d="M7 9h.01" />',
            self::FireSafety => '<path d="M15 6.5V3a1 1 0 0 0-1-1h-2a1 1 0 0 0-1 1v3.5" /><path d="M9 18h8" /><path d="M18 3h-3" /><path d="M11 3a6 6 0 0 0-6 6v11" /><path d="M5 13h4" /><path d="M17 10a4 4 0 0 0-8 0v10a2 2 0 0 0 2 2h4a2 2 0 0 0 2-2Z" />',
            self::Power => '<path d="M15.914 4a1.5 1.5 0 0 0-2.474-1.561l-9 9A1.5 1.5 0 0 0 5.5 14h4.002a.5.5 0 0 1 .471.666L8.086 20a1.5 1.5 0 0 0 2.475 1.56l9-9A1.5 1.5 0 0 0 18.5 10h-3.997a.5.5 0 0 1-.472-.667z" />',
            self::Water => '<path d="M7 16.3c2.2 0 4-1.83 4-4.05 0-1.16-.57-2.26-1.71-3.19S7.29 6.75 7 5.3c-.29 1.45-1.14 2.84-2.29 3.76S3 11.1 3 12.25c0 2.22 1.8 4.05 4 4.05z" /><path d="M12.56 6.6A10.97 10.97 0 0 0 14 3.02c.5 2.5 2 4.9 4 6.5s3 3.5 3 5.5a6.98 6.98 0 0 1-11.91 4.97" />',
            self::Wifi => '<path d="M12 20h.01" /><path d="M2 8.82a15 15 0 0 1 20 0" /><path d="M5 12.859a10 10 0 0 1 14 0" /><path d="M8.5 16.429a5 5 0 0 1 7 0" />',
            self::BackupPower => '<path d="m11 7-3 5h4l-3 5" /><path d="M14.856 6H16a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-2.935" /><path d="M22 14v-4" /><path d="M5.14 18H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h2.936" />',
            self::Gas => '<path d="M12 3q1 4 4 6.5t3 5.5a1 1 0 0 1-14 0 5 5 0 0 1 1-3 1 1 0 0 0 5 0c0-2-1.5-3-1.5-5q0-2 2.5-4" />',
            self::Pool => '<path d="M2 12q2.5 2 5 0t5 0 5 0 5 0" /><path d="M2 19q2.5 2 5 0t5 0 5 0 5 0" /><path d="M2 5q2.5 2 5 0t5 0 5 0 5 0" />',
            self::Gym => '<path d="M17.596 12.768a2 2 0 1 0 2.829-2.829l-1.768-1.767a2 2 0 0 0 2.828-2.829l-2.828-2.828a2 2 0 0 0-2.829 2.828l-1.767-1.768a2 2 0 1 0-2.829 2.829z" /><path d="m2.5 21.5 1.4-1.4" /><path d="m20.1 3.9 1.4-1.4" /><path d="M5.343 21.485a2 2 0 1 0 2.829-2.828l1.767 1.768a2 2 0 1 0 2.829-2.829l-6.364-6.364a2 2 0 1 0-2.829 2.829l1.768 1.767a2 2 0 0 0-2.828 2.829z" /><path d="m9.6 14.4 4.8-4.8" />',
            self::Garden => '<path d="M10 10v.2A3 3 0 0 1 8.9 16H5a3 3 0 0 1-1-5.8V10a3 3 0 0 1 6 0Z" /><path d="M7 16v6" /><path d="M13 19v3" /><path d="M12 19h8.3a1 1 0 0 0 .7-1.7L18 14h.3a1 1 0 0 0 .7-1.7L16 9h.2a1 1 0 0 0 .8-1.7L13 3l-1.4 1.5" />',
            self::Community => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><path d="M16 3.128a4 4 0 0 1 0 7.744" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><circle cx="9" cy="7" r="4" />',
            self::Children => '<path d="M10 16c.5.3 1.2.5 2 .5s1.5-.2 2-.5" /><path d="M15 12h.01" /><path d="M19.38 6.813A9 9 0 0 1 20.8 10.2a2 2 0 0 1 0 3.6 9 9 0 0 1-17.6 0 2 2 0 0 1 0-3.6A9 9 0 0 1 12 3c2 0 3.5 1.1 3.5 2.5s-.9 2.5-2 2.5c-.8 0-1.5-.4-1.5-1" /><path d="M9 12h.01" />',
            self::Prayer => '<path d="M18 5h4" /><path d="M20 3v4" /><path d="M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.46.402.803a6 6 0 0 0 8.268 8.268c.344-.215.825-.004.803.401" />',
            self::Clubhouse => '<path d="M10 12h4" /><path d="M10 8h4" /><path d="M14 21v-3a2 2 0 0 0-4 0v3" /><path d="M6 10H4a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2" /><path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16" />',
            self::Playground => '<path d="M10 22V7a1 1 0 0 0-1-1H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5a1 1 0 0 0-1-1H2" /><rect x="14" y="2" width="8" height="8" rx="1" />',
            self::Lounge => '<path d="M20 9V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v3" /><path d="M2 16a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-5a2 2 0 0 0-4 0v1.5a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5V11a2 2 0 0 0-4 0z" /><path d="M4 18v2" /><path d="M20 18v2" /><path d="M12 4v9" />',
            self::Restaurant => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" /><path d="M7 2v20" /><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />',
            self::Cafe => '<path d="M10 2v2" /><path d="M14 2v2" /><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1" /><path d="M6 2v2" />',
            self::Retail => '<path d="M16 10a4 4 0 0 1-8 0" /><path d="M3.103 6.034h17.794" /><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z" />',
            self::Pharmacy => '<path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z" /><path d="m8.5 8.5 7 7" />',
            self::School => '<path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z" /><path d="M22 10v6" /><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5" />',
            self::Hospital => '<path d="M12 7v4" /><path d="M14 21v-3a2 2 0 0 0-4 0v3" /><path d="M14 9h-4" /><path d="M18 11h2a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-9a2 2 0 0 1 2-2h2" /><path d="M18 21V5a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16" />',
            self::Bank => '<path d="M10 18v-7" /><path d="M11.119 2.205a2 2 0 0 1 1.762 0l7.84 3.846A.5.5 0 0 1 20.5 7h-17a.5.5 0 0 1-.22-.949z" /><path d="M14 18v-7" /><path d="M18 18v-7" /><path d="M3 22h18" /><path d="M6 18v-7" />',
            self::Atm => '<rect width="20" height="12" x="2" y="6" rx="2" /><circle cx="12" cy="12" r="2" /><path d="M6 12h.01M18 12h.01" />',
            self::Jogging => '<path d="M4 16v-2.38C4 11.5 2.97 10.5 3 8c.03-2.72 1.49-6 4.5-6C9.37 2 10 3.8 10 5.5c0 3.11-2 5.66-2 8.68V16a2 2 0 1 1-4 0Z" /><path d="M20 20v-2.38c0-2.12 1.03-3.12 1-5.62-.03-2.72-1.49-6-4.5-6C14.63 6 14 7.8 14 9.5c0 3.11 2 5.66 2 8.68V20a2 2 0 1 0 4 0Z" /><path d="M16 17h4" /><path d="M4 13h4" />',
            self::Cycling => '<circle cx="18.5" cy="17.5" r="3.5" /><circle cx="5.5" cy="17.5" r="3.5" /><circle cx="15" cy="5" r="1" /><path d="M12 17.5V14l-3-3 4-3 2 3h2" />',
            self::Sports => '<path d="M10 14.66V17a1 1 0 0 1-1 1 2 2 0 0 0-2 2v2" /><path d="M14 14.66V17a1 1 0 0 0 1 1 2 2 0 0 1 2 2v2" /><path d="M17.916 10H19.5A2.5 2.5 0 0 0 22 7.5V5a1 1 0 0 0-1-1h-3" /><path d="M4 22h16" /><path d="M6 9a6 6 0 0 0 12 0V3a1 1 0 0 0-1-1H7a1 1 0 0 0-1 1z" /><path d="M6.084 10H4.5A2.5 2.5 0 0 1 2 7.5V5a1 1 0 0 1 1-1h3" />',
            self::Pets => '<circle cx="11" cy="4" r="2" /><circle cx="18" cy="8" r="2" /><circle cx="20" cy="16" r="2" /><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z" />',
            self::Park => '<path d="m17 14 3 3.3a1 1 0 0 1-.7 1.7H4.7a1 1 0 0 1-.7-1.7L7 14h-.3a1 1 0 0 1-.7-1.7L9 9h-.2A1 1 0 0 1 8 7.3L12 3l4 4.3a1 1 0 0 1-.8 1.7H15l3 3.3a1 1 0 0 1-.7 1.7H17Z" /><path d="M12 22v-3" />',
            self::Rooftop => '<circle cx="12" cy="12" r="4" /><path d="M12 2v2" /><path d="M12 20v2" /><path d="m4.93 4.93 1.41 1.41" /><path d="m17.66 17.66 1.41 1.41" /><path d="M2 12h2" /><path d="M20 12h2" /><path d="m6.34 17.66-1.41 1.41" /><path d="m19.07 4.93-1.41 1.41" />',
            self::ScenicView => '<path d="m8 3 4 8 5-5 5 15H2L8 3z" />',
            self::Spa => '<path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z" /><path d="M20 2v4" /><path d="M22 4h-4" /><circle cx="4" cy="20" r="2" />',
            self::Laundry => '<path d="M3 6h3" /><path d="M17 6h.01" /><rect width="18" height="20" x="3" y="2" rx="2" /><circle cx="12" cy="13" r="5" /><path d="M12 18a2.5 2.5 0 0 0 0-5 2.5 2.5 0 0 1 0-5" />',
            self::Kitchen => '<path d="M2 12h20" /><path d="M20 12v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8" /><path d="m4 8 16-4" /><path d="m8.86 6.78-.45-1.81a2 2 0 0 1 1.45-2.43l1.94-.48a2 2 0 0 1 2.43 1.46l.45 1.8" />',
            self::Lobby => '<path d="M10 21H2" /><path d="M10 3H7a2 2 0 0 0-2 2v16" /><path d="M14 12h.01" /><path d="M19 21V5a2 2 0 0 0-1.675-1.974l-6.163-1.013A1 1 0 0 0 10 3v18a1 1 0 0 0 1.124.992z" /><path d="M22 21h-3" />',
            self::Concierge => '<path d="M3 20a1 1 0 0 1-1-1v-1a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v1a1 1 0 0 1-1 1Z" /><path d="M20 16a8 8 0 1 0-16 0" /><path d="M12 4v4" /><path d="M10 4h4" />',
            self::BusinessCenter => '<path d="M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" /><rect width="20" height="14" x="2" y="6" rx="2" />',
            self::MeetingRoom => '<path d="M2 3h20" /><path d="M21 3v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V3" /><path d="m7 21 5-5 5 5" />',
            self::Library => '<path d="M12 5v16" /><path d="M20.001 19A2 2 0 0 0 22 17V5a2 2 0 0 0-1.999-2L16 3.002A5 5 0 0 0 12 5a5 5 0 0 0-4-2H4a2 2 0 0 0-2 2v12a2 2 0 0 0 1.999 2H8a5 5 0 0 1 4 2 5 5 0 0 1 4-2z" />',
            self::Clinic => '<path d="M11 2v2" /><path d="M5 2v2" /><path d="M5 3H4a2 2 0 0 0-2 2v4a6 6 0 0 0 12 0V5a2 2 0 0 0-2-2h-1" /><path d="M8 15a6 6 0 0 0 12 0v-3" /><circle cx="20" cy="10" r="2" />',
            self::FirstAid => '<path d="M4 9a2 2 0 0 0-2 2v2a2 2 0 0 0 2 2h4a1 1 0 0 1 1 1v4a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2v-4a1 1 0 0 1 1-1h4a2 2 0 0 0 2-2v-2a2 2 0 0 0-2-2h-4a1 1 0 0 1-1-1V4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4a1 1 0 0 1-1 1z" />',
            self::Accessibility => '<circle cx="16" cy="4" r="1" /><path d="m18 19 1-7-6 1" /><path d="m5 8 3-3 5.5 3-2.36 3.5" /><path d="M4.24 14.5a5 5 0 0 0 6.88 6" /><path d="M13.76 17.5a5 5 0 0 0-6.88-6" />',
            self::EvCharging => '<path d="M6.3 20.3a2.4 2.4 0 0 0 3.4 0L12 18l-6-6-2.3 2.3a2.4 2.4 0 0 0 0 3.4Z" /><path d="m2 22 3-3" /><path d="M7.5 13.5 10 11" /><path d="M10.5 16.5 13 14" /><path d="m18 3-4 4h6l-4 4" />',
            self::Waste => '<path d="M10 11v6" /><path d="M14 11v6" /><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" /><path d="M3 6h18" /><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />',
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
