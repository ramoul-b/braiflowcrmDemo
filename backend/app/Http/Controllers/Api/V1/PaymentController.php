<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Api\ApiService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Payments", description="Paiements de factures")
 */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $service)
    {
    }

    /**
     * @OA\Post(
     *   path="/api/v1/invoices/{id}/payments",
     *   tags={"Payments"},
     *   security={{"BearerAuth":{}}},
     *   summary="Add a payment to an invoice",
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(type="object",
     *       @OA\Property(property="amount", type="number", format="float"),
     *       @OA\Property(property="method", type="string"),
     *       @OA\Property(property="paid_at", type="string", format="date"),
     *       @OA\Property(property="notes", type="string")
     *     )
     *   ),
     *   @OA\Response(response=201, description="Payment created",
     *     @OA\JsonContent(type="object",
     *       @OA\Property(property="message", type="string"),
     *       @OA\Property(property="data", type="object",
     *         @OA\Property(property="id", type="string"),
     *         @OA\Property(property="amount", type="number", format="float"),
     *         @OA\Property(property="method", type="string"),
     *         @OA\Property(property="paid_at", type="string", format="date"),
     *         @OA\Property(property="notes", type="string")
     *       )
     *     )
     *   )
     * )
     */
    public function store(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('create', [Payment::class, $invoice]);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['nullable', 'string', 'max:50'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $payment = $this->service->create($invoice, $data);

        return ApiService::response(['message' => 'Payment created', 'data' => [
            'id' => $payment->id,
            'amount' => (float) $payment->amount,
            'method' => $payment->method,
            'paid_at' => optional($payment->paid_at)->format('Y-m-d'),
            'notes' => $payment->notes,
        ]], 201);
    }

    /**
     * @OA\Delete(
     *   path="/api/v1/payments/{id}",
     *   tags={"Payments"},
     *   security={{"BearerAuth":{}}},
     *   summary="Delete a payment",
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=204, description="No Content")
     * )
     */
    public function destroy(Payment $payment): \Illuminate\Http\Response
    {
        $this->authorize('delete', $payment);

        $this->service->delete($payment);

        return response()->noContent();
    }
}
