<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TrackingService
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly EtaService $etaService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {}

    public function addEvent(Shipment $shipment, array $data, int $actorId): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actorId): TrackingEvent {
            $newStatus = $data['status'];
            $occurredAt = Carbon::parse($data['occurred_at']);

            // Validate status transition against business rules
            $this->shipmentService->assertValidTransition($shipment->current_status, $newStatus);

            // Validate chronological order against the latest existing tracking event
            $latestEvent = $shipment->trackingEvents()->latest('occurred_at')->latest('id')->first();
            if ($latestEvent && $occurredAt->lt($latestEvent->occurred_at)) {
                throw new BusinessRuleException(
                    sprintf(
                        'Tracking event timestamp (%s) cannot be earlier than the latest recorded event (%s).',
                        $occurredAt->format('Y-m-d H:i'),
                        $latestEvent->occurred_at->format('Y-m-d H:i')
                    )
                );
            }

            $location = ! empty($data['location_id']) ? Location::find($data['location_id']) : null;
            $latitude = $data['latitude'] ?? $location?->latitude;
            $longitude = $data['longitude'] ?? $location?->longitude;
            $locationName = $data['location_name'] ?? ($location ? "{$location->name} ({$location->city})" : 'In Transit');

            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => $data['event_type'] ?? 'STATUS_UPDATE',
                'status' => $newStatus,
                'location_name' => $locationName,
                'location_id' => $location?->id,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'description' => $data['description'],
                'occurred_at' => $occurredAt,
                'created_by' => $actorId,
            ]);

            $oldStatus = $shipment->current_status;
            $shipment->current_status = $newStatus;

            if (! empty($data['estimated_arrival_at'])) {
                $shipment->estimated_arrival_at = Carbon::parse($data['estimated_arrival_at']);
            }

            if ($newStatus === 'DELIVERED') {
                $shipment->actual_delivery_at = $occurredAt;
            }

            $shipment->save();
            $this->etaService->syncShipmentDelay($shipment);

            $this->notificationService->notifyShipmentCustomer(
                $shipment,
                "Tracking Update: {$shipment->shipment_number}",
                "Status updated to {$newStatus} at {$locationName}. {$data['description']}",
                'STATUS_UPDATE'
            );

            $this->auditService->log(
                action: 'TRACKING_EVENT_ADDED',
                entityType: 'TrackingEvent',
                entityId: $event->id,
                oldValues: ['shipment_status' => $oldStatus],
                newValues: ['shipment_status' => $newStatus, 'location_name' => $locationName, 'occurred_at' => $occurredAt->toIso8601String()],
                userId: $actorId,
            );

            return $event->fresh(['location', 'creator']);
        });
    }
}
