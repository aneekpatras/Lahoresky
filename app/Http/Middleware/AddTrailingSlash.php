<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * WordPress redirect_canonical(): permalinks end with "/", so a GET/HEAD request for the same path without it
 * gets a 301 to the slash version (query string kept). Paths with a file extension and the health check are left alone.
 */
class AddTrailingSlash
{
    private const EXCLUDE = ['/up'];

    public function handle(Request $request, Closure $next): Response
    {
        $path = parse_url($request->getRequestUri(), PHP_URL_PATH) ?? '/';
        if ($request->isMethodSafe() && $path !== '/' && ! str_ends_with($path, '/') && ! is_backend_path($path)
            && ! preg_match('~\.[A-Za-z0-9]{1,5}$~', $path) && ! in_array($path, self::EXCLUDE, true)) {
            $query = $request->getQueryString();

            return redirect()->to(wp_url($path.'/').($query !== null ? '?'.$query : ''), 301);
        }

        return $next($request);
    }
}
