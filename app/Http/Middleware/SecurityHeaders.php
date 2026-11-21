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
 *   Livewire or the public site, since all resources are same-origin.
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
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self'",
            "connect-src 'self'",
            "frame-src 'self'",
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
