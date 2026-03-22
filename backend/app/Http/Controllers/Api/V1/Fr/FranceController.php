<?php

namespace App\Http\Controllers\Api\V1\Fr;

use App\Http\Controllers\Controller;
use App\Rules\Bic;
use App\Rules\FrSiren;
use App\Rules\FrSiret;
use App\Rules\FrVat;
use App\Rules\Iban;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FranceController extends Controller
{
    public function legal(Request $request): JsonResponse
    {
        $account = $request->user()->account;
        $legal = (array) (($account->features['fr'] ?? [])['legal'] ?? []);

        return ApiService::response([
            'message' => 'FR legal retrieved',
            'data' => $legal,
        ]);
    }

    public function updateLegal(Request $request): JsonResponse
    {
        $data = $request->validate([
            'siren' => ['nullable', new FrSiren],
            'siret' => ['nullable', new FrSiret],
            'vat' => ['nullable', new FrVat],
            'rcs_city' => ['nullable', 'string', 'max:120'],
            'ape' => ['nullable', 'string', 'max:10'],
            'iban' => ['nullable', new Iban('FR')],
            'bic' => ['nullable', new Bic],
        ]);

        $account = $request->user()->account()->lockForUpdate()->first();
        $features = (array) ($account->features ?? []);
        $features['fr'] = $features['fr'] ?? [];
        $features['fr']['legal'] = $data;
        $account->update(['features' => $features, 'country_code' => $account->country_code ?: 'FR', 'tax_pack' => $account->tax_pack ?: 'france']);

        return ApiService::response([
            'message' => 'FR legal updated',
        ]);
    }
}

