<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Strict "no CDN" policy.
 *
 * Browsers may load scripts, styles, fonts, images and AJAX only from this
 * server. Any CDN / external URL added to a view is blocked by the browser
 * (and reported in the DevTools console), so it can never slow the app down.
 * All third-party libraries live in public/vendor/.
 */
class BlockExternalAssets
{
    private const POLICY = "default-src 'self'; "
        ."script-src 'self' 'unsafe-inline'; "
        ."style-src 'self' 'unsafe-inline'; "
        ."font-src 'self' data:; "
        ."img-src 'self' data: blob:; "
        ."connect-src 'self'; "
        ."object-src 'none'; "
        ."base-uri 'self'; "
        ."form-action 'self'; "
        ."frame-ancestors 'self'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('Content-Security-Policy', self::POLICY);

        return $response;
    }
}
