<?php

namespace App\Http\Middleware;

use App\Services\Analytics\AnalyticsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records public HTML page views (and crawler hits, incl. AI crawlers) after the
 * response is built. Skips admin/dashboard internals, assets and non-GET requests.
 */
class TrackPageView
{
    private const SKIP = ['admin*', 'dashboard*', 'go/*', 's/*', 'up', 'api/*', 'build/*', 'storage/*', 'sw.js', 'app.webmanifest', 'favicon.ico'];

    public function __construct(private readonly AnalyticsService $analytics) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && ! $request->ajax() && $response->getStatusCode() < 400
            && ! $request->is(...self::SKIP)
            && str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'html')) {
            $this->analytics->track('page_view', [], $request);

            if ($new = $request->attributes->get('tc_new_vid')) {
                $response->headers->setCookie(cookie(AnalyticsService::VISITOR_COOKIE, $new, 60 * 24 * 365, '/', null, $request->secure(), true, false, 'lax'));
            }
        }

        return $response;
    }
}
