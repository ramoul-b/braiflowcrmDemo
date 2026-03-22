<?php

namespace App\Services\License;

use Illuminate\Support\Facades\File;

class LicenseService
{
    public function isRequired(): bool
    {
        return (bool) config('license.required');
    }

    public function isActive(): bool
    {
        $status = $this->status();
        return $status['active'] === true;
    }

    /**
     * @return array{active:bool,reason?:string,exp?:int,sub?:string,plan?:string}
     */
    public function status(): array
    {
        $store = (string) config('license.store_path');
        if (! File::exists($store)) {
            return ['active' => false, 'reason' => 'missing'];
        }
        $raw = File::get($store);
        $data = json_decode($raw, true) ?: [];
        $token = (string) ($data['token'] ?? '');
        if ($token === '') {
            return ['active' => false, 'reason' => 'missing'];
        }
        $payload = $this->decodeJwtPayload($token);
        if (! is_array($payload)) {
            return ['active' => false, 'reason' => 'invalid'];
        }
        // Basic exp/nbf checks with leeway
        $leeway = (int) config('license.leeway', 60);
        $now = time();
        $exp = isset($payload['exp']) ? (int) $payload['exp'] : null;
        if ($exp !== null && $exp < ($now - $leeway)) {
            return ['active' => false, 'reason' => 'expired', 'exp' => $exp];
        }
        $nbf = isset($payload['nbf']) ? (int) $payload['nbf'] : null;
        if ($nbf !== null && $nbf > ($now + $leeway)) {
            return ['active' => false, 'reason' => 'not_yet_valid'];
        }
        // Optional signature check for HS256
        if (! $this->verify($token)) {
            return ['active' => false, 'reason' => 'signature'];
        }
        return [
            'active' => true,
            'exp' => $exp,
            'sub' => isset($payload['sub']) ? (string) $payload['sub'] : null,
            'plan' => isset($payload['plan']) ? (string) $payload['plan'] : null,
        ];
    }

    /**
     * Persist token to store if valid. Returns status array (same shape as status()).
     * @param string $token
     * @return array<string,mixed>
     */
    public function activate(string $token): array
    {
        $payload = $this->decodeJwtPayload($token);
        if (! is_array($payload)) {
            return ['active' => false, 'reason' => 'invalid'];
        }
        if (! $this->verify($token)) {
            return ['active' => false, 'reason' => 'signature'];
        }
        $store = (string) config('license.store_path');
        File::put($store, json_encode(['token' => $token, 'payload' => $payload]));
        return $this->status();
    }

    /**
     * Very small HS256 verifier for local on‑prem.
     */
    private function verify(string $token): bool
    {
        $secret = (string) config('license.secret');
        if ($secret === '') {
            // If no secret configured, accept payload only (useful for dev)
            return true;
        }
        [$h, $p, $s] = array_pad(explode('.', $token), 3, '');
        if ($h === '' || $p === '' || $s === '') return false;
        $sig = rtrim(strtr(base64_encode(hash_hmac('sha256', $h.'.'.$p, $secret, true)), '+/', '-_'), '=');
        return hash_equals($sig, $s);
    }

    /**
     * @return array<string,mixed>|null
     */
    private function decodeJwtPayload(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) < 2) return null;
        $payloadB64 = $parts[1];
        $json = base64_decode(strtr($payloadB64, '-_', '+/'));
        if ($json === false) return null;
        $data = json_decode($json, true);
        return is_array($data) ? $data : null;
    }
}
