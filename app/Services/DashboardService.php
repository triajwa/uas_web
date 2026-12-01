<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class DashboardService
{
    public function getStatsForUser(User $user): array
    {
        $shipmentQuery = Shipment::query();
        $exceptionQuery = ShipmentException::query();

        if ($user->isCustomer()) {
            $shipmentQuery->where('customer_id', $user->id);
            $exceptionQuery->whereHas('shipment', fn (Builder $q) => $q->where('customer_id', $user->id));
        }

        $total = (clone $shipmentQuery)->count();
        $inTransit = (clone $shipmentQuery)->where('current_status', 'IN_TRANSIT')->count();
        $delivered = (clone $shipmentQuery)->where('current_status', 'DELIVERED')->count();
        $delayed = (clone $shipmentQuery)->where('is_delayed', true)->count();
        $openExceptions = (clone $exceptionQuery)->whereIn('status', ['OPEN', 'INVESTIGATING'])->count();

        $onTimeDelivered = (clone $shipmentQuery)
            ->where('current_status', 'DELIVERED')
            ->where('is_delayed', false)
            ->count();

        $onTimeRate = $delivered > 0 ? round(($onTimeDelivered / $delivered) * 100, 1) : 100.0;
        $delayRate = $total > 0 ? round(($delayed / $total) * 100, 1) : 0.0;

        $byStatus = (clone $shipmentQuery)
            ->selectRaw('current_status, COUNT(*) as total')
            ->groupBy('current_status')
            ->pluck('total', 'current_status')
            ->toArray();

        $byCarrier = (clone $shipmentQuery)
            ->join('carriers', 'shipments.carrier_id', '=', 'carriers.id')
            ->selectRaw('carriers.name as carrier_name, COUNT(shipments.id) as total')
            ->groupBy('carriers.name')
            ->pluck('total', 'carrier_name')
            ->toArray();

        return [
            'total_shipments' => $total,
            'in_transit' => $inTransit,
            'delivered' => $delivered,
            'delayed' => $delayed,
            'open_exceptions' => $openExceptions,
            'on_time_delivery_rate' => $onTimeRate,
            'delay_rate' => $delayRate,
            'by_status' => $byStatus,
            'by_carrier' => $byCarrier,
        ];
    }

    public function filteredShipmentsQuery(User $user, array $filters): Builder
    {
        $query = Shipment::query()
            ->with(['customer', 'carrier', 'originLocation', 'destinationLocation'])
            ->withCount(['exceptions as open_exceptions_count' => fn (Builder $q) => $q->whereIn('status', ['OPEN', 'INVESTIGATING'])]);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                    ->orWhere('cargo_type', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['status'])) {
            $query->where('current_status', $filters['status']);
        }

        if (! empty($filters['carrier_id'])) {
            $query->where('carrier_id', $filters['carrier_id']);
        }

        if (! empty($filters['origin_location_id'])) {
            $query->where('origin_location_id', $filters['origin_location_id']);
        }

        if (! empty($filters['destination_location_id'])) {
            $query->where('destination_location_id', $filters['destination_location_id']);
        }

        if (isset($filters['delayed']) && $filters['delayed'] !== '') {
            $query->where('is_delayed', filter_var($filters['delayed'], FILTER_VALIDATE_BOOLEAN));
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('expected_departure_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('expected_arrival_at', '<=', $filters['date_to']);
        }

        $allowedSorts = ['created_at', 'expected_arrival_at', 'expected_departure_at', 'shipment_number', 'delay_hours'];
        $sortBy = in_array($filters['sort_by'] ?? '', $allowedSorts, true) ? $filters['sort_by'] : 'created_at';
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortBy, $sortDir);
    }
}
