<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CurrencyLookupRequest;
use App\Http\Requests\NewsLookupRequest;
use App\Services\ExternalIntegrationService;
use Illuminate\Http\JsonResponse;

class ExternalController extends Controller
{
    public function __construct(private readonly ExternalIntegrationService $externalService) {}

    public function currency(CurrencyLookupRequest $request): JsonResponse
    {
        $result = $this->externalService->getCurrencyRates(
            $request->baseCurrency(),
            $request->targetSymbols(),
            $request->amountValue(),
        );

        if (! $result['ok']) {
            return response()->json([
                'message' => $result['error'] ?? 'Data kurs mata uang tidak tersedia.',
            ], 502);
        }

        return response()->json(['data' => $result['data']]);
    }

    public function news(NewsLookupRequest $request): JsonResponse
    {
        $result = $this->externalService->getNews(
            $request->searchQuery(),
            $request->resultLimit(),
        );

        if (! $result['ok']) {
            return response()->json([
                'message' => $result['error'] ?? 'Data berita logistik tidak tersedia.',
            ], 502);
        }

        return response()->json(['data' => $result['data']]);
    }
}
