<?php

namespace App\Services;

use Carbon\Carbon;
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

    /**
     * Fetch exchange rates and optional currency conversion using Frankfurter API.
     *
     * @param  array<int, string>  $symbols
     * @return array{ok: bool, data?: array<string, mixed>, error?: string}
     */
    public function getCurrencyRates(
        string $base = 'USD',
        array $symbols = ['IDR', 'EUR', 'SGD', 'GBP', 'JPY', 'CNY', 'MYR'],
        float $amount = 1.0,
    ): array {
        $baseUrl = rtrim((string) config('services.frankfurter.base_url'), '/');
        $timeout = (int) config('services.frankfurter.timeout', 5);
        $baseCurrency = strtoupper(trim($base)) ?: 'USD';
        $normalizedAmount = $amount > 0 ? $amount : 1.0;

        $targetSymbols = array_values(array_unique(array_filter(
            array_map(static fn (string $code): string => strtoupper(trim($code)), $symbols),
            static fn (string $code): bool => $code !== '' && $code !== $baseCurrency,
        )));

        if ($targetSymbols === []) {
            return [
                'ok' => true,
                'data' => [
                    'base' => $baseCurrency,
                    'amount' => $normalizedAmount,
                    'date' => now()->toDateString(),
                    'rates' => [$baseCurrency => round($normalizedAmount, 4)],
                    'unit_rates' => [$baseCurrency => 1.0],
                    'provider' => 'Frankfurter (ECB)',
                ],
            ];
        }

        try {
            $response = Http::timeout($timeout)
                ->retry(1, 200)
                ->acceptJson()
                ->get("{$baseUrl}/latest", [
                    'base' => $baseCurrency,
                    'symbols' => implode(',', $targetSymbols),
                    'amount' => $normalizedAmount,
                ]);

            if (! $response->successful()) {
                return [
                    'ok' => false,
                    'error' => "Currency service returned HTTP {$response->status()}.",
                ];
            }

            $json = $response->json();
            $rawRates = $json['rates'] ?? null;

            if (! is_array($rawRates) || $rawRates === []) {
                return [
                    'ok' => false,
                    'error' => 'Currency service returned empty exchange rates.',
                ];
            }

            $rates = [];
            $unitRates = [];

            foreach ($rawRates as $code => $value) {
                $numericValue = (float) $value;
                $rates[(string) $code] = round($numericValue, 4);
                $unitRates[(string) $code] = round($numericValue / $normalizedAmount, 6);
            }

            return [
                'ok' => true,
                'data' => [
                    'base' => $json['base'] ?? $baseCurrency,
                    'amount' => (float) ($json['amount'] ?? $normalizedAmount),
                    'date' => $json['date'] ?? now()->toDateString(),
                    'rates' => $rates,
                    'unit_rates' => $unitRates,
                    'provider' => 'Frankfurter (ECB)',
                ],
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'error' => 'Currency service is currently unreachable or timed out.',
            ];
        }
    }

    /**
     * Fetch logistics, port, or trade news headlines from Google News RSS.
     *
     * @return array{ok: bool, data?: array<string, mixed>, error?: string}
     */
    public function getNews(string $query = '', int $limit = 6): array
    {
        $baseUrl = rtrim((string) config('services.news.base_url'), '/');
        $timeout = (int) config('services.news.timeout', 5);
        $language = (string) config('services.news.language', 'id');
        $country = (string) config('services.news.country', 'ID');
        $searchQuery = trim($query) !== ''
            ? trim($query)
            : (string) config('services.news.default_query', 'logistik pelabuhan pengiriman kargo');
        $maxItems = max(1, min($limit, 20));

        try {
            $response = Http::timeout($timeout)
                ->retry(1, 200)
                ->withHeaders([
                    'User-Agent' => (string) config('services.nominatim.user_agent', 'CargoTrace-UAS-Project/1.0'),
                    'Accept' => 'application/rss+xml, application/xml, text/xml',
                ])
                ->get("{$baseUrl}/search", [
                    'q' => $searchQuery,
                    'hl' => $language,
                    'gl' => $country,
                    'ceid' => "{$country}:{$language}",
                ]);

            if (! $response->successful()) {
                return [
                    'ok' => false,
                    'error' => "News service returned HTTP {$response->status()}.",
                ];
            }

            $body = trim($response->body());
            if ($body === '') {
                return [
                    'ok' => false,
                    'error' => 'News service returned an empty feed.',
                ];
            }

            $previousLibxmlState = libxml_use_internal_errors(true);
            $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NOCDATA);
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlState);

            if ($xml === false || ! isset($xml->channel->item)) {
                return [
                    'ok' => false,
                    'error' => 'News service returned an invalid RSS response.',
                ];
            }

            $articles = [];
            foreach ($xml->channel->item as $item) {
                if (count($articles) >= $maxItems) {
                    break;
                }

                $rawTitle = trim((string) $item->title);
                $link = trim((string) $item->link);
                $source = trim((string) $item->source);
                $pubDateRaw = trim((string) $item->pubDate);

                if ($rawTitle === '' || $link === '') {
                    continue;
                }

                if ($source !== '' && str_ends_with($rawTitle, " - {$source}")) {
                    $title = trim(substr($rawTitle, 0, -strlen(" - {$source}")));
                } else {
                    $title = $rawTitle;
                }

                $publishedAt = null;
                $publishedHuman = $pubDateRaw !== '' ? $pubDateRaw : null;

                if ($pubDateRaw !== '') {
                    try {
                        $parsed = Carbon::parse($pubDateRaw)->setTimezone(config('app.timezone', 'UTC'));
                        $publishedAt = $parsed->toIso8601String();
                        $publishedHuman = $parsed->format('d M Y H:i');
                    } catch (Throwable) {
                        // Keep raw timestamp string when upstream pubDate cannot be parsed.
                    }
                }

                $articles[] = [
                    'title' => $title,
                    'url' => $link,
                    'source' => $source !== '' ? $source : (parse_url($link, PHP_URL_HOST) ?: 'News'),
                    'published_at' => $publishedAt,
                    'published_human' => $publishedHuman,
                ];
            }

            if ($articles === []) {
                return [
                    'ok' => false,
                    'error' => "No news articles found for '{$searchQuery}'.",
                ];
            }

            return [
                'ok' => true,
                'data' => [
                    'query' => $searchQuery,
                    'count' => count($articles),
                    'articles' => $articles,
                    'provider' => 'Google News RSS',
                ],
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'error' => 'News service is currently unreachable or timed out.',
            ];
        }
    }
}
