<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AuditLog;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function account(Request $request): JsonResponse
    {
        $this->authorizeManage($request);

        /** @var Account $account */
        $account = $request->user()->account;
        return ApiService::response([
            'message' => 'Account settings',
            'data' => [
                'name' => $account->name,
                'locale' => $account->locale,
                'currency' => $account->currency,
                'timezone' => $account->timezone,
                'country_code' => $account->country_code,
                'logo_path' => $account->logo_path,
                'logo_url' => $account->logo_path ? Storage::disk('public')->url($account->logo_path) : null,
                'primary_color' => $account->primary_color,
                'secondary_color' => $account->secondary_color,
                'pdf_footer_text' => $account->pdf_footer_text,
                'email_footer_text' => $account->email_footer_text,
                'pdf_quote_settings' => $account->pdf_quote_settings,
            ],
        ]);
    }

    public function updateAccount(Request $request): JsonResponse
    {
        $this->authorizeManage($request);

        $data = $request->validate([
            'name' => ['sometimes','string','max:120'],
            'locale' => ['sometimes','string','in:en,fr,it'],
            'currency' => ['sometimes','string','size:3'],
            'timezone' => ['sometimes','string','max:64'],
            'country_code' => ['sometimes','string','size:2'],
            'primary_color' => ['sometimes','nullable','string','max:16','regex:/^#?[0-9A-Fa-f]{3,8}$/'],
            'secondary_color' => ['sometimes','nullable','string','max:16','regex:/^#?[0-9A-Fa-f]{3,8}$/'],
            'pdf_footer_text' => ['sometimes','nullable','string','max:2000'],
            'email_footer_text' => ['sometimes','nullable','string','max:2000'],
            'pdf_quote_settings' => ['sometimes','array'],
        ]);

        /** @var Account $account */
        $account = $request->user()->account;
        $account->fill($data);
        $dirty = $account->getDirty();
        $account->save();

        // Audit
        try {
            /** @var \App\Models\User $actor */
            $actor = $request->user();
            AuditLog::create([
                'account_id' => $actor->account_id,
                'team_id' => $actor->team_id,
                'user_id' => $actor->id,
                'action' => 'account.updated',
                'subject_type' => Account::class,
                'subject_id' => (string) $account->id,
                'properties' => $dirty,
            ]);
        } catch (\Throwable $e) {
            // ignore audit failures
        }

        return ApiService::response(['message' => 'Account settings updated']);
    }

    public function uploadLogo(Request $request): JsonResponse
    {
        $this->authorizeManage($request);

        $request->validate([
            'logo' => ['required','file','image','mimes:png,jpeg,jpg,webp','max:2048'],
        ]);

        /** @var Account $account */
        $account = $request->user()->account;

        $dir = 'branding/account_'.$account->id;
        $path = $request->file('logo')->storePublicly($dir, 'public');
        $account->logo_path = $path;
        $account->save();

        return ApiService::response([
            'message' => 'Logo uploaded',
            'data' => [
                'logo_path' => $path,
                'logo_url' => Storage::disk('public')->url($path),
            ],
        ], 201);
    }

    private function authorizeManage(Request $request): void
    {
        $user = $request->user();
        abort_unless($user && $user->can('roles.manage'), 403);
    }
}
