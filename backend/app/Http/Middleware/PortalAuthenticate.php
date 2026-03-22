<?php

namespace App\Http\Middleware;

use App\Models\Contact;
use App\Models\Portal\PortalSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PortalAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) ($request->header('X-Portal-Token') ?? $request->cookie('portal_token') ?? '');
        if ($token === '') {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }
        /** @var PortalSession|null $session */
        $session = PortalSession::query()->find($token);
        if (! $session) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }
        $contact = Contact::query()
            ->where('id', $session->contact_id)
            ->where('account_id', $session->account_id)
            ->first();
        if (! $contact || ! $contact->portal_enabled) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }
        if ($session->expires_at && $session->expires_at->isPast()) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $request->attributes->set('portal_contact', $contact);
        $session->last_used_at = now();
        $session->save();
        return $next($request);
    }
}
