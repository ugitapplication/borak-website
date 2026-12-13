<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Defense-in-depth security headers on all responses.
 *
 * CSP restricts script, style, image and framing sources to
 * same-origin (plus data: for inline images). `'unsafe-inline'` and
 * `'unsafe-eval'` are allowed for scripts because Filament / Livewire
 * rely on inline JavaScript and Alpine.js expression evaluation.
 * The only cross-origin allowances are the map providers the site
 * itself ships (Google Maps API + tiles/fonts, Maps embed frame,
 * OpenStreetMap tiles), Google Analytics 4 — only when a measurement
 * ID is configured and the visitor accepted cookies — and the admin
 * avatar host (ui-avatars.com, images only). Hosts are named exactly,
 * no wildcards, so the policy stays closed to everything else.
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
