<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RobotsHeaderMiddleware
{
    /**
     * Attach X-Robots-Tag: noindex, nofollow on /telecharger endpoints and utility setup routes.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $rawPath = trim($request->path(), '/');
        if (
            $rawPath === 'telecharger'
            || str_ends_with($rawPath, '/telecharger')
            || str_starts_with($rawPath, 'telecharger/')
        ) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
