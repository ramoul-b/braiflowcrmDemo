<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Services\Api\ApiService;
use App\Services\Api\V1\ContactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class ContactImportController extends Controller
{
    public function __construct(private readonly ContactService $service)
    {
    }

    /**
     * Upload CSV, detect headers and return preview token + sample rows.
     */
    public function preview(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'delimiter' => ['nullable', 'string'],
            'has_header' => ['nullable', 'boolean'],
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath();
        if (! $path || ! is_readable($path)) {
            return ApiService::response([
                'message' => __('messages.contacts.unable_to_retrieve'),
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        $raw = file_get_contents($path) ?: '';
        $firstLine = strtok($raw, "\n\r");
        $delimiter = (string) ($request->input('delimiter') ?: $this->detectDelimiter($firstLine));
        $hasHeader = (bool) $request->boolean('has_header', true);

        $handle = fopen($path, 'r');
        if (! $handle) {
            return ApiService::response([
                'message' => __('messages.contacts.unable_to_retrieve'),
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
                // Synthesize headers as col_1, col_2, ...
                $headers = array_map(static fn ($i) => 'col_'.($i + 1), array_keys($row));
            }
            $sample[] = $this->combineRow($headers, $row);
            $rowCount++;
        }
        fclose($handle);

        $token = (string) Str::uuid();
        $stored = Storage::disk('local')->putFileAs('tmp/imports', $file, $token.'.csv');
        // save metadata
        Storage::disk('local')->put('tmp/imports/'.$token.'.json', json_encode([
            'delimiter' => $delimiter,
            'has_header' => $hasHeader,
            'uploaded_by' => Auth::id(),
            'uploaded_at' => now()->toISOString(),
        ]));

        // Log basic preview info (debug only)
        \Log::info('contacts.import.preview', [
            'user_id' => Auth::id(),
            'delimiter' => $delimiter,
            'has_header' => $hasHeader,
            'headers_count' => count($headers),
            'sample_rows' => count($sample),
        ]);

        return ApiService::response([
            'message' => __('messages.contacts.retrieved'),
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
        // Accept both JSON (application/json) and multipart (form-data) payloads
        $validated = $request->validate([
            'token' => ['nullable', 'string'],
            'mapping' => ['required'], // may be array or JSON string when multipart
            'defaults' => ['nullable'],
            'options' => ['nullable'],
        ]);

        // Normalize mapping/defaults/options to arrays
        $mapping = $validated['mapping'];
        if (is_string($mapping)) { $decoded = json_decode($mapping, true); if (is_array($decoded)) { $mapping = $decoded; } }
        if (! is_array($mapping)) {
            return ApiService::response([
                'message' => 'Invalid mapping',
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }
        $defaults = $validated['defaults'] ?? [];
        if (is_string($defaults)) { $d2 = json_decode($defaults, true); if (is_array($d2)) { $defaults = $d2; } else { $defaults = []; } }
        $options = $validated['options'] ?? [];
        if (is_string($options)) { $o2 = json_decode($options, true); if (is_array($o2)) { $options = $o2; } else { $options = []; } }

        $token = (string) ($validated['token'] ?? '');
        $meta = $token ? $this->readMeta($token) : [];

        // Determine delimiter/hasHeader from options or meta or defaults
        $delimiterOpt = $options['delimiter'] ?? $meta['delimiter'] ?? 'auto';
        $hasHeader = (bool) ($options['has_header'] ?? $meta['has_header'] ?? true);
        $debug = [
            'user_id' => Auth::id(),
            'token' => $token,
            'delimiter_opt' => $delimiterOpt,
            'has_header' => $hasHeader,
            'mapping_keys' => array_keys($mapping ?? []),
            'defaults' => [
                'owner_id' => $defaults['owner_id'] ?? null,
                'team_id' => $defaults['team_id'] ?? null,
            ],
        ];

        // Source: use uploaded file if provided, else use token file
        $uploaded = $request->file('file');
        if ($uploaded && $uploaded->isValid()) {
            $path = $uploaded->getRealPath();
        } else {
            $path = null;
            if ($token) {
                $diskPath = 'tmp/imports/'.$token.'.csv';
                if (\Storage::disk('local')->exists($diskPath)) {
                    // Use disk path to support Storage::fake() in tests
                    $path = \Storage::disk('local')->path($diskPath);
                } else {
                    // Fallback to physical storage path
                    $path = storage_path('app/'.$diskPath);
                }
            }
        }
        if (! $path || ! is_readable($path)) {
            \Log::warning('contacts.import.execute.invalid_token', $debug + ['has_upload' => (bool)$uploaded]);
            return ApiService::response([
                'message' => 'Invalid token or file missing',
                'debug' => config('app.debug') ? ($debug + ['has_upload' => (bool)$uploaded]) : null,
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        $handle = fopen($path, 'r');
        if (! $handle) {
            \Log::warning('contacts.import.execute.open_failed', $debug);
            return ApiService::response([
                'message' => __('messages.contacts.unable_to_create'),
                'debug' => config('app.debug') ? $debug : null,
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        // Detect delimiter when requested
        $firstLine = fgets($handle) ?: '';
        if ($delimiterOpt === 'auto') {
            $delimiter = $this->detectDelimiter($firstLine);
        } else {
            $delimiter = (string) $delimiterOpt;
        }
        // Rewind to beginning to re-read with fgetcsv
        rewind($handle);

        $headers = [];
        if ($hasHeader) {
            $headers = fgetcsv($handle, 0, $delimiter) ?: [];
        }
        $created = 0;
        $skipped = 0;
        $errors = [];

        if (! $hasHeader && empty($headers)) {
            // build headers from first row shape
            $peek = fgetcsv($handle, 0, $delimiter) ?: null;
            if ($peek === null) {
                fclose($handle);
                \Log::warning('contacts.import.execute.empty_csv', $debug);
                return ApiService::response([
                    'message' => 'Empty CSV or unable to read first line',
                    'debug' => config('app.debug') ? $debug : null,
                ], ResponseAlias::HTTP_BAD_REQUEST);
            }
            $headers = array_map(static fn ($i) => 'col_'.($i + 1), array_keys($peek));
            // reprocess first row
            $this->processRow($peek, $headers, ['mapping' => $mapping, 'defaults' => $defaults], $created, $skipped, $errors, $hasHeader ? 1 : 0);
        }
        $line = $hasHeader ? 1 : 0;
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $line++;
            $this->processRow($row, $headers, ['mapping' => $mapping, 'defaults' => $defaults], $created, $skipped, $errors, $line);
        }
        fclose($handle);

        \Log::info('contacts.import.execute.summary', [
            'user_id' => Auth::id(),
            'token' => $token,
            'created' => $created,
            'skipped' => $skipped,
            'errors_count' => count($errors),
        ]);

        return ApiService::response([
            'message' => __('messages.contacts.created'),
            'data' => compact('created', 'skipped', 'errors'),
        ]);
    }

    /**
     * @param  array<string,mixed>  $meta
     * @return array<string,mixed>
     */
    private function readMeta(string $token): array
    {
        $metaPath = 'tmp/imports/'.$token.'.json';
        if (! Storage::disk('local')->exists($metaPath)) return [];
        $raw = Storage::disk('local')->get($metaPath);
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function detectDelimiter(string $firstLine): string
    {
        $candidates = [',', ';', "\t", '|'];
        $best = ',';
        $bestCount = -1;
        foreach ($candidates as $c) {
            $count = substr_count($firstLine, $c);
            if ($count > $bestCount) { $bestCount = $count; $best = $c; }
        }
        return $best;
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
            'first_name' => '',
            'last_name' => '',
            'email' => '',
            'phone' => '',
            'company_id' => null,
            'notes' => '',
        ];

        // Only allow known targets
        $allowed = [
            '__ignore__',
            // contact fields
            'first_name','last_name','email','phone','owner_id','team_id','notes',
            // company-related virtual fields
            'company_id','company_name','company_website','company_domain','company_sector','company_city','company_region','company_country',
        ];
        $company = [
            'name' => null,
            'website' => null,
            'domain' => null,
            'sector' => null,
            'city' => null,
            'region' => null,
            'country' => null,
        ];
        foreach ($source as $col => $val) {
            $target = $mapping[$col] ?? '__ignore__';
            if (! in_array($target, $allowed, true)) { $target = '__ignore__'; }
            if ($target === '__ignore__' || $target === '' || $target === null) continue;
            $v = is_string($val) ? trim($val) : $val;
            if (array_key_exists($target, $payload)) { $payload[$target] = $v; continue; }
            if ($target === 'company_name') { $company['name'] = (string) $v; continue; }
            if ($target === 'company_website') { $company['website'] = (string) $v; continue; }
            if ($target === 'company_domain') { $company['domain'] = (string) $v; continue; }
            if ($target === 'company_sector') { $company['sector'] = (string) $v; continue; }
            if ($target === 'company_city') { $company['city'] = (string) $v; continue; }
            if ($target === 'company_region') { $company['region'] = (string) $v; continue; }
            if ($target === 'company_country') { $company['country'] = (string) $v; continue; }
        }

        // Skip if no usable identity
        if (($payload['first_name'] === '' && $payload['last_name'] === '') && $payload['email'] === '' && $payload['phone'] === '') {
            $skipped++;
            return;
        }

        try {
            // Upsert company if provided by name/domain/website
            if (! empty($company['name']) || ! empty($company['domain']) || ! empty($company['website'])) {
                $name = $company['name'] ? (string) $company['name'] : null;
                $domain = (string) ($company['domain'] ?? '');
                $website = (string) ($company['website'] ?? '');
                // Derive domain from website if needed
                if ($website && $domain === '') {
                    try { $u = $website; if (!preg_match('/^https?:\/\//i', $u)) $u = 'https://'.$u; $host = parse_url($u, PHP_URL_HOST); $domain = is_string($host) ? strtolower($host) : ''; } catch (\Throwable) {}
                }
                $companyModel = null;
                if ($domain !== '') {
                    $companyModel = \App\Models\Company::query()->where('account_id', $accountId)->where('domain', $domain)->first();
                }
                if (! $companyModel && $name) {
                    $companyModel = \App\Models\Company::query()->where('account_id', $accountId)->where('name', $name)->first();
                }
                if (! $companyModel) {
                    $companyModel = \App\Models\Company::query()->create([
                        'account_id' => $accountId,
                        'team_id' => $payload['team_id'] ?? null,
                        'owner_id' => $payload['owner_id'] ?? null,
                        'name' => $name ?? ($domain ?: ($website ?: '')),
                        'domain' => $domain ?: null,
                        'website' => $website ?: ($domain ? ('https://'.$domain) : null),
                        'sector' => $company['sector'] ?: null,
                        'city' => $company['city'] ?: null,
                        'region' => $company['region'] ?: null,
                        'country' => $company['country'] ?: null,
                    ]);
                } else {
                    $changes = [];
                    if ($name && $companyModel->name !== $name) $changes['name'] = $name;
                    if ($domain && $companyModel->domain !== $domain) $changes['domain'] = $domain;
                    if ($website && $companyModel->website !== $website) $changes['website'] = $website;
                    if (!empty($company['sector']) && $companyModel->sector !== $company['sector']) $changes['sector'] = (string) $company['sector'];
                    if (!empty($company['city']) && $companyModel->city !== $company['city']) $changes['city'] = (string) $company['city'];
                    if (!empty($company['region']) && $companyModel->region !== $company['region']) $changes['region'] = (string) $company['region'];
                    if (!empty($company['country']) && $companyModel->country !== $company['country']) $changes['country'] = (string) $company['country'];
                    if (! empty($changes)) $companyModel->update($changes);
                }
                $payload['company_id'] = $companyModel->id;
            }
            $this->service->create($payload);
            $created++;
        } catch (\Throwable $e) {
            $skipped++;
            $errors[] = [
                'line' => $line,
                'message' => $e->getMessage(),
            ];
        }
    }
}
