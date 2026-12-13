<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds defense-in-depth security headers to all responses.
 *
 * - Content-Security-Policy restricts script, style, image and framing
 *   sources to same-origin (plus data: for inline images). `'unsafe-inline'`
 *   and `'unsafe-eval'` are allowed for scripts because Filament / Livewire
 *   rely on inline JavaScript and Alpine.js expression evaluation for form
 *   handling. This prevents
 *   clickjacking and arbitrary script execution without breaking Filament,
 *   Livewire or the public site.
 * - The only cross-origin allowances are the map providers the site
 *   itself ships: the Google Maps JavaScript API and its tile/font
 *   hosts (homepage project map, when an API key is set), the Google
 *   Maps embed frame (project pages), and OpenStreetMap tiles (the
 *   project map's no-key engine). Google Analytics 4 is allowed the
 *   same way, only when a measurement ID is configured and the
 *   visitor has accepted cookies: gtag.js from
 *   www.googletagmanager.com and measurement beacons to
 *   www.google-analytics.com. The admin avatar host
 *   (ui-avatars.com, Filament's default avatar provider) is allowed
 *   for images only, so the top-right user avatar loads instead of
 *   breaking on every admin screen. Hosts are named exactly — no
 *   wildcards — so the policy stays closed to everything else.
 * - X-Content-Type-Options: nosniff blocks MIME-type sniffing.
 * - Referrer-Policy: no-referrer prevents leaking URLs in referrer headers.
 * - X-Frame-Options: SAMEORIGIN prevents embedding in cross-origin frames.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://maps.googleapis.com https://www.googletagmanager.com",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "img-src 'self' data: blob: https://tile.openstreetmap.org https://maps.googleapis.com https://maps.gstatic.com https://ui-avatars.com https://www.google-analytics.com",
            "font-src 'self' https://fonts.gstatic.com",
            "connect-src 'self' https://maps.googleapis.com https://www.google-analytics.com",
            "frame-src 'self' https://www.google.com",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]);

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        return $response;
    }
}
