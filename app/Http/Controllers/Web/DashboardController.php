<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\DashboardService;
use App\Services\EtaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly EtaService $etaService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $stats = $this->dashboardService->getStatsForUser($user);
        $thresholdHours = $this->etaService->getDelayThresholdHours();

        $recentShipments = $this->dashboardService
            ->filteredShipmentsQuery($user, [])
            ->limit(6)
            ->get();

        $openExceptions = ShipmentException::query()
            ->with(['shipment:id,shipment_number,customer_id'])
            ->whereIn('status', ['OPEN', 'INVESTIGATING'])
            ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($s) => $s->where('customer_id', $user->id)))
            ->latest('detected_at')
            ->limit(5)
            ->get();

        $mapShipments = collect();
        if ($user->hasRole('admin', 'operator')) {
            $mapShipments = Shipment::query()
                ->with(['carrier:id,name', 'originLocation:id,name,city,latitude,longitude', 'trackingEvents'])
                ->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])
                ->get()
                ->map(function (Shipment $s) {
                    $latestWithCoords = $s->trackingEvents->reverse()->first(fn ($e) => $e->latitude && $e->longitude);
                    $lat = $latestWithCoords?->latitude ?? $s->originLocation?->latitude;
                    $lng = $latestWithCoords?->longitude ?? $s->originLocation?->longitude;
                    $locName = $latestWithCoords?->location_name ?? ($s->originLocation ? "{$s->originLocation->name} ({$s->originLocation->city})" : 'Origin');

                    if ($lat === null || $lng === null) {
                        return null;
                    }

                    return [
                        'id' => $s->id,
                        'shipment_number' => $s->shipment_number,
                        'status' => $s->current_status,
                        'cargo_type' => $s->cargo_type,
                        'carrier' => $s->carrier?->name ?? '—',
                        'is_delayed' => (bool) $s->is_delayed,
                        'delay_hours' => $s->delay_hours,
                        'location_name' => $locName,
                        'lat' => (float) $lat,
                        'lng' => (float) $lng,
                        'url' => route('shipments.show', $s),
                    ];
                })
                ->filter()
                ->values();
        }

        return view('dashboard', compact('stats', 'thresholdHours', 'recentShipments', 'openExceptions', 'mapShipments'));
    }
}
