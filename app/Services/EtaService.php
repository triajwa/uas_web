<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\SystemSetting;
use Carbon\CarbonInterface;

class EtaService
{
    public function getDelayThresholdHours(): float
    {
        $configured = SystemSetting::getValue('delay_threshold_hours');

        if ($configured !== null && is_numeric($configured)) {
            return (float) $configured;
        }

        return (float) config('cargotrace.delay_threshold_hours', 12);
    }

    /**
     * Evaluate ETA against expected arrival deterministically.
     *
     * @return array{
     *     is_delayed: bool,
     *     delay_hours: float,
     *     threshold_hours: float,
     *     delay_severity: string|null,
     *     delay_reason: string
     * }
     */
    public function evaluate(
        CarbonInterface $expectedArrival,
        ?CarbonInterface $estimatedArrival,
        ?CarbonInterface $actualDelivery = null,
    ): array {
        $thresholdHours = $this->getDelayThresholdHours();
        $referenceArrival = $actualDelivery ?? $estimatedArrival;

        if (! $referenceArrival) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0.0,
                'threshold_hours' => $thresholdHours,
                'delay_severity' => null,
                'delay_reason' => 'No estimated or actual arrival timestamp set yet.',
            ];
        }

        $diffMinutes = $expectedArrival->diffInMinutes($referenceArrival, false);

        if ($diffMinutes <= 0) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0.0,
                'threshold_hours' => $thresholdHours,
                'delay_severity' => null,
                'delay_reason' => sprintf(
                    'On schedule: arrival (%s) is within expected arrival (%s).',
                    $referenceArrival->format('Y-m-d H:i'),
                    $expectedArrival->format('Y-m-d H:i'),
                ),
            ];
        }

        $delayHours = round($diffMinutes / 60, 2);
        $severity = $this->determineSeverity($delayHours);
        $isDelayed = $delayHours >= $thresholdHours;

        $reason = $isDelayed
            ? sprintf(
                'Delayed by %.2f hours (exceeds %.0fh threshold). Expected: %s, Reference ETA: %s.',
                $delayHours,
                $thresholdHours,
                $expectedArrival->format('Y-m-d H:i'),
                $referenceArrival->format('Y-m-d H:i'),
            )
            : sprintf(
                'Minor variance of %.2f hours (within %.0fh tolerance threshold). Expected: %s, Reference ETA: %s.',
                $delayHours,
                $thresholdHours,
                $expectedArrival->format('Y-m-d H:i'),
                $referenceArrival->format('Y-m-d H:i'),
            );

        return [
            'is_delayed' => $isDelayed,
            'delay_hours' => $delayHours,
            'threshold_hours' => $thresholdHours,
            'delay_severity' => $severity,
            'delay_reason' => $reason,
        ];
    }

    public function determineSeverity(float $delayHours): ?string
    {
        if ($delayHours <= 0) {
            return null;
        }

        $lowMax = (float) config('cargotrace.severity_thresholds.low_max_hours', 6);
        $mediumMax = (float) config('cargotrace.severity_thresholds.medium_max_hours', 24);

        if ($delayHours <= $lowMax) {
            return 'LOW';
        }

        if ($delayHours <= $mediumMax) {
            return 'MEDIUM';
        }

        return 'HIGH';
    }

    public function syncShipmentDelay(Shipment $shipment): Shipment
    {
        $evaluation = $this->evaluate(
            $shipment->expected_arrival_at,
            $shipment->estimated_arrival_at,
            $shipment->actual_delivery_at,
        );

        $shipment->is_delayed = $evaluation['is_delayed'];
        $shipment->delay_hours = $evaluation['delay_hours'];
        $shipment->delay_severity = $evaluation['delay_severity'];
        $shipment->delay_reason = $evaluation['delay_reason'];
        $shipment->save();

        return $shipment;
    }
}
