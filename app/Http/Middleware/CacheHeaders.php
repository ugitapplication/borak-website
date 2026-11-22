<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * HTTP cache headers for public GET responses (Phase 4).
 *
 * Published public pages get a short shared cache — `public,
 * max-age=300, stale-while-revalidate=60` — so a repeat visit inside
 * five minutes is cheap while an edit is never more than five minutes
 * stale (and the render cache busts on publish anyway). Anything that
 * must never be cached — previews, the admin panel, API routes, private
 * media, enquiry submissions — gets `no-store` instead.
 *
 * This middleware only sets Cache-Control; it never changes the response
 * type, so existing tests asserting view data are unaffected. It does
 * not touch SecurityHeaders.
 */
final class CacheHeaders
{
    /**
     * Public GET routes that are safe to cache for 5 minutes.
     *
     * @var array<int, string>
     */
    private const CACHEABLE_ROUTES = [
        'home',
        'pages.show',
        'projects.index',
        'projects.show',
        'projects.construction-progress',
        'investors.index',
        'investors.financials',
        'investors.annual-reports',
        'investors.agm',
        'investors.dividends',
        'investors.shareholding',
        'investors.ipo',
        'investors.disclosures',
        'investors.contact',
        'governance.index',
        'governance.committees',
        'governance.committees.show',
        'governance.policies',
        'governance.compliance',
        'company.index',
        'company.leadership',
        'company.message-chairperson',
        'company.message-md',
        'company.business-units',
        'company.group',
        'legal.privacy',
        'legal.terms',
        'legal.cookies',
        'legal.accessibility',
        'contact',
        'sitemap',
        'sitemap.pages',
        'sitemap.projects',
        'sitemap.documents',
        'sitemap.human',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200) {
            return $response;
        }

        if ($response->headers->has('Cache-Control')) {
            // A controller that set its own cache policy (preview is
            // no-store, downloads are private) keeps it.
            return $response;
        }

        $routeName = $request->route()?->getName();

        if ($routeName !== null && in_array($routeName, self::CACHEABLE_ROUTES, true)) {
            $response->headers->set('Cache-Control', 'public, max-age=300, stale-while-revalidate=60');

            return $response;
        }

        if ($request->is('admin/*', 'preview/*', 'api/*', 'media/*', 'enquiries')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
