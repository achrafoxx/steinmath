<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CanonicalAndRedirectMiddleware
{
    /**
     * Legacy URL to 301 Redirect Target Mapping.
     */
    protected array $legacyMap = [
        'cours/la-proportionnalite' => '/niveau/1ac',
        'cours/dm-03-semestre-2' => '/niveau/1ac',
        'cours/operations-sur-les-nombres-entiers-et-decimaux-steinmaths' => '/niveau/1ac',
        'cours/operations-sur-les-nombres-entiers-et-decimaux-steinmath' => '/niveau/1ac',
        'cours/operations-sur-les-nombres-entiers-et-decimaux' => '/niveau/1ac',
        'cours/nombres-relatifs-addition-et-soustractionnombres-relatifs-addition-et-soustraction' => '/niveau/1ac',
    ];

    /**
     * Handle incoming requests to enforce non-www, canonical host, and 301 redirects for legacy URLs.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());
        $rawPath = trim($request->path(), '/');
        $decodedPath = rawurldecode($rawPath);

        // 1. Enforce www -> non-www (301 Permanent Redirect)
        if (str_starts_with($host, 'www.')) {
            $cleanHost = substr($host, 4);

            // Direct shortcut for legacy slugs on www
            if (
                str_contains($decodedPath, 'Les fractions') ||
                str_contains($decodedPath, 'Opérations sur les nombres') ||
                str_contains($decodedPath, 'Operations sur les nombres') ||
                str_contains($decodedPath, 'nombres-relatifs-addition')
            ) {
                return new RedirectResponse('https://' . $cleanHost . '/niveau/1ac', 301);
            }

            $targetUrl = 'https://' . $cleanHost . $request->getRequestUri();
            return new RedirectResponse($targetUrl, 301);
        }

        // 2. Check if filtered TCS URL has corrupted chapter "10 4"
        if ($rawPath === 'niveau/tcs' && ($request->has('chapitre') || str_contains($request->getRequestUri(), 'chapitre='))) {
            $chap = trim((string) $request->query('chapitre', ''));
            if ($chap === '10 4' || $chap === '10%204' || $chap === '10' || str_contains($request->getRequestUri(), '10+4') || str_contains($request->getRequestUri(), '10%204') || str_contains($request->getRequestUri(), '10 4')) {
                return new RedirectResponse('https://steinmath.com/niveau/tcs', 301);
            }
        }

        // 3. Check legacy /cours/.../telecharger
        if (str_starts_with($rawPath, 'cours/') && str_ends_with($rawPath, '/telecharger')) {
            $innerSlug = substr($rawPath, 6, -12); // strip 'cours/' and '/telecharger'
            $cleanInner = trim(rawurldecode($innerSlug));

            if (preg_match('/nombres.*relatifs.*addition/i', $cleanInner)) {
                return new RedirectResponse('https://steinmath.com/niveau/1ac', 301);
            }

            // Normal lesson telecharger: redirect Googlebot / crawlers to the clean lesson page
            try {
                $lesson = \App\Models\Lesson::where('slug', $innerSlug)
                    ->orWhere('slug', $cleanInner)
                    ->first();

                if ($lesson) {
                    return new RedirectResponse('https://steinmath.com/cours/' . $lesson->slug, 301);
                }
            } catch (\Throwable $e) {
                // If DB is unreachable, safely fallback to 1ac
            }

            return new RedirectResponse('https://steinmath.com/niveau/1ac', 301);
        }

        // 4. Check exact decoded path matches (handling unslugified URLs with spaces, parentheses, accents)
        if (
            str_contains($decodedPath, 'Les fractions ( nombres en écriture fractionnaire )') ||
            str_contains($decodedPath, 'Les fractions ( nombres en ecriture fractionnaire )') ||
            str_contains($decodedPath, 'Opérations sur les nombres en écriture fractionnaire') ||
            str_contains($decodedPath, 'Operations sur les nombres en ecriture fractionnaire') ||
            str_contains($decodedPath, 'Operations sur les nombres entiers et decimaux steinmath') ||
            str_contains($decodedPath, 'nombres-relatifs-addition-et-soustractionNombres relatifs-addition') ||
            str_contains($decodedPath, 'Nombres relatifs : addition et soustraction')
        ) {
            return new RedirectResponse('https://steinmath.com/niveau/1ac', 301);
        }

        // 5. Check slugified key match in legacy map
        $slugifiedPath = Str::slug($decodedPath);
        if (isset($this->legacyMap[$slugifiedPath])) {
            return new RedirectResponse('https://steinmath.com' . $this->legacyMap[$slugifiedPath], 301);
        }

        // 6. Direct key check in legacy map
        if (isset($this->legacyMap[$rawPath])) {
            return new RedirectResponse('https://steinmath.com' . $this->legacyMap[$rawPath], 301);
        }

        return $next($request);
    }
}
