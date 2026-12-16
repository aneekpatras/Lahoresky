<?php

namespace App\Http\Middleware;

use App\Support\Site\LegacyRedirects as Resolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 301s for old WordPress URLs (see App\Support\Site\LegacyRedirects). Runs before AddTrailingSlash, so an old URL
 * typed without its slash still needs only one redirect. Old slugs are only looked up when the request is a 404
 * (or would become one after the slash redirect), as wp_old_slug_redirect() does.
 */
class LegacyRedirects
{
    public function __construct(private Resolver $resolver) {}

    public function handle(Request $request, Closure $next): Response
    {
        $path = parse_url($request->getRequestUri(), PHP_URL_PATH) ?? '/';
        if (! $request->isMethodSafe() || is_backend_path($path)) {
            return $next($request);
        }
        $query = $request->getQueryString();

        if ($to = $this->resolver->beforeRouting($path, $request->query())) {
            return redirect()->to($to, 301);
        }
        $isFile = (bool) preg_match('~\.[A-Za-z0-9]{1,5}$~', $path);
        if (! $isFile && $path !== '/' && ! str_ends_with($path, '/') && ($to = $this->resolver->afterNotFound($path))) {
            return redirect()->to($this->withQuery($to, $query), 301);
        }

        $response = $next($request);
        if ($response->getStatusCode() === 404 && str_ends_with($path, '/') && ($to = $this->resolver->afterNotFound($path))) {
            return redirect()->to($this->withQuery($to, $query), 301);
        }

        return $response;
    }

    private function withQuery(string $url, ?string $query): string
    {
        return $url.($query !== null && $query !== '' ? '?'.$query : '');
    }
}
