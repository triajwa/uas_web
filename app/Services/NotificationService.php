<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentNotification;

class NotificationService
{
    public function notifyUser(
        int $userId,
        string $title,
        string $message,
        string $type = 'INFO',
        ?int $shipmentId = null,
    ): ShipmentNotification {
        return ShipmentNotification::create([
            'user_id' => $userId,
            'shipment_id' => $shipmentId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
        ]);
    }

    public function notifyShipmentCustomer(
        Shipment $shipment,
        string $title,
        string $message,
        string $type = 'INFO',
    ): ShipmentNotification {
        return $this->notifyUser(
            userId: $shipment->customer_id,
            title: $title,
            message: $message,
            type: $type,
            shipmentId: $shipment->id,
        );
    }
}
