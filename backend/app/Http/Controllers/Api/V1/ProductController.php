<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Products", description="Catalogue produits")
 */
class ProductController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Product::class, 'product');
    }

    /**
     * @OA\Get(
         *     path="/api/v1/products",
         *     tags={"Products"},
         *     security={{"BearerAuth":{}}},
         *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", default=20)),
         *     @OA\Parameter(name="q", in="query", required=false, description="Recherche sur sku|name", @OA\Schema(type="string")),
         *     @OA\Parameter(name="sort", in="query", required=false, description="Tri: name|unit_price|active, préfixer par - pour desc", @OA\Schema(type="string")),
         *     @OA\Response(response=200, description="Liste paginée de produits")
         * )
         */
    public function index(Request $request): JsonResponse
    {
        $query = Product::query();

        // Free-text search on sku|name
        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('sku', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");
            });
        }

        // Sorting
        $sort = (string) $request->query('sort', 'name');
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');
        $allowed = ['name', 'unit_price', 'active'];
        if (! in_array($column, $allowed, true)) {
            $column = 'name';
            $direction = 'asc';
        }

        $perPage = max(1, min((int) $request->query('per_page', 20), 100));

        $products = $query->orderBy($column, $direction)->paginate($perPage);
        $payload = ProductResource::collection($products)->response()->getData(true);
        return ApiService::response(['message' => 'Products retrieved successfully', 'data' => $payload]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/products",
     *   tags={"Products"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Response(response=201, description="Produit créé")
     * )
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['currency'] = strtoupper($data['currency'] ?? ($request->user()->account->currency ?? 'EUR'));

        // Multi-tenant inference
        $data['account_id'] = $request->user()->account_id;
        $data['team_id'] = $request->user()->team_id;
        $data['owner_id'] = $request->user()->id;

        // Unique SKU per account validation
        $request->validate([
            'sku' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('products', 'sku')->where(function ($q) use ($request) {
                $q->where('account_id', $request->user()->account_id);
            })],
        ]);

        $product = Product::query()->create($data);
        return ApiService::response(['message' => 'Product created', 'data' => ProductResource::make($product)->resolve()], 201);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/products/{id}",
     *   tags={"Products"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Produit retourné")
     * )
     */
    public function show(Product $product): JsonResponse
    {
        return ApiService::response(['message' => 'Product retrieved', 'data' => ProductResource::make($product)->resolve()]);
    }

    /**
     * @OA\Put(
     *   path="/api/v1/products/{id}",
     *   tags={"Products"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Produit mis à jour")
     * )
     */
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $data = $request->validated();
        $product->update($data);
        return ApiService::response(['message' => 'Product updated', 'data' => ProductResource::make($product)->resolve()]);
    }

    /**
     * @OA\Delete(
     *   path="/api/v1/products/{id}",
     *   tags={"Products"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=204, description="No Content")
     * )
     */
    public function destroy(Product $product): \Illuminate\Http\Response
    {
        $product->delete();
        return response()->noContent();
    }
}
