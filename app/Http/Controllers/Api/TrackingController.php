<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function __construct(private readonly TrackingService $trackingService) {}

    public function index(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('view', $shipment);

        $events = $shipment->trackingEvents()->with(['location', 'creator'])->get();

        return response()->json([
            'shipment_number' => $shipment->shipment_number,
            'current_status' => $shipment->current_status,
            'data' => $events,
        ]);
    }

    public function store(StoreTrackingEventRequest $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('addTrackingEvent', $shipment);

        $event = $this->trackingService->addEvent($shipment, $request->validated(), $request->user()->id);

        return response()->json([
            'message' => 'Tracking event recorded.',
            'data' => $event,
        ], 201);
    }
}
