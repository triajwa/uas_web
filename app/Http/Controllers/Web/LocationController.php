<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\AuditService;
use App\Services\ExternalIntegrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ExternalIntegrationService $externalService,
    ) {}

    public function index(Request $request): View
    {
        $query = Location::query()->orderBy('country')->orderBy('city')->orderBy('name');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('country', 'like', "%{$search}%");
            });
        }

        $locations = $query->paginate(25)->withQueryString();

        return view('locations.index', compact('locations'));
    }

    public function store(Request $request): RedirectResponse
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
        $this->auditService->log('LOCATION_CREATED', 'Location', $location->id, newValues: $location->toArray());

        return redirect()->route('locations.index')->with('success', "Location {$location->name} added.");
    }

    public function geocode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:150'],
        ]);

        $result = $this->externalService->geocode($validated['query']);

        if (! $result['ok']) {
            return response()->json(['message' => $result['error'] ?? 'Geocoding failed.'], 502);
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
            return response()->json(['message' => $result['error'] ?? 'Data cuaca tidak tersedia.'], 502);
        }

        return response()->json(['data' => $result['data']]);
    }
}
