<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CurrencyLookupRequest;
use App\Http\Requests\NewsLookupRequest;
use App\Services\ExternalIntegrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExternalController extends Controller
{
    public function __construct(private readonly ExternalIntegrationService $externalService) {}

    public function geocode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:150'],
        ]);

        return $this->toJsonResponse(
            $this->externalService->geocode($validated['query']),
            'Geocoding failed.',
        );
    }

    public function weather(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        return $this->toJsonResponse(
            $this->externalService->getWeather(
                (float) $validated['latitude'],
                (float) $validated['longitude'],
            ),
            'Weather lookup failed.',
        );
    }

    public function currency(CurrencyLookupRequest $request): JsonResponse
    {
        return $this->toJsonResponse(
            $this->externalService->getCurrencyRates(
                $request->baseCurrency(),
                $request->targetSymbols(),
                $request->amountValue(),
            ),
            'Currency lookup failed.',
        );
    }

    public function news(NewsLookupRequest $request): JsonResponse
    {
        return $this->toJsonResponse(
            $this->externalService->getNews(
                $request->searchQuery(),
                $request->resultLimit(),
            ),
            'News lookup failed.',
        );
    }

    /**
     * @param  array{ok: bool, data?: array<string, mixed>, error?: string}  $result
     */
    private function toJsonResponse(array $result, string $fallbackError): JsonResponse
    {
        if (! $result['ok']) {
            return response()->json([
                'message' => $result['error'] ?? $fallbackError,
            ], 502);
        }

        return response()->json(['data' => $result['data']]);
    }
}
