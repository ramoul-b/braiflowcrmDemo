<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaxRequest;
use App\Http\Requests\UpdateTaxRequest;
use App\Http\Resources\TaxResource;
use App\Models\Tax;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Taxes", description="TVA / taxes")
 */
class TaxController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Tax::class, 'tax');
    }

    /**
     * @OA\Get(
         *     path="/api/v1/taxes",
         *     tags={"Taxes"},
         *     security={{"BearerAuth":{}}},
         *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", default=50)),
         *     @OA\Parameter(name="active", in="query", required=false, @OA\Schema(type="boolean")),
         *     @OA\Response(response=200, description="Liste paginée de taxes")
         * )
         */
    public function index(Request $request): JsonResponse
    {
        $query = Tax::query();
        if ($request->has('active')) {
            $query->where('active', (bool)$request->query('active'));
        }
        $perPage = max(1, min((int) $request->query('per_page', 50), 100));
        $taxes = $query->orderBy('name')->paginate($perPage);
        $payload = TaxResource::collection($taxes)->response()->getData(true);
        return ApiService::response(['message' => 'Taxes retrieved successfully', 'data' => $payload]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/taxes",
     *   tags={"Taxes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Response(response=201, description="Taxe créée")
     * )
     */
    public function store(StoreTaxRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['account_id'] = $request->user()->account_id;
        $tax = Tax::query()->create($data);
        return ApiService::response(['message' => 'Tax created', 'data' => TaxResource::make($tax)->resolve()], 201);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/taxes/{id}",
     *   tags={"Taxes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Taxe retournée")
     * )
     */
    public function show(Tax $tax): JsonResponse
    {
        return ApiService::response(['message' => 'Tax retrieved', 'data' => TaxResource::make($tax)->resolve()]);
    }

    /**
     * @OA\Put(
     *   path="/api/v1/taxes/{id}",
     *   tags={"Taxes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Taxe mise à jour")
     * )
     */
    public function update(UpdateTaxRequest $request, Tax $tax): JsonResponse
    {
        $tax->update($request->validated());
        return ApiService::response(['message' => 'Tax updated', 'data' => TaxResource::make($tax)->resolve()]);
    }

    /**
     * @OA\Delete(
     *   path="/api/v1/taxes/{id}",
     *   tags={"Taxes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=204, description="No Content")
     * )
     */
    public function destroy(Tax $tax): \Illuminate\Http\Response
    {
        $tax->delete();
        return response()->noContent();
    }
}
