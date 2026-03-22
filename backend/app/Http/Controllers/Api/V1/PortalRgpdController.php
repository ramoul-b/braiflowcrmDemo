<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\GdprRequest;
use App\Models\Invoice;
use App\Models\Quote;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalRgpdController extends Controller
{
    public function exportData(Request $request): JsonResponse
    {
        $contact = $request->attributes->get('portal_contact');
        $quotes = Quote::query()->where('account_id', $contact->account_id)->where('contact_id', $contact->id)->get(['id','number','status','total','currency','created_at']);
        $invoices = Invoice::query()->where('account_id', $contact->account_id)->where('contact_id', $contact->id)->get(['id','sequence_number','status','total_ttc','currency','created_at']);
        $data = [
            'contact' => [
                'id' => $contact->id,
                'first_name' => $contact->first_name,
                'last_name' => $contact->last_name,
                'email' => $contact->email,
                'created_at' => optional($contact->created_at)->toIso8601String(),
            ],
            'quotes' => $quotes->toArray(),
            'invoices' => $invoices->toArray(),
        ];
        GdprRequest::query()->create([
            'account_id' => $contact->account_id,
            'contact_id' => $contact->id,
            'type' => 'export',
            'status' => 'completed',
            'payload_json' => $data,
        ]);
        return ApiService::response(['message' => 'OK', 'data' => $data]);
    }

    public function requestDelete(Request $request): JsonResponse
    {
        $contact = $request->attributes->get('portal_contact');
        GdprRequest::query()->create([
            'account_id' => $contact->account_id,
            'contact_id' => $contact->id,
            'type' => 'delete',
            'status' => 'pending',
            'payload_json' => null,
        ]);
        return ApiService::response(['message' => 'Deletion request registered']);
    }

    public function rectify(Request $request): JsonResponse
    {
        $contact = $request->attributes->get('portal_contact');
        $data = $request->validate([
            'first_name' => ['sometimes','nullable','string','max:120'],
            'last_name' => ['sometimes','nullable','string','max:120'],
            'email' => ['sometimes','email'],
        ]);
        $before = ['first_name' => $contact->first_name, 'last_name' => $contact->last_name, 'email' => $contact->email];
        $contact->fill($data);
        $contact->save();
        GdprRequest::query()->create([
            'account_id' => $contact->account_id,
            'contact_id' => $contact->id,
            'type' => 'rectify',
            'status' => 'completed',
            'payload_json' => ['before' => $before, 'after' => $data],
        ]);
        return ApiService::response(['message' => 'Profile updated']);
    }
}

