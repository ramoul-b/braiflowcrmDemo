<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceJsonResponse
{
    /**
     * Ensure API consumers negotiate JSON and normalise the Accept header.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Never block CORS preflight requests: let the CORS middleware handle them.
        if ($request->isMethod('OPTIONS')) {
            /** @var Response $response */
            $response = $next($request);
            return $response;
        }

        // Allow non-JSON responses for explicit exceptions (HTML/XML/binary)
        if (
            // Quote HTML previews
            $request->is('api/v1/quotes/*/preview') ||
            $request->is('api/v1/public/quotes/*/preview') ||
            // FatturaPA XML download
            $request->is('api/v1/it/fpa/invoices/*/xml') ||
            // Factur-X XML download
            $request->is('api/v1/fr/facturx/invoices/*/xml') ||
            // France TVA CSV export
            $request->is('api/v1/fr/reports/tva/export') ||
            // CSV export (contacts)
            $request->is('api/v1/contacts/export') ||
            // CSV export (reports)
            $request->is('api/v1/reports/export') ||
            // PDF file responses (invoices/quotes/credit notes, public and auth)
            $request->is('api/v1/invoices/*/pdf') ||
            $request->is('api/v1/quotes/*/pdf') ||
            $request->is('api/v1/credit-notes/*/pdf') ||
            $request->is('api/v1/public/invoices/*/pdf') ||
            // Factur-X PDF
            $request->is('api/v1/fr/facturx/invoices/*/pdf') ||
            // Client Portal: invoice PDF (binary)
            $request->is('api/v1/portal/invoices/*/pdf') ||
            // Webhooks (Stripe and SDI) often omit Accept header
            $request->is('api/v1/public/webhooks/stripe') ||
            $request->is('api/v1/it/fpa/webhooks/sdi') ||
            $request->is('api/v1/public/integrations/chat/leads/*')
        ) {
            /** @var Response $response */
            $response = $next($request);
            return $response;
        }

        $acceptHeader = $request->header('Accept', '');
        $expectsJson = str_contains($acceptHeader, 'application/json') || $request->expectsJson();

        if (! $expectsJson) {
            $this->bootstrapLocale($request);

            return response()->json([
                'message' => __('messages.api.json_only'),
            ], Response::HTTP_NOT_ACCEPTABLE);
        }

        $request->headers->set('Accept', 'application/json');

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set('Content-Type', 'application/json');

        return $response;
    }
    private function bootstrapLocale(Request $request): void
    {
        $locale = $request->query('lang');
        if (! $locale) {
            $header = (string) $request->header('Accept-Language', '');
            if ($header !== '') {
                foreach (explode(',', $header) as $part) {
                    $segment = \Illuminate\Support\Str::of($part)->before(';')->trim()->lower();
                    if ($segment === '') {
                        continue;
                    }
                    $normalized = \Illuminate\Support\Str::of($segment)->replace('_', '-')->before('-')->value();
                    if (in_array($normalized, ['en','fr','it'], true)) {
                        $locale = $normalized;
                        break;
                    }
                }
            }
        }

        if (! $locale || ! in_array($locale, ['en','fr','it'], true)) {
            $locale = config('app.locale');
        }

        app()->setLocale($locale);
    }
}
