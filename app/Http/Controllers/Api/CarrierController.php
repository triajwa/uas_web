<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarrierController extends Controller
{
    public function __construct(private readonly AuditService $auditService) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Carrier::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:20', 'unique:carriers,code'],
            'mode' => ['required', 'in:SEA,AIR,LAND,MULTIMODAL'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'tracking_url_template' => ['nullable', 'url', 'max:255'],
        ]);

        $carrier = Carrier::create($validated);

        $this->auditService->log('CARRIER_CREATED', 'Carrier', $carrier->id, newValues: $carrier->toArray(), userId: $request->user()->id);

        return response()->json([
            'message' => 'Carrier created successfully.',
            'data' => $carrier,
        ], 201);
    }
}
