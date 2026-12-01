<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_renders_landing_page_and_login_renders(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('CARGOTRACE');
        $this->get('/login')->assertStatus(200);
    }

    public function test_shipment_detail_web_page_renders_with_map_and_tracking(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response(['current' => ['temperature_2m' => 27, 'wind_speed_10m' => 10, 'weather_code' => 1, 'time' => '2026-11-28T12:00']], 200),
        ]);

        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $carrier = Carrier::create(['name' => 'Maersk', 'code' => 'MAEU', 'mode' => 'SEA']);
        $origin = Location::create(['name' => 'Jakarta Port', 'code' => 'IDJKT', 'city' => 'Jakarta', 'country' => 'Indonesia', 'type' => 'PORT', 'latitude' => -6.1025, 'longitude' => 106.8833]);
        $dest = Location::create(['name' => 'Rotterdam Port', 'code' => 'NLRTM', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'type' => 'PORT', 'latitude' => 51.9244, 'longitude' => 4.4777]);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-WEB-001',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Electronics',
            'weight_kg' => 500,
            'expected_departure_at' => now(),
            'expected_arrival_at' => now()->addDays(5),
            'current_status' => 'IN_TRANSIT',
            'created_by' => $operator->id,
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => 'LOCATION_SCAN',
            'status' => 'IN_TRANSIT',
            'location_name' => 'Singapore Hub',
            'latitude' => 1.2644,
            'longitude' => 103.8220,
            'description' => 'Transit checkpoint.',
            'occurred_at' => now(),
            'created_by' => $operator->id,
        ]);

        $this->actingAs($operator)
            ->get("/shipments/{$shipment->id}")
            ->assertStatus(200)
            ->assertSee('CT-WEB-001')
            ->assertSee('shipmentMap')
            ->assertSee('Singapore Hub');
    }
}
