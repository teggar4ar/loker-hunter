<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Exceptions\OriginMismatchException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpFoundation\Response;

class EnforceCsrfProtection extends PreventRequestForgery
{
    /**
     * @param  Request  $request
     */
    public function handle($request, Closure $next): mixed
    {
        if ($this->isReading($request)) {
            return $this->withXsrfCookie($request, $next($request));
        }

        if (! $this->tokensMatch($request)) {
            throw new TokenMismatchException('CSRF token mismatch.');
        }

        if (! $this->hasValidSameOrigin($request)) {
            throw new OriginMismatchException('Origin mismatch.');
        }

        return $this->withXsrfCookie($request, $next($request));
    }

    protected function withXsrfCookie(Request $request, mixed $response): mixed
    {
        if (! $response instanceof Response) {
            return $response;
        }

        if (! $this->shouldAddXsrfTokenCookie()) {
            return $response;
        }

        $this->addCookieToResponse($request, $response);

        return $response;
    }

    protected function hasValidSameOrigin(Request $request): bool
    {
        $expected = $this->originFromUrl($request->getSchemeAndHttpHost());

        if ($expected === null) {
            return false;
        }

        $origin = $request->headers->get('Origin');

        if ($origin !== null) {
            return $this->originFromUrl($origin) === $expected;
        }

        $referer = $request->headers->get('Referer');

        if ($referer === null || trim($referer) === '') {
            return false;
        }

        return $this->originFromUrl($referer) === $expected;
    }

    protected function originFromUrl(string $url): ?string
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        $port = $parts['port'] ?? null;

        if (($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443)) {
            $port = null;
        }

        return $scheme.'://'.$host.($port === null ? '' : ':'.$port);
    }
}
