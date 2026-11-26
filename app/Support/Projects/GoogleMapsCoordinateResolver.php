<?php

namespace App\Support\Projects;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Extracts a latitude/longitude pair from a Google Maps link.
 *
 * Full links carry the coordinates in the URL itself (the `@lat,lng`
 * viewport, a `q=`/`query=` parameter, or the `!3d`/`!4d` place data).
 * Short share links (maps.app.goo.gl, goo.gl) hide them behind a
 * redirect, which is followed once, here at save time — never while a
 * public page renders. Any failure returns null: a bad link must never
 * break saving a project, and an editor can always type the
 * coordinates by hand.
 */
final class GoogleMapsCoordinateResolver
{
    /**
     * @return array{latitude: float, longitude: float}|null
     */
    public function resolve(string $url): ?array
    {
        $url = trim($url);

        if ($url === '') {
            return null;
        }

        $coordinates = $this->extract($url);

        if ($coordinates !== null) {
            return $coordinates;
        }

        if ($this->isShortLink($url)) {
            $resolved = $this->followRedirect($url);

            if ($resolved !== null) {
                return $this->extract($resolved);
            }
        }

        return null;
    }

    /**
     * @return array{latitude: float, longitude: float}|null
     */
    private function extract(string $url): ?array
    {
        $patterns = [
            // Place data parameters: !3d is latitude, !4d is longitude.
            '/!3d(-?\d{1,3}\.\d+)!4d(-?\d{1,3}\.\d+)/',
            // The map viewport: /@23.8103,90.4125,15z
            '/@(-?\d{1,3}\.\d+),(-?\d{1,3}\.\d+)/',
            // A coordinate query: ?q= / ?query= / ?ll= / ?destination=
            '/[?&](?:q|query|ll|destination)=(-?\d{1,3}\.\d+),(-?\d{1,3}\.\d+)/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches) === 1) {
                $latitude = (float) $matches[1];
                $longitude = (float) $matches[2];

                if ($latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180) {
                    return ['latitude' => $latitude, 'longitude' => $longitude];
                }
            }
        }

        return null;
    }

    private function isShortLink(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) && in_array(strtolower($host), ['maps.app.goo.gl', 'goo.gl', 'g.page'], true);
    }

    private function followRedirect(string $url): ?string
    {
        try {
            $response = Http::timeout(5)
                ->withUserAgent('Mozilla/5.0 (compatible; BORAK website)')
                ->get($url);

            $effective = $response->effectiveUri();

            return $effective !== null ? (string) $effective : null;
        } catch (Throwable) {
            return null;
        }
    }
}
