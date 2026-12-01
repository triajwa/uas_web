<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\EtaService;
use App\Services\ExceptionService;
use App\Services\ExternalIntegrationService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly ShipmentService $shipmentService,
        private readonly TrackingService $trackingService,
        private readonly ExceptionService $exceptionService,
        private readonly EtaService $etaService,
        private readonly ExternalIntegrationService $externalService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Shipment::class);

        $shipments = $this->dashboardService
            ->filteredShipmentsQuery($request->user(), $request->all())
            ->paginate(10)
            ->withQueryString();

        $carriers = Carrier::query()->orderBy('name')->get();
        $locations = Location::query()->orderBy('city')->get();
        $statuses = config('cargotrace.statuses');

        return view('shipments.index', compact('shipments', 'carriers', 'locations', 'statuses'));
    }

    public function history(Request $request): View
    {
        $this->authorize('viewAny', Shipment::class);

        $shipments = $this->dashboardService
            ->filteredShipmentsQuery($request->user(), $request->all())
            ->whereIn('current_status', ['DELIVERED', 'CANCELLED'])
            ->paginate(10)
            ->withQueryString();

        return view('shipments.history', compact('shipments'));
    }

    public function create(): View
    {
        $this->authorize('create', Shipment::class);

        $customers = User::query()->where('role', User::ROLE_CUSTOMER)->where('is_active', true)->orderBy('name')->get();
        $carriers = Carrier::query()->where('is_active', true)->orderBy('name')->get();
        $locations = Location::query()->orderBy('country')->orderBy('city')->get();

        return view('shipments.create', compact('customers', 'carriers', 'locations'));
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $this->authorize('create', Shipment::class);

        $shipment = $this->shipmentService->create($request->validated(), $request->user()->id);

        return redirect()->route('shipments.show', $shipment)->with('success', "Shipment {$shipment->shipment_number} created.");
    }

    public function show(Shipment $shipment): View
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents.location',
            'trackingEvents.creator',
            'exceptions.reporter',
            'exceptions.resolver',
        ]);

        $locations = Location::query()->orderBy('city')->get();
        $allowedNextStatuses = config("cargotrace.status_transitions.{$shipment->current_status}", []);
        $thresholdHours = $this->etaService->getDelayThresholdHours();

        // Fetch weather for the latest tracking point (or destination)
        $latestWithCoords = $shipment->trackingEvents->reverse()->first(fn ($e) => $e->latitude && $e->longitude);
        $weatherLat = $latestWithCoords?->latitude ?? $shipment->destinationLocation->latitude;
        $weatherLng = $latestWithCoords?->longitude ?? $shipment->destinationLocation->longitude;
        $weatherLabel = $latestWithCoords?->location_name ?? $shipment->destinationLocation->name;
        $weather = $this->externalService->getWeather((float) $weatherLat, (float) $weatherLng);

        return view('shipments.show', compact(
            'shipment',
            'locations',
            'allowedNextStatuses',
            'thresholdHours',
            'weather',
            'weatherLabel'
        ));
    }

    public function edit(Shipment $shipment): View
    {
        $this->authorize('update', $shipment);

        $carriers = Carrier::query()->where('is_active', true)->orderBy('name')->get();
        $statuses = config('cargotrace.statuses');

        return view('shipments.edit', compact('shipment', 'carriers', 'statuses'));
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('update', $shipment);

        $this->shipmentService->update($shipment, $request->validated(), $request->user()->id);

        return redirect()->route('shipments.show', $shipment)->with('success', 'Shipment updated.');
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('delete', $shipment);

        $this->shipmentService->delete($shipment, $request->user()->id);

        return redirect()->route('shipments.index')->with('success', 'Shipment deleted.');
    }

    public function addTrackingEvent(StoreTrackingEventRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('addTrackingEvent', $shipment);

        $this->trackingService->addEvent($shipment, $request->validated(), $request->user()->id);

        return redirect()->route('shipments.show', $shipment)->with('success', 'Tracking event added.');
    }

    public function storeException(StoreExceptionRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('manageExceptions', $shipment);

        $this->exceptionService->report($shipment, $request->validated(), $request->user()->id);

        return redirect()->route('shipments.show', $shipment)->with('success', 'Exception reported.');
    }

    public function updateException(UpdateExceptionRequest $request, ShipmentException $exception): RedirectResponse
    {
        $this->authorize('update', $exception);

        $this->exceptionService->updateStatus($exception, $request->validated(), $request->user()->id);

        return redirect()->route('shipments.show', $exception->shipment_id)->with('success', 'Exception updated.');
    }
}
