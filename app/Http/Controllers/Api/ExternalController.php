<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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

        $result = $this->externalService->geocode($validated['query']);

        if (! $result['ok']) {
            return response()->json([
                'message' => $result['error'] ?? 'Geocoding failed.',
            ], 502);
        }

        return response()->json(['data' => $result['data']]);
    }

    public function weather(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = $this->externalService->getWeather(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
        );

        if (! $result['ok']) {
            return response()->json([
                'message' => $result['error'] ?? 'Weather lookup failed.',
            ], 502);
        }

        return response()->json(['data' => $result['data']]);
    }
}
