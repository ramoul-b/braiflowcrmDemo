<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\EmailTemplate;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class AdminTemplatesController extends Controller
{
    public function show(Request $request, string $key): JsonResponse
    {
        $acc = $request->user()->account_id;
        $locale = (string) $request->query('locale', 'en');
        $tpl = EmailTemplate::query()->where('account_id', $acc)->where('key', $key)->where('locale', $locale)->first();

        if (! $tpl) {
            // Return sensible defaults
            $defaults = $this->defaults($key, $locale);
            return ApiService::response(['message' => 'Template default', 'data' => $defaults]);
        }

        return ApiService::response(['message' => 'Template', 'data' => [
            'key' => $tpl->key,
            'locale' => $tpl->locale,
            'subject' => $tpl->subject,
            'body' => $tpl->body,
        ]]);
    }

    public function update(Request $request, string $key): JsonResponse
    {
        $acc = $request->user()->account_id;
        $data = $request->validate([
            'locale' => ['required','string','in:en,fr,it'],
            'subject' => ['required','string','max:255'],
            'body' => ['required','string'],
        ]);
        $tpl = EmailTemplate::query()->updateOrCreate(
            ['account_id' => $acc, 'key' => $key, 'locale' => $data['locale']],
            ['subject' => $data['subject'], 'body' => $data['body'], 'updated_by' => $request->user()->id]
        );

        try {
            /** @var \App\Models\User $actor */ $actor = $request->user();
            AuditLog::create([
                'account_id' => $actor->account_id,
                'team_id' => $actor->team_id,
                'actor_id' => $actor->id,
                'module' => 'templates',
                'action' => 'update',
                'target_id' => (string) $tpl->id,
                'ip' => $request->ip(),
                'ua' => (string) $request->userAgent(),
                'diff_json' => ['key' => $key, 'locale' => $data['locale']],
            ]);
        } catch (\Throwable) {}

        return ApiService::response(['message' => 'Template saved']);
    }

    public function test(Request $request, string $key): JsonResponse
    {
        $data = $request->validate([
            'to' => ['required','email'],
            'locale' => ['required','string','in:en,fr,it'],
        ]);
        $payload = $this->defaults($key, $data['locale']);
        // Try override with saved template if exists
        $acc = $request->user()->account_id;
        $tpl = EmailTemplate::query()->where('account_id', $acc)->where('key', $key)->where('locale', $data['locale'])->first();
        if ($tpl) {
            $payload['subject'] = $tpl->subject;
            $payload['body'] = $tpl->body;
        }

        $subj = $this->render($payload['subject'], $this->exampleVars());
        $body = $this->render($payload['body'], $this->exampleVars());

        Mail::raw($body, function ($m) use ($data, $subj): void {
            $m->to($data['to'])->subject($subj);
        });

        try {
            /** @var \App\Models\User $actor */ $actor = $request->user();
            AuditLog::create([
                'account_id' => $actor->account_id,
                'team_id' => $actor->team_id,
                'actor_id' => $actor->id,
                'module' => 'templates',
                'action' => 'test_send',
                'target_id' => null,
                'ip' => $request->ip(),
                'ua' => (string) $request->userAgent(),
                'diff_json' => ['key' => $key, 'locale' => $data['locale'], 'to' => $data['to']],
            ]);
        } catch (\Throwable) {}

        return ApiService::response(['message' => 'Test sent']);
    }

    private function defaults(string $key, string $locale): array
    {
        $map = [
            'quotes.send' => [
                'subject' => [
                    'en' => 'Your quote {{quote.number}}',
                    'fr' => 'Votre devis {{quote.number}}',
                    'it' => 'Il tuo preventivo {{quote.number}}',
                ],
                'body' => [
                    'en' => "Hello {{contact.name}},\nPlease find your quote attached.",
                    'fr' => "Bonjour {{contact.name}},\nVeuillez trouver votre devis en pièce jointe.",
                    'it' => "Ciao {{contact.name}},\nTrovi allegato il tuo preventivo.",
                ],
            ],
            'invoices.send' => [
                'subject' => [ 'en' => 'Your invoice {{invoice.number}}', 'fr' => 'Votre facture {{invoice.number}}', 'it' => 'La tua fattura {{invoice.number}}' ],
                'body' => [
                    'en' => "Hello {{contact.name}},\nPlease find your invoice attached.",
                    'fr' => "Bonjour {{contact.name}},\nVeuillez trouver votre facture en pièce jointe.",
                    'it' => "Ciao {{contact.name}},\nTrovi allegata la tua fattura.",
                ],
            ],
            'portal.magic_link' => [
                'subject' => [ 'en' => 'Sign in to your portal', 'fr' => 'Connectez-vous au portail', 'it' => 'Accedi al portale' ],
                'body' => [
                    'en' => "Use this link to sign in: {{portal.link}}",
                    'fr' => "Utilisez ce lien pour vous connecter : {{portal.link}}",
                    'it' => "Usa questo link per accedere: {{portal.link}}",
                ],
            ],
        ];
        $set = $map[$key] ?? [ 'subject' => [ 'en' => $key, 'fr' => $key, 'it' => $key ], 'body' => [ 'en' => $key, 'fr' => $key, 'it' => $key ] ];
        return [ 'key' => $key, 'locale' => $locale, 'subject' => $set['subject'][$locale] ?? $set['subject']['en'], 'body' => $set['body'][$locale] ?? $set['body']['en'] ];
    }

    private function exampleVars(): array
    {
        return [
            'company' => ['name' => config('app.name')],
            'contact' => ['name' => 'Jane Doe'],
            'quote' => ['number' => 'Q-2025-001'],
            'invoice' => ['number' => 'F-2025-001'],
            'portal' => ['link' => config('app.frontend_url').'/portal/login?token=example'],
        ];
    }

    private function render(string $tpl, array $vars): string
    {
        return preg_replace_callback('/\\{\\{\s*([a-zA-Z0-9_\\.]+)\s*\\}\\}/', function ($m) use ($vars) {
            $path = $m[1];
            $segments = explode('.', $path);
            $v = $vars;
            foreach ($segments as $seg) {
                if (is_array($v) && array_key_exists($seg, $v)) { $v = $v[$seg]; } else { $v = $m[0]; break; }
            }
            return is_scalar($v) ? (string) $v : $m[0];
        }, $tpl);
    }
}

