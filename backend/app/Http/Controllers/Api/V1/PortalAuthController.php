<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Portal\PortalInvite;
use App\Models\Portal\PortalSession;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PortalAuthController extends Controller
{
    public function requestLink(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required','email']]);
        /** @var \App\Models\User|null $user */
        $user = $request->user();
        // Limit to contacts within the authenticated account for safety
        $contact = Contact::query()
            ->where('email', $data['email'])
            ->when($user, fn ($q) => $q->where('account_id', $user->account_id))
            ->first();
        if (! $contact || ! $contact->portal_enabled) {
            // Hide existence
            return ApiService::response(['message' => 'If the email exists, a link has been sent.']);
        }
        $invite = PortalInvite::query()->create([
            'account_id' => $contact->account_id,
            'contact_id' => $contact->id,
            'token' => Str::ulid()->toBase32().'-'.Str::random(24),
            'expires_at' => now()->addMinutes(30),
        ]);
        // Send email with magic link
        $base = rtrim((string) config('app.frontend_url'), '/');
        $link = $base.'/portal/login?token='.$invite->token;
        $locale = $contact->locale ?: ($contact->account?->locale ?: config('app.locale'));
        try {
            \Mail::to($contact->email)->locale($locale)->queue(new \App\Mail\PortalMagicLinkMail($link, $locale));
        } catch (\Throwable $e) {
            try {
                \Mail::to($contact->email)->locale($locale)->send(new \App\Mail\PortalMagicLinkMail($link, $locale));
            } catch (\Throwable $e2) {
                report($e2);
            }
        }
        // For development, expose token in response
        $payload = ['message' => 'Magic link generated'];
        if (config('app.debug')) $payload['token'] = $invite->token;
        return ApiService::response($payload);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required','string']]);
        $invite = PortalInvite::query()->where('token', $data['token'])->first();
        if (! $invite || $invite->expires_at->isPast()) {
            return ApiService::response(['message' => 'Invalid or expired token'], 401);
        }
        $contact = Contact::query()
            ->where('id', $invite->contact_id)
            ->where('account_id', $invite->account_id)
            ->first();
        if (! $contact || ! $contact->portal_enabled) {
            return ApiService::response(['message' => 'Unauthorized'], 401);
        }

        $ttl = (int) config('portal.session_ttl_minutes', 60 * 24);
        $session = PortalSession::query()->create([
            'account_id' => $invite->account_id,
            'contact_id' => $invite->contact_id,
            'ip' => (string) $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'last_used_at' => now(),
            'expires_at' => now()->addMinutes(max(1, $ttl)),
        ]);

        $contact->portal_last_login_at = now();
        $contact->save();

        // Destroy invite after use
        $invite->delete();

        return ApiService::response([
            'message' => 'Logged in',
            'data' => [
                'token' => $session->id,
                'contact' => [
                    'id' => $contact->id,
                    'name' => trim(($contact->first_name ?? '').' '.($contact->last_name ?? '')),
                    'email' => $contact->email,
                ],
            ],
        ]);
    }

    public function logout(Request $request): \Illuminate\Http\Response
    {
        $token = (string) ($request->header('X-Portal-Token') ?? $request->cookie('portal_token') ?? '');
        if ($token !== '') {
            PortalSession::query()->whereKey($token)->delete();
        }
        return response()->noContent();
    }
}
