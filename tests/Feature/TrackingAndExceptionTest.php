<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrackingAndExceptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_tracking_lifecycle_and_invalid_transition_rejection(): void
    {
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $carrier = Carrier::create(['name' => 'DHL', 'code' => 'DHLG', 'mode' => 'AIR']);
        $origin = Location::create(['name' => 'CGK', 'code' => 'IDCGK', 'city' => 'Jakarta', 'country' => 'Indonesia', 'type' => 'AIRPORT', 'latitude' => -6.12, 'longitude' => 106.65]);
        $dest = Location::create(['name' => 'FRA', 'code' => 'DEFRA', 'city' => 'Frankfurt', 'country' => 'Germany', 'type' => 'AIRPORT', 'latitude' => 50.03, 'longitude' => 8.56]);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-LIFE-001',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Pharma',
            'weight_kg' => 200,
            'expected_departure_at' => '2026-11-10 08:00:00',
            'expected_arrival_at' => '2026-11-12 08:00:00',
            'current_status' => 'CREATED',
            'created_by' => $operator->id,
        ]);

        Sanctum::actingAs($operator);

        // Invalid jump: CREATED -> DELIVERED should fail with 422
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => 'DELIVERED',
            'location_name' => 'Frankfurt',
            'description' => 'Invalid skip',
            'occurred_at' => '2026-11-10 10:00:00',
        ])->assertStatus(422);

        // Valid progression: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => 'BOOKED',
            'location_name' => 'CGK Cargo',
            'description' => 'Booked',
            'occurred_at' => '2026-11-10 09:00:00',
        ])->assertStatus(201);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => 'PICKED_UP',
            'location_name' => 'CGK Terminal',
            'description' => 'Picked up',
            'occurred_at' => '2026-11-10 12:00:00',
        ])->assertStatus(201);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => 'DELIVERED',
            'location_name' => 'Frankfurt Airport',
            'description' => 'Delivered',
            'occurred_at' => '2026-11-12 07:00:00',
        ])->assertStatus(201);

        // Terminal status DELIVERED cannot transition back to BOOKED
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => 'BOOKED',
            'location_name' => 'Frankfurt Airport',
            'description' => 'Revert attempt',
            'occurred_at' => '2026-11-12 09:00:00',
        ])->assertStatus(422);
    }

    public function test_operator_can_report_and_resolve_exception(): void
    {
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $carrier = Carrier::create(['name' => 'Maersk', 'code' => 'MAEU', 'mode' => 'SEA']);
        $origin = Location::create(['name' => 'JKT', 'code' => 'IDJKT', 'city' => 'Jakarta', 'country' => 'Indonesia', 'type' => 'PORT', 'latitude' => -6.1, 'longitude' => 106.88]);
        $dest = Location::create(['name' => 'RTM', 'code' => 'NLRTM', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'type' => 'PORT', 'latitude' => 51.92, 'longitude' => 4.47]);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-EX-001',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Machinery',
            'weight_kg' => 800,
            'expected_departure_at' => now(),
            'expected_arrival_at' => now()->addDays(10),
            'current_status' => 'IN_TRANSIT',
            'created_by' => $operator->id,
        ]);

        Sanctum::actingAs($operator);

        $createRes = $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'title' => 'Customs Hold',
            'description' => 'Missing certificate of origin.',
        ]);

        $createRes->assertStatus(201);
        $exId = $createRes->json('data.id');

        $this->patchJson("/api/exceptions/{$exId}", [
            'status' => 'RESOLVED',
            'resolution_notes' => 'Certificate uploaded and cleared.',
        ])->assertStatus(200)->assertJsonPath('data.status', 'RESOLVED');
    }
}
