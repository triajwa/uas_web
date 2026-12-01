<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExceptionController extends Controller
{
    public function __construct(private readonly ExceptionService $exceptionService) {}

    public function index(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('view', $shipment);

        return response()->json([
            'data' => $shipment->exceptions()->with(['reporter', 'resolver'])->get(),
        ]);
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('manageExceptions', $shipment);

        $exception = $this->exceptionService->report($shipment, $request->validated(), $request->user()->id);

        return response()->json([
            'message' => 'Shipment exception reported.',
            'data' => $exception,
        ], 201);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception): JsonResponse
    {
        $this->authorize('update', $exception);

        $updated = $this->exceptionService->updateStatus($exception, $request->validated(), $request->user()->id);

        return response()->json([
            'message' => 'Exception updated.',
            'data' => $updated,
        ]);
    }
}
