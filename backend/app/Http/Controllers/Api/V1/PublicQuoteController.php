<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuoteResource;
use App\Models\AuditLog;
use App\Models\Quote;
use App\Services\Api\ApiService;
use App\Services\PdfService;
use App\Services\QuotePublicLinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Public Quotes", description="Endpoints publics pour consulter/valider un devis")
 */
class PublicQuoteController extends Controller
{
    public function __construct(private readonly QuotePublicLinkService $links, private readonly PdfService $pdf)
    {
    }

    /**
     * @OA\Get(
     *   path="/api/v1/public/quotes/{token}",
     *   tags={"Public Quotes"},
     *   @OA\Parameter(name="token", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Devis public retourné")
     * )
     */
    public function show(string $token, Request $request): JsonResponse
    {
        $result = $this->links->validate($token);
        if (! $result['valid']) {
            return ApiService::response(['message' => 'Invalid token', 'data' => ['reason' => $result['reason'] ?? 'invalid']], 404);
        }
        /** @var Quote $quote */
        $quote = $result['quote'];

        // Ensure PDF exists to allow download URL in resource
        if (! $quote->pdf_path) {
            $this->pdf->renderQuote($quote);
        }

        AuditLog::create([
            'account_id' => $quote->account_id,
            'team_id' => $quote->team_id,
            'user_id' => null,
            'action' => 'quote.viewed',
            'subject_type' => Quote::class,
            'subject_id' => $quote->id,
            'properties' => ['public' => true],
        ]);

        return ApiService::response(['message' => 'Quote', 'data' => QuoteResource::make($quote->load('lines.product'))->resolve()]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/public/quotes/{token}/accept",
     *   tags={"Public Quotes"},
     *   @OA\Parameter(name="token", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Devis accepté"),
     *   @OA\Response(response=404, description="Token invalide")
     * )
     */
    public function accept(string $token): JsonResponse
    {
        $result = $this->links->validate($token);
        if (! $result['valid']) {
            return ApiService::response(['message' => 'Invalid token', 'data' => ['reason' => $result['reason'] ?? 'invalid']], 404);
        }
        /** @var Quote $quote */
        $quote = $result['quote'];
        $quote->status = 'accepted';
        $quote->save();

        if (config('quotes.mark_deal_won_on_accept', false) && $quote->deal) {
            $quote->deal->status = 'won';
            $quote->deal->save();
        }

        AuditLog::create([
            'account_id' => $quote->account_id,
            'team_id' => $quote->team_id,
            'user_id' => null,
            'action' => 'quote.accepted',
            'subject_type' => Quote::class,
            'subject_id' => $quote->id,
            'properties' => ['public' => true],
        ]);

        return ApiService::response(['message' => 'Quote accepted', 'data' => QuoteResource::make($quote)->resolve()]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/public/quotes/{token}/decline",
     *   tags={"Public Quotes"},
     *   @OA\Parameter(name="token", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Devis refusé"),
     *   @OA\Response(response=404, description="Token invalide")
     * )
     */
    public function decline(string $token): JsonResponse
    {
        $result = $this->links->validate($token);
        if (! $result['valid']) {
            return ApiService::response(['message' => 'Invalid token', 'data' => ['reason' => $result['reason'] ?? 'invalid']], 404);
        }
        /** @var Quote $quote */
        $quote = $result['quote'];
        $quote->status = 'declined';
        $quote->save();

        AuditLog::create([
            'account_id' => $quote->account_id,
            'team_id' => $quote->team_id,
            'user_id' => null,
            'action' => 'quote.declined',
            'subject_type' => Quote::class,
            'subject_id' => $quote->id,
            'properties' => ['public' => true],
        ]);

        return ApiService::response(['message' => 'Quote declined', 'data' => QuoteResource::make($quote)->resolve()]);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/public/quotes/{token}/preview",
     *   tags={"Public Quotes"},
     *   @OA\Parameter(name="token", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="HTML preview public")
     * )
     */
    public function preview(string $token)
    {
        $result = $this->links->validate($token);
        if (! $result['valid']) {
            abort(404);
        }
        /** @var Quote $quote */
        $quote = $result['quote'];
        $quote->load(['company', 'contact', 'lines.product', 'lines.tax']);
        // Ensure a PDF/html is available if other flows rely on it
        if (! $quote->pdf_path) {
            $this->pdf->renderQuote($quote);
        }
        $viewData = $this->pdf->buildQuoteViewData($quote);
        return response()->view('pdf.quote', $viewData);
    }
}
