<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;

class AiService
{
    /**
     * @param array<string, mixed> $context
     * @return array{summary:string,tokens:int,model:string}
     */
    public function summarize(string $input, array $context = []): array
    {
        $model = (string) config('ai.model', 'stub');
        if (! config('ai.enabled')) {
            return [
                'summary' => $context['summary'] ?? 'AI summary placeholder.',
                'tokens' => 0,
                'model' => $model,
            ];
        }

        return $this->openRouterChat([
            ['role' => 'system', 'content' => 'You are a concise business assistant. Summarize clearly in 3-5 bullet points.'],
            ['role' => 'user', 'content' => $input],
        ]);
    }

    /**
     * @param array<string, mixed> $context
     * @return array{subject:string,body:string,tokens:int,model:string}
     */
    public function draftEmail(string $prompt, array $context = []): array
    {
        $model = (string) config('ai.model', 'stub');
        if (! config('ai.enabled')) {
            return [
                'subject' => $context['subject'] ?? 'AI draft subject',
                'body' => $context['body'] ?? 'AI draft body placeholder.',
                'tokens' => 0,
                'model' => $model,
            ];
        }

        $result = $this->openRouterChat([
            ['role' => 'system', 'content' => 'You are a helpful CRM assistant. Draft a short, professional email. Respond with a subject line and body.'],
            ['role' => 'user', 'content' => $prompt],
        ]);

        $parts = $this->splitEmailDraft($result['summary'] ?? '');
        return [
            'subject' => $parts['subject'],
            'body' => $parts['body'],
            'tokens' => $result['tokens'] ?? 0,
            'model' => $result['model'] ?? $model,
        ];
    }

    /**
     * @param array<int, array{role:string, content:string}> $messages
     * @return array{summary:string,tokens:int,model:string}
     */
    private function openRouterChat(array $messages): array
    {
        $apiKey = (string) config('ai.openrouter.api_key');
        $baseUrl = rtrim((string) config('ai.openrouter.base_url'), '/');
        $site = (string) config('ai.openrouter.site');
        $title = (string) config('ai.openrouter.title');
        $model = (string) config('ai.model', 'openai/gpt-4o-mini');

        $resp = Http::withHeaders([
            'Authorization' => 'Bearer '.$apiKey,
            'HTTP-Referer' => $site,
            'X-Title' => $title,
        ])->post($baseUrl.'/chat/completions', [
            'model' => $model,
            'messages' => $messages,
            'max_tokens' => (int) config('ai.max_tokens', 800),
            'temperature' => (float) config('ai.temperature', 0.2),
        ]);

        if (! $resp->ok()) {
            throw new \RuntimeException('OpenRouter request failed: '.$resp->status());
        }

        $payload = $resp->json();
        $content = (string) ($payload['choices'][0]['message']['content'] ?? '');
        $tokens = (int) ($payload['usage']['total_tokens'] ?? 0);

        return [
            'summary' => trim($content) !== '' ? trim($content) : 'AI summary placeholder.',
            'tokens' => $tokens,
            'model' => $model,
        ];
    }

    /**
     * @return array{subject:string,body:string}
     */
    private function splitEmailDraft(string $content): array
    {
        $subject = 'AI draft subject';
        $body = trim($content);

        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $content) ?: [])));
        if (count($lines) > 1) {
            $subject = ltrim($lines[0], 'Subject: ');
            $body = trim(implode("\n", array_slice($lines, 1)));
        }

        return [
            'subject' => $subject !== '' ? $subject : 'AI draft subject',
            'body' => $body !== '' ? $body : 'AI draft body placeholder.',
        ];
    }
}
