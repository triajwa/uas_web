<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShipmentService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {}

    public function canTransition(string $fromStatus, string $toStatus): bool
    {
        if ($fromStatus === $toStatus) {
            return true;
        }

        $transitions = config('cargotrace.status_transitions', []);
        $allowed = $transitions[$fromStatus] ?? [];

        return in_array($toStatus, $allowed, true);
    }

    public function assertValidTransition(string $fromStatus, string $toStatus): void
    {
        if (in_array($fromStatus, config('cargotrace.terminal_statuses', []), true) && $fromStatus !== $toStatus) {
            throw new BusinessRuleException(
                "Shipment is in terminal status '{$fromStatus}' and cannot transition to '{$toStatus}'."
            );
        }

        if (! $this->canTransition($fromStatus, $toStatus)) {
            throw new BusinessRuleException(
                "Invalid shipment status transition from '{$fromStatus}' to '{$toStatus}'."
            );
        }
    }

    public function create(array $data, int $actorId): Shipment
    {
        return DB::transaction(function () use ($data, $actorId): Shipment {
            $shipmentNumber = $data['shipment_number'] ?? $this->generateShipmentNumber();
            $initialStatus = $data['current_status'] ?? 'CREATED';

            $shipment = Shipment::create([
                'shipment_number' => $shipmentNumber,
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_location_id' => $data['origin_location_id'],
                'destination_location_id' => $data['destination_location_id'],
                'cargo_type' => $data['cargo_type'],
                'weight_kg' => $data['weight_kg'],
                'volume_cbm' => $data['volume_cbm'] ?? null,
                'expected_departure_at' => $data['expected_departure_at'],
                'expected_arrival_at' => $data['expected_arrival_at'],
                'estimated_arrival_at' => $data['estimated_arrival_at'] ?? $data['expected_arrival_at'],
                'current_status' => $initialStatus,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actorId,
            ]);

            if (! empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    $shipment->items()->create([
                        'description' => $item['description'],
                        'sku' => $item['sku'] ?? null,
                        'quantity' => $item['quantity'] ?? 1,
                        'weight_kg' => $item['weight_kg'],
                        'declared_value_usd' => $item['declared_value_usd'] ?? null,
                    ]);
                }
            }

            $origin = Location::find($shipment->origin_location_id);

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => 'STATUS_UPDATE',
                'status' => $initialStatus,
                'location_name' => $origin ? "{$origin->name} ({$origin->city})" : 'Origin Facility',
                'location_id' => $origin?->id,
                'latitude' => $origin?->latitude,
                'longitude' => $origin?->longitude,
                'description' => "Shipment {$shipment->shipment_number} created with status {$initialStatus}.",
                'occurred_at' => now(),
                'created_by' => $actorId,
            ]);

            $this->etaService->syncShipmentDelay($shipment);

            $this->notificationService->notifyShipmentCustomer(
                $shipment,
                "New Shipment {$shipment->shipment_number}",
                "Your shipment {$shipment->shipment_number} has been registered with status {$initialStatus}.",
                'INFO'
            );

            $this->auditService->log(
                action: 'SHIPMENT_CREATED',
                entityType: 'Shipment',
                entityId: $shipment->id,
                newValues: $shipment->only(['shipment_number', 'current_status', 'carrier_id', 'expected_arrival_at']),
                userId: $actorId,
            );

            return $shipment->fresh(['customer', 'carrier', 'originLocation', 'destinationLocation', 'items']);
        });
    }

    public function update(Shipment $shipment, array $data, int $actorId): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actorId): Shipment {
            $oldValues = $shipment->only([
                'current_status',
                'carrier_id',
                'expected_arrival_at',
                'estimated_arrival_at',
                'is_delayed',
            ]);

            if (isset($data['current_status']) && $data['current_status'] !== $shipment->current_status) {
                $this->assertValidTransition($shipment->current_status, $data['current_status']);
                if ($data['current_status'] === 'DELIVERED' && empty($data['actual_delivery_at'])) {
                    $data['actual_delivery_at'] = now();
                }
            }

            $shipment->fill($data);
            $shipment->save();

            $wasDelayed = (bool) $oldValues['is_delayed'];
            $this->etaService->syncShipmentDelay($shipment);

            if (! $wasDelayed && $shipment->is_delayed) {
                $this->notificationService->notifyShipmentCustomer(
                    $shipment,
                    "Delay Alert: {$shipment->shipment_number}",
                    "Shipment {$shipment->shipment_number} is delayed by {$shipment->delay_hours} hours ({$shipment->delay_severity}).",
                    'DELAY_ALERT'
                );
            }

            $this->auditService->log(
                action: 'SHIPMENT_UPDATED',
                entityType: 'Shipment',
                entityId: $shipment->id,
                oldValues: $oldValues,
                newValues: $shipment->only(['current_status', 'carrier_id', 'expected_arrival_at', 'estimated_arrival_at', 'is_delayed']),
                userId: $actorId,
            );

            return $shipment->fresh(['customer', 'carrier', 'originLocation', 'destinationLocation', 'items']);
        });
    }

    public function delete(Shipment $shipment, int $actorId): void
    {
        $oldValues = $shipment->only(['id', 'shipment_number', 'current_status']);
        $shipmentId = $shipment->id;
        $shipment->delete();

        $this->auditService->log(
            action: 'SHIPMENT_DELETED',
            entityType: 'Shipment',
            entityId: $shipmentId,
            oldValues: $oldValues,
            userId: $actorId,
        );
    }

    public function generateShipmentNumber(): string
    {
        do {
            $number = 'CT-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
        } while (Shipment::where('shipment_number', $number)->exists());

        return $number;
    }
}
