<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class ProductImportController extends Controller
{
    /**
     * Upload CSV, detect headers and return preview token + sample rows.
     */
    public function preview(Request $request): JsonResponse
    {
        $this->authorize('create', Product::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'delimiter' => ['nullable', 'string'],
            'has_header' => ['nullable', 'boolean'],
        ]);

        $file = $request->file('file');
        $path = $file?->getRealPath();
        if (! $path || ! is_readable($path)) {
            \Log::error('products.import.preview.unreadable', [
                'user_id' => Auth::id(),
                'path' => $path,
                'exists' => $path ? file_exists($path) : null,
            ]);
            return ApiService::response([
                'message' => __('messages.products.unable_to_retrieve'),
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        $raw = file_get_contents($path) ?: '';
        $firstLine = strtok($raw, "\n\r");
        $delimiter = (string) ($request->input('delimiter') ?: $this->detectDelimiter($firstLine));
        $hasHeader = (bool) $request->boolean('has_header', true);

        $handle = fopen($path, 'r');
        if (! $handle) {
            \Log::error('products.import.preview.fopen_failed', [
                'user_id' => Auth::id(),
                'path' => $path,
            ]);
            return ApiService::response([
                'message' => __('messages.products.unable_to_retrieve'),
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        $headers = [];
        $sample = [];
        $rowCount = 0;
        if ($hasHeader) {
            $headers = fgetcsv($handle, 0, $delimiter) ?: [];
        }
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false && count($sample) < 10) {
            if (! $hasHeader && $rowCount === 0) {
                $headers = array_map(static fn ($i) => 'col_'.($i + 1), array_keys($row));
            }
            $sample[] = $this->combineRow($headers, $row);
            $rowCount++;
        }
        fclose($handle);

        if (count($headers) === 0) {
            \Log::warning('products.import.preview.no_headers', [
                'user_id' => Auth::id(),
                'path' => $path,
            ]);
            return ApiService::response([
                'message' => __('messages.products.unable_to_retrieve'),
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        $token = (string) Str::uuid();
        $stored = Storage::disk('local')->putFileAs('tmp/imports', $file, $token.'.csv');
        if (! $stored) {
            \Log::error('products.import.preview.storage_failed', [
                'user_id' => Auth::id(),
                'token' => $token,
                'disk' => 'local',
                'directory' => 'tmp/imports',
            ]);
            return ApiService::response([
                'message' => __('messages.products.unable_to_retrieve'),
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }
        Storage::disk('local')->put('tmp/imports/'.$token.'.json', json_encode([
            'delimiter' => $delimiter,
            'has_header' => $hasHeader,
            'uploaded_by' => Auth::id(),
            'uploaded_at' => now()->toISOString(),
        ]));

        \Log::info('products.import.preview', [
            'user_id' => Auth::id(),
            'delimiter' => $delimiter,
            'has_header' => $hasHeader,
            'headers_count' => count($headers),
            'sample_rows' => count($sample),
        ]);

        return ApiService::response([
            'message' => __('messages.products.retrieved'),
            'data' => [
                'token' => $token,
                'headers' => $headers,
                'sample' => $sample,
                'detected' => [
                    'delimiter' => $delimiter,
                    'encoding' => 'utf-8',
                ],
            ],
        ]);
    }

    /**
     * Execute import using mapping provided by client.
     */
    public function execute(Request $request): JsonResponse
    {
        $this->authorize('create', Product::class);

        $validated = $request->validate([
            'token' => ['nullable', 'string'],
            'mapping' => ['required'],
            'defaults' => ['nullable'],
            'options' => ['nullable'],
        ]);

        $mapping = $validated['mapping'];
        if (is_string($mapping)) {
            $decoded = json_decode($mapping, true);
            if (is_array($decoded)) {
                $mapping = $decoded;
            }
        }
        if (! is_array($mapping)) {
            return ApiService::response([
                'message' => 'Invalid mapping',
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }
        $defaults = $validated['defaults'] ?? [];
        if (is_string($defaults)) {
            $d2 = json_decode($defaults, true);
            $defaults = is_array($d2) ? $d2 : [];
        }
        $options = $validated['options'] ?? [];
        if (is_string($options)) {
            $o2 = json_decode($options, true);
            $options = is_array($o2) ? $o2 : [];
        }

        $token = (string) ($validated['token'] ?? '');
        $path = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file?->getRealPath();
        } elseif ($token !== '') {
            if (! Storage::disk('local')->exists("tmp/imports/{$token}.csv")) {
                \Log::error('products.import.execute.missing_token_file', [
                    'user_id' => Auth::id(),
                    'token' => $token,
                ]);
                return ApiService::response([
                    'message' => __('messages.products.unable_to_retrieve'),
                ], ResponseAlias::HTTP_BAD_REQUEST);
            }
            $path = Storage::disk('local')->path("tmp/imports/{$token}.csv");
        }

        if (! $path || ! is_readable($path)) {
            \Log::error('products.import.execute.unreadable', [
                'user_id' => Auth::id(),
                'token' => $token,
                'path' => $path,
                'exists' => $path ? file_exists($path) : null,
            ]);
            return ApiService::response([
                'message' => __('messages.products.unable_to_retrieve'),
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        $meta = [
            'delimiter' => $options['delimiter'] ?? null,
            'has_header' => $options['has_header'] ?? null,
        ];
        if ($token && Storage::disk('local')->exists("tmp/imports/{$token}.json")) {
            $storedMeta = json_decode(Storage::disk('local')->get("tmp/imports/{$token}.json"), true) ?: [];
            $meta = array_merge($storedMeta, $meta);
        }

        $delimiter = (string) ($meta['delimiter'] ?: ',');
        $hasHeader = (bool) ($meta['has_header'] ?? true);

        $handle = fopen($path, 'r');
        if (! $handle) {
            \Log::error('products.import.execute.fopen_failed', [
                'user_id' => Auth::id(),
                'token' => $token,
                'path' => $path,
            ]);
            return ApiService::response([
                'message' => __('messages.products.unable_to_retrieve'),
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        $headers = [];
        $created = 0;
        $skipped = 0;
        $errors = [];
        $line = 0;

        DB::beginTransaction();
        try {
            if ($hasHeader) {
                $headers = fgetcsv($handle, 0, $delimiter) ?: [];
            }
            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $line++;
                if (! $hasHeader && $line === 1 && empty($headers)) {
                    $headers = array_map(static fn ($i) => 'col_'.($i + 1), array_keys($row));
                }
                $this->processRow($row, $headers, ['mapping' => $mapping, 'defaults' => $defaults], $created, $skipped, $errors, $line);
            }
            fclose($handle);
            if ($created === 0 && $skipped === 0) {
                DB::rollBack();
                return ApiService::response([
                    'message' => __('messages.products.unable_to_retrieve'),
                ], ResponseAlias::HTTP_BAD_REQUEST);
            }
            DB::commit();
        } catch (\Throwable $e) {
            fclose($handle);
            DB::rollBack();
            \Log::error('products.import.execute.exception', [
                'user_id' => Auth::id(),
                'token' => $token,
                'message' => $e->getMessage(),
                'line' => $line,
            ]);
            return ApiService::response([
                'message' => $e->getMessage(),
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        return ApiService::response([
            'message' => __('messages.products.created'),
            'data' => [
                'created' => $created,
                'skipped' => $skipped,
                'errors' => $errors,
            ],
        ]);
    }

    /**
     * @param  string[]  $headers
     * @param  string[]  $row
     * @return array<string,string>
     */
    private function combineRow(array $headers, array $row): array
    {
        $out = [];
        foreach ($row as $i => $v) {
            $key = $headers[$i] ?? ('col_'.($i + 1));
            $out[$key] = $v;
        }
        return $out;
    }

    /**
     * @param  string[]  $headers
     * @param  string[]  $row
     * @param  array{mapping:array<string,string>,defaults?:array<string,mixed>}  $data
     * @param  int  $created
     * @param  int  $skipped
     * @param  array<int,array<string,mixed>>  $errors
     */
    private function processRow(array $row, array $headers, array $data, int &$created, int &$skipped, array &$errors, int $line = 0): void
    {
        $user = Auth::user();
        $accountId = $user?->account_id;

        $source = $this->combineRow($headers, $row);
        $mapping = $data['mapping'] ?? [];
        $defaults = $data['defaults'] ?? [];

        $payload = [
            'account_id' => $accountId,
            'team_id' => $defaults['team_id'] ?? ($user?->team_id),
            'owner_id' => $defaults['owner_id'] ?? ($user?->id),
            'sku' => '',
            'name' => '',
            'unit_price' => null,
            'currency' => null,
            'tax_id' => null,
            'active' => true,
        ];

        $allowed = [
            '__ignore__',
            'sku',
            'name',
            'unit_price',
            'currency',
            'tax_id',
            'active',
        ];

        foreach ($source as $col => $val) {
            $target = $mapping[$col] ?? '__ignore__';
            if (! in_array($target, $allowed, true)) {
                $target = '__ignore__';
            }
            if ($target === '__ignore__' || $target === '' || $target === null) {
                continue;
            }
            $v = is_string($val) ? trim($val) : $val;
            if ($target === 'unit_price') {
                $normalized = is_string($v) ? str_replace(',', '.', $v) : $v;
                $payload['unit_price'] = is_numeric($normalized) ? (float) $normalized : null;
                continue;
            }
            if ($target === 'tax_id') {
                // Temporarily store raw CSV value; we will resolve to an actual Tax ID later.
                $payload['tax_id'] = is_string($v) ? trim($v) : $v;
                continue;
            }
            if ($target === 'active') {
                $lower = is_string($v) ? strtolower($v) : $v;
                $payload['active'] = in_array($lower, ['1', 'true', 'yes', 'y', 'oui', 'si'], true);
                continue;
            }
            if (array_key_exists($target, $payload)) {
                $payload[$target] = $v;
            }
        }

        if ($payload['sku'] === '' && $payload['name'] === '') {
            $skipped++;
            return;
        }

        // Resolve tax_id: allow providing either the actual tax ULID or a rate (e.g. "22" or "22%").
        if (! empty($payload['tax_id'])) {
            $taxIdRaw = (string) $payload['tax_id'];
            $taxModel = null;

            // Try direct ID match for this account
            try {
                $taxModel = \App\Models\Tax::query()
                    ->where('account_id', $accountId)
                    ->where('id', $taxIdRaw)
                    ->first();
            } catch (\Throwable) {
                $taxModel = null;
            }

            // Fallback: interpret as rate (e.g. "22" or "22%")
            if (! $taxModel) {
                $rateString = rtrim($taxIdRaw, " \t\n\r\0\x0B%");
                if ($rateString !== '' && is_numeric($rateString)) {
                    $rate = (float) $rateString;
                    $taxModel = \App\Models\Tax::query()
                        ->where('account_id', $accountId)
                        ->where('rate', $rate)
                        ->first();
                }
            }

            $payload['tax_id'] = $taxModel?->id ?? null;
        } else {
            $payload['tax_id'] = null;
        }

        try {
            Product::query()->create([
                'account_id' => $payload['account_id'],
                'team_id' => $payload['team_id'],
                'owner_id' => $payload['owner_id'],
                'sku' => (string) $payload['sku'],
                'name' => (string) $payload['name'],
                'unit_price' => $payload['unit_price'] ?? 0,
                'currency' => $payload['currency'] ?: ($user?->account?->currency ?? 'EUR'),
                'tax_id' => $payload['tax_id'] ?: null,
                'active' => (bool) $payload['active'],
            ]);
            $created++;
        } catch (\Throwable $e) {
            $skipped++;
            $errors[] = [
                'line' => $line,
                'message' => $e->getMessage(),
            ];
        }
    }

    private function detectDelimiter(?string $line): string
    {
        if (! $line) {
            return ',';
        }
        $candidates = [',', ';', "\t"];
        $best = ',';
        $bestCount = 0;
        foreach ($candidates as $candidate) {
            $count = substr_count($line, $candidate);
            if ($count > $bestCount) {
                $best = $candidate;
                $bestCount = $count;
            }
        }
        return $best;
    }
}
