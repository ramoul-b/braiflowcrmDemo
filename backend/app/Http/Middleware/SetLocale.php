<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    private const SUPPORTED = ['en', 'fr', 'it'];

    /**
     * Set the application locale based on query string or Accept-Language header.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);

        app()->setLocale($locale);

        return $next($request);
    }

    private function resolveLocale(Request $request): string
    {
        $candidate = $request->query('lang');
        if ($candidate && $this->isSupported($candidate)) {
            return $candidate;
        }

        $header = $request->header('Accept-Language', '');
        if ($header !== '') {
            foreach (explode(',', $header) as $part) {
                $segment = Str::of($part)->before(';')->trim()->lower();
                if ($segment === '') {
                    continue;
                }

                $normalized = Str::of($segment)->replace('_', '-')->before('-')->value();

                if ($this->isSupported($normalized)) {
                    return $normalized;
                }
            }
        }

        return config('app.locale');
    }

    private function isSupported(string $locale): bool
    {
        return in_array(Str::lower($locale), self::SUPPORTED, true);
    }
}
