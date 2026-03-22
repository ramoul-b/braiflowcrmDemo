<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\GdprRequest;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminRgpdController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeManage($request);
        $accountId = $request->user()->account_id;
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));
        $q = GdprRequest::query()->where('account_id', $accountId)->orderByDesc('created_at');
        if ($status !== '') $q->where('status', $status);
        if ($search !== '') {
            // Limit to requests whose contact matches name/email
            $contactIds = Contact::query()
                ->where('account_id', $accountId)
                ->where(function ($w) use ($search) {
                    $w->where('email', 'like', "%{$search}%")
                      ->orWhere('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%");
                })
                ->limit(200)
                ->pluck('id');
            $q->whereIn('contact_id', $contactIds);
        }
        $rows = $q->limit(200)->get();
        $contactIds = $rows->pluck('contact_id')->filter()->unique()->values()->all();
        $contacts = Contact::query()
            ->where('account_id', $accountId)
            ->whereIn('id', $contactIds)
            ->get(['id','first_name','last_name','email'])
            ->keyBy('id');

        $items = $rows->map(function (GdprRequest $r) use ($contacts) {
            $c = $contacts->get($r->contact_id);
            return [
                'id' => $r->id,
                'contact_id' => $r->contact_id,
                'contact_name' => $c ? trim(($c->first_name ?? '').' '.($c->last_name ?? '')) : null,
                'contact_email' => $c->email ?? null,
                'type' => $r->type,
                'status' => $r->status,
                'created_at' => optional($r->created_at)->toDateTimeString(),
            ];
        })->values()->all();
        return ApiService::response(['message' => 'OK', 'data' => $items]);
    }

    public function accept(Request $request, GdprRequest $gdpr): JsonResponse
    {
        $this->authorizeManage($request);
        abort_unless($gdpr->account_id === $request->user()->account_id, 404);
        if ($gdpr->type === 'delete') {
            $this->anonymizeContact($gdpr->contact_id, $gdpr->account_id);
        }
        $gdpr->status = 'completed';
        $gdpr->save();
        return ApiService::response(['message' => 'Request completed']);
    }

    public function reject(Request $request, GdprRequest $gdpr): JsonResponse
    {
        $this->authorizeManage($request);
        abort_unless($gdpr->account_id === $request->user()->account_id, 404);
        $gdpr->status = 'rejected';
        $gdpr->save();
        return ApiService::response(['message' => 'Request rejected']);
    }

    private function anonymizeContact(string $contactId, string $accountId): void
    {
        $contact = Contact::query()->where('id', $contactId)->where('account_id', $accountId)->first();
        if (! $contact) return;
        $anonEmail = 'erased+'.substr($contact->id, -6).'@example.invalid';
        $contact->first_name = 'Erased';
        $contact->last_name = '';
        $contact->email = $anonEmail;
        $contact->phone = null;
        $contact->notes = null;
        $contact->custom_json = null;
        $contact->save();
    }

    private function authorizeManage(Request $request): void
    {
        abort_unless($request->user() && $request->user()->can('roles.manage'), 403);
    }
}
