<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentAuthorizationAndCrudTest extends TestCase
{
    use RefreshDatabase;

    private function seedMasterData(): array
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customerA = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $customerB = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $carrier = Carrier::create(['name' => 'Maersk', 'code' => 'MAEU', 'mode' => 'SEA']);
        $origin = Location::create(['name' => 'Jakarta Port', 'code' => 'IDJKT', 'city' => 'Jakarta', 'country' => 'Indonesia', 'type' => 'PORT', 'latitude' => -6.1, 'longitude' => 106.88]);
        $dest = Location::create(['name' => 'Rotterdam Port', 'code' => 'NLRTM', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'type' => 'PORT', 'latitude' => 51.92, 'longitude' => 4.47]);

        return compact('admin', 'operator', 'customerA', 'customerB', 'carrier', 'origin', 'dest');
    }

    public function test_operator_can_create_shipment_and_customer_cannot(): void
    {
        $data = $this->seedMasterData();

        $payload = [
            'customer_id' => $data['customerA']->id,
            'carrier_id' => $data['carrier']->id,
            'origin_location_id' => $data['origin']->id,
            'destination_location_id' => $data['dest']->id,
            'cargo_type' => 'Electronics',
            'weight_kg' => 1200,
            'expected_departure_at' => '2026-11-15 08:00:00',
            'expected_arrival_at' => '2026-11-25 08:00:00',
        ];

        // Customer is forbidden from creating shipments
        Sanctum::actingAs($data['customerA']);
        $this->postJson('/api/shipments', $payload)->assertStatus(403);

        // Operator can create
        Sanctum::actingAs($data['operator']);
        $res = $this->postJson('/api/shipments', $payload);
        $res->assertStatus(201)->assertJsonPath('data.current_status', 'CREATED');
    }

    public function test_customer_can_only_view_own_shipments(): void
    {
        $data = $this->seedMasterData();

        $shipmentA = Shipment::create([
            'shipment_number' => 'CT-TEST-001',
            'customer_id' => $data['customerA']->id,
            'carrier_id' => $data['carrier']->id,
            'origin_location_id' => $data['origin']->id,
            'destination_location_id' => $data['dest']->id,
            'cargo_type' => 'Textiles',
            'weight_kg' => 500,
            'expected_departure_at' => now(),
            'expected_arrival_at' => now()->addDays(5),
            'current_status' => 'CREATED',
            'created_by' => $data['operator']->id,
        ]);

        Sanctum::actingAs($data['customerB']);
        $this->getJson("/api/shipments/{$shipmentA->id}")->assertStatus(403);

        Sanctum::actingAs($data['customerA']);
        $this->getJson("/api/shipments/{$shipmentA->id}")->assertStatus(200);
    }

    public function test_validation_rejects_same_origin_and_destination(): void
    {
        $data = $this->seedMasterData();
        Sanctum::actingAs($data['operator']);

        $this->postJson('/api/shipments', [
            'customer_id' => $data['customerA']->id,
            'carrier_id' => $data['carrier']->id,
            'origin_location_id' => $data['origin']->id,
            'destination_location_id' => $data['origin']->id,
            'cargo_type' => 'Electronics',
            'weight_kg' => 100,
            'expected_departure_at' => '2026-11-15 08:00:00',
            'expected_arrival_at' => '2026-11-20 08:00:00',
        ])->assertStatus(422);
    }
}
