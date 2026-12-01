<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExternalIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_weather_api_returns_formatted_telemetry_on_success(): void
    {
        $user = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        Sanctum::actingAs($user);

        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 28.5,
                    'wind_speed_10m' => 14.2,
                    'weather_code' => 2,
                    'time' => '2026-11-13T12:00',
                ],
            ], 200),
        ]);

        $this->getJson('/api/external/weather?latitude=-6.1&longitude=106.88')
            ->assertStatus(200)
            ->assertJsonPath('data.temperature_c', 28.5);
    }

    public function test_weather_api_handles_upstream_error_gracefully(): void
    {
        $user = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        Sanctum::actingAs($user);

        Http::fake([
            'api.open-meteo.com/*' => Http::response([], 500),
        ]);

        $this->getJson('/api/external/weather?latitude=-6.1&longitude=106.88')
            ->assertStatus(502);
    }
}
