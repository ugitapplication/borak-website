<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use App\Support\Redirects\RedirectPath;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Global middleware because a redirect source frequently has no matching
 * route at all — route middleware never executes for those.
 *
 * Precedence: real application routes always win; a redirect never
 * shadows a module. The CMS catch-all (`pages.show`) does NOT win — a
 * redirect for a live CMS page deliberately retires that page's address.
 */
final class HandleRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = RedirectPath::normalize('/'.ltrim($request->path(), '/'));

        if ($path === null || $path === '/') {
            return $next($request);
        }

        /** @var Redirect|null $redirect */
        try {
            $redirect = Redirect::query()
                ->active()
                ->where('source_path', $path)
                ->first();
        } catch (QueryException $e) {
            // The redirects table may not exist where its migration has
            // not been applied; pass through and let routing handle it.
            return $next($request);
        }

        if (! $redirect instanceof Redirect) {
            return $next($request);
        }

        if ($this->resolvesToApplicationRoute($request)) {
            return $next($request);
        }

        $redirect->recordHit();

        if ($redirect->isGone()) {
            abort(410);
        }

        $target = $redirect->resolveTarget($request);

        if ($target === null) {
            return $next($request);
        }

        return redirect()
            ->to($target, $redirect->status_code->value)
            ->header('Cache-Control', 'public, max-age=300');
    }

    private function resolvesToApplicationRoute(Request $request): bool
    {
        try {
            $route = app('router')->getRoutes()->match(Request::createFromBase($request));
        } catch (HttpExceptionInterface) {
            return false;
        }

        return $route->getName() !== 'pages.show';
    }
}
