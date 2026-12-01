<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use Illuminate\Support\Facades\DB;

class ExceptionService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {}

    public function report(Shipment $shipment, array $data, int $actorId): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actorId): ShipmentException {
            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'exception_type' => $data['exception_type'],
                'severity' => $data['severity'] ?? 'MEDIUM',
                'status' => 'OPEN',
                'title' => $data['title'],
                'description' => $data['description'],
                'detected_at' => $data['detected_at'] ?? now(),
                'reported_by' => $actorId,
            ]);

            $latestEvent = $shipment->trackingEvents()->latest('occurred_at')->latest('id')->first();

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => 'EXCEPTION_LOGGED',
                'status' => $shipment->current_status,
                'location_name' => $latestEvent?->location_name ?? 'Operations Center',
                'location_id' => $latestEvent?->location_id,
                'latitude' => $latestEvent?->latitude,
                'longitude' => $latestEvent?->longitude,
                'description' => "[{$exception->exception_type} | {$exception->severity}] {$exception->title}",
                'occurred_at' => $exception->detected_at,
                'created_by' => $actorId,
            ]);

            $this->notificationService->notifyShipmentCustomer(
                $shipment,
                "Exception Alert: {$shipment->shipment_number}",
                "{$exception->exception_type} ({$exception->severity}): {$exception->title}",
                'EXCEPTION_ALERT'
            );

            $this->auditService->log(
                action: 'EXCEPTION_REPORTED',
                entityType: 'ShipmentException',
                entityId: $exception->id,
                newValues: $exception->only(['shipment_id', 'exception_type', 'severity', 'status', 'title']),
                userId: $actorId,
            );

            return $exception->fresh(['reporter', 'shipment']);
        });
    }

    public function updateStatus(ShipmentException $exception, array $data, int $actorId): ShipmentException
    {
        $newStatus = $data['status'] ?? $exception->status;

        if ($exception->status === 'RESOLVED' && $newStatus !== 'RESOLVED') {
            throw new BusinessRuleException('A resolved exception cannot be reopened directly.');
        }

        $oldValues = $exception->only(['status', 'severity', 'resolution_notes', 'resolved_at']);

        $exception->fill([
            'status' => $newStatus,
            'severity' => $data['severity'] ?? $exception->severity,
            'resolution_notes' => $data['resolution_notes'] ?? $exception->resolution_notes,
        ]);

        if ($newStatus === 'RESOLVED' && ! $exception->resolved_at) {
            $exception->resolved_at = now();
            $exception->resolved_by = $actorId;
        }

        $exception->save();

        if ($newStatus === 'RESOLVED') {
            $this->notificationService->notifyShipmentCustomer(
                $exception->shipment,
                "Exception Resolved: {$exception->shipment->shipment_number}",
                "Exception '{$exception->title}' has been marked as RESOLVED.",
                'INFO'
            );
        }

        $this->auditService->log(
            action: 'EXCEPTION_UPDATED',
            entityType: 'ShipmentException',
            entityId: $exception->id,
            oldValues: $oldValues,
            newValues: $exception->only(['status', 'severity', 'resolution_notes', 'resolved_at']),
            userId: $actorId,
        );

        return $exception->fresh(['reporter', 'resolver', 'shipment']);
    }
}
