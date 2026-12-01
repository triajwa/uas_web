<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class ExternalIntegrationService
{
    /**
     * Geocode a place/city/port name using OpenStreetMap Nominatim API.
     * Gracefully handles timeouts, HTTP errors, and empty responses.
     *
     * @return array{ok: bool, data?: array<string, mixed>, error?: string}
     */
    public function geocode(string $query): array
    {
        $baseUrl = rtrim((string) config('services.nominatim.base_url'), '/');
        $timeout = (int) config('services.nominatim.timeout', 5);
        $userAgent = (string) config('services.nominatim.user_agent', 'CargoTrace-UAS-Project/1.0');

        try {
            $response = Http::timeout($timeout)
                ->retry(1, 200)
                ->withHeaders([
                    'User-Agent' => $userAgent,
                    'Accept' => 'application/json',
                ])
                ->get("{$baseUrl}/search", [
                    'q' => $query,
                    'format' => 'json',
                    'limit' => 1,
                ]);

            if (! $response->successful()) {
                return [
                    'ok' => false,
                    'error' => "Geocoding service returned HTTP {$response->status()}.",
                ];
            }

            $results = $response->json();

            if (! is_array($results) || empty($results)) {
                return [
                    'ok' => false,
                    'error' => "No coordinates found for '{$query}'.",
                ];
            }

            $first = $results[0];

            return [
                'ok' => true,
                'data' => [
                    'display_name' => $first['display_name'] ?? $query,
                    'latitude' => (float) ($first['lat'] ?? 0),
                    'longitude' => (float) ($first['lon'] ?? 0),
                    'provider' => 'OpenStreetMap Nominatim',
                ],
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'error' => 'Geocoding service is currently unreachable or timed out.',
            ];
        }
    }

    /**
     * Fetch current weather conditions at coordinates using Open-Meteo API.
     * Informational only — not used as a delay prediction claim.
     *
     * @return array{ok: bool, data?: array<string, mixed>, error?: string}
     */
    public function getWeather(float $latitude, float $longitude): array
    {
        $baseUrl = rtrim((string) config('services.open_meteo.base_url'), '/');
        $timeout = (int) config('services.open_meteo.timeout', 5);

        try {
            $response = Http::timeout($timeout)
                ->retry(1, 200)
                ->get("{$baseUrl}/forecast", [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'temperature_2m,wind_speed_10m,weather_code',
                    'timezone' => 'auto',
                ]);

            if (! $response->successful()) {
                return [
                    'ok' => false,
                    'error' => "Weather service returned HTTP {$response->status()}.",
                ];
            }

            $json = $response->json();
            $current = $json['current'] ?? null;

            if (! is_array($current)) {
                return [
                    'ok' => false,
                    'error' => 'Weather service returned empty current conditions.',
                ];
            }

            return [
                'ok' => true,
                'data' => [
                    'temperature_c' => $current['temperature_2m'] ?? null,
                    'wind_speed_kmh' => $current['wind_speed_10m'] ?? null,
                    'weather_code' => $current['weather_code'] ?? null,
                    'condition' => $this->describeWeatherCode($current['weather_code'] ?? null),
                    'observed_at' => $current['time'] ?? null,
                    'provider' => 'Open-Meteo',
                    'disclaimer' => 'Informational weather telemetry only; not a delay prediction proof.',
                ],
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'error' => 'Weather service is currently unreachable or timed out.',
            ];
        }
    }

    private function describeWeatherCode(mixed $code): string
    {
        return match ((int) $code) {
            0 => 'Clear sky',
            1, 2, 3 => 'Partly cloudy',
            45, 48 => 'Fog',
            51, 53, 55 => 'Drizzle',
            61, 63, 65 => 'Rain',
            71, 73, 75 => 'Snow',
            80, 81, 82 => 'Rain showers',
            95, 96, 99 => 'Thunderstorm',
            default => 'Variable conditions',
        };
    }
}
