<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function __construct(private readonly AuditService $auditService) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Location::query()->orderBy('country')->orderBy('city')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:20', 'unique:locations,code'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:PORT,AIRPORT,HUB,WAREHOUSE'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $location = Location::create($validated);

        $this->auditService->log('LOCATION_CREATED', 'Location', $location->id, newValues: $location->toArray(), userId: $request->user()->id);

        return response()->json([
            'message' => 'Location created successfully.',
            'data' => $location,
        ], 201);
    }
}
