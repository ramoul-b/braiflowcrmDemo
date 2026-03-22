<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\I18nOverride;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Models\I18nOverrideVersion;

class I18nController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'locale' => ['required', Rule::in(['en','fr','it'])],
        ]);

        $accountId = Auth::user()?->account_id;
        $query = I18nOverride::query()
            ->where('account_id', $accountId)
            ->where('locale', $validated['locale'])
            ->select(['key','value','updated_at']);

        $rows = $query->get();
        $items = [];
        $lastModified = null;
        foreach ($rows as $row) {
            $items[$row->key] = $row->value;
            if (!$lastModified || $row->updated_at > $lastModified) {
                $lastModified = $row->updated_at;
            }
        }
        $etag = 'W/"i18n-' . ($validated['locale']) . '-' . sha1(json_encode($items)) . '"';

        // Conditional requests
        if ($request->headers->get('If-None-Match') === $etag) {
            return response()->noContent(304)
                ->setEtag($etag)
                ->setLastModified($lastModified ?? now());
        }

        return response()->json(['message' => 'OK', 'data' => ['items' => $items]])
            ->setEtag($etag)
            ->setLastModified($lastModified ?? now())
            ->setPublic();
    }

    public function upsert(Request $request)
    {
        $validated = $request->validate([
            'locale' => ['required', Rule::in(['en','fr','it'])],
            'items' => ['required','array','max:5000'],
            'items.*' => ['string','max:2000'],
        ]);

        $accountId = Auth::user()?->account_id;
        $locale = $validated['locale'];
        $items = $validated['items'];

        // Additional payload guard: approximate total size
        $totalLen = 0; foreach ($items as $k => $v) { $totalLen += strlen((string)$k) + strlen((string)$v); }
        if ($totalLen > 500000) { // ~500 KB
            return response()->json(['message' => 'Payload too large'], 413);
        }

        // Replace strategy: delete then insert
        I18nOverride::query()->where('account_id', $accountId)->where('locale', $locale)->delete();

        $rows = [];
        $now = now();
        foreach ($items as $key => $value) {
            if (!is_string($key)) continue;
            $rows[] = [
                'account_id' => $accountId,
                'locale' => $locale,
                'key' => $key,
                'value' => $value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        if (!empty($rows)) {
            I18nOverride::query()->insert($rows);
        }

        // Audit
        try {
            $actor = $request->user();
            \App\Models\AuditLog::create([
                'account_id' => $actor?->account_id,
                'team_id' => $actor?->team_id,
                'actor_id' => $actor?->id,
                'module' => 'i18n',
                'action' => 'upsert',
                'target_id' => $locale,
                'ip' => $request->ip(),
                'ua' => (string) $request->userAgent(),
                'diff_json' => ['count' => count($rows)],
            ]);
        } catch (\Throwable $e) {}

        return response()->json(['message' => 'Saved', 'data' => ['count' => count($rows)]])
            ->setEtag('W/"i18n-' . $locale . '-' . sha1(json_encode($items)) . '"')
            ->setPublic();
    }

    public function reset(Request $request)
    {
        $validated = $request->validate([
            'locale' => ['required', Rule::in(['en','fr','it'])],
        ]);
        $accountId = Auth::user()?->account_id;
        $deleted = I18nOverride::query()->where('account_id', $accountId)->where('locale', $validated['locale'])->delete();
        try {
            $actor = $request->user();
            \App\Models\AuditLog::create([
                'account_id' => $actor?->account_id,
                'team_id' => $actor?->team_id,
                'actor_id' => $actor?->id,
                'module' => 'i18n',
                'action' => 'reset',
                'target_id' => $validated['locale'],
                'ip' => $request->ip(),
                'ua' => (string) $request->userAgent(),
                'diff_json' => ['deleted' => $deleted],
            ]);
        } catch (\Throwable $e) {}
        return response()->json(['message' => 'Reset', 'data' => []])
            ->setEtag('W/"i18n-' . $validated['locale'] . '-empty"')
            ->setPublic();
    }

    public function versionsIndex(Request $request)
    {
        $validated = $request->validate([
            'locale' => ['required', Rule::in(['en','fr','it'])],
        ]);
        $accountId = Auth::user()?->account_id;
        $rows = I18nOverrideVersion::query()
            ->where('account_id', $accountId)
            ->where('locale', $validated['locale'])
            ->orderByDesc('version')
            ->limit(50)
            ->get(['id','version','published_at','created_at']);
        return response()->json(['message' => 'OK', 'data' => ['versions' => $rows]]);
    }

    public function versionsCreate(Request $request)
    {
        $validated = $request->validate([
            'locale' => ['required', Rule::in(['en','fr','it'])],
            'items' => ['nullable','array','max:5000'],
            'items.*' => ['string','max:2000'],
        ]);
        $accountId = Auth::user()?->account_id;
        $actor = $request->user();
        $locale = $validated['locale'];
        $items = $validated['items'] ?? null;
        if ($items === null) {
            $items = I18nOverride::query()->where('account_id',$accountId)->where('locale',$locale)->pluck('value','key')->toArray();
        }
        $max = I18nOverrideVersion::query()->where('account_id',$accountId)->where('locale',$locale)->max('version');
        $next = (int) $max + 1;
        $row = I18nOverrideVersion::query()->create([
            'account_id' => $accountId,
            'locale' => $locale,
            'version' => $next,
            'items_json' => json_encode($items),
            'created_by' => $actor?->id,
        ]);
        try {
            \App\Models\AuditLog::create([
                'account_id' => $actor?->account_id,
                'team_id' => $actor?->team_id,
                'actor_id' => $actor?->id,
                'module' => 'i18n',
                'action' => 'version.create',
                'target_id' => (string) $row->id,
                'ip' => $request->ip(),
                'ua' => (string) $request->userAgent(),
                'diff_json' => ['version' => $row->version, 'locale' => $locale],
            ]);
        } catch (\Throwable $e) {}
        return response()->json(['message' => 'Created', 'data' => ['id' => $row->id, 'version' => $row->version]]);
    }

    public function versionsPublish(Request $request, int $id)
    {
        $actor = $request->user();
        $version = I18nOverrideVersion::query()->findOrFail($id);
        abort_unless($actor && $actor->account_id === $version->account_id, 404);
        $items = json_decode($version->items_json, true) ?: [];

        // Replace current overrides with version items
        I18nOverride::query()->where('account_id',$version->account_id)->where('locale',$version->locale)->delete();
        $now = now();
        $rows = [];
        foreach ($items as $key => $value) {
            $rows[] = [
                'account_id' => $version->account_id,
                'locale' => $version->locale,
                'key' => (string) $key,
                'value' => (string) $value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        if (!empty($rows)) I18nOverride::query()->insert($rows);

        $version->published_at = now();
        $version->save();

        try {
            \App\Models\AuditLog::create([
                'account_id' => $actor?->account_id,
                'team_id' => $actor?->team_id,
                'actor_id' => $actor?->id,
                'module' => 'i18n',
                'action' => 'version.publish',
                'target_id' => (string) $version->id,
                'ip' => $request->ip(),
                'ua' => (string) $request->userAgent(),
                'diff_json' => ['version' => $version->version, 'locale' => $version->locale, 'count' => count($rows)],
            ]);
        } catch (\Throwable $e) {}

        return response()->json(['message' => 'Published']);
    }
}
