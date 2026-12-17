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

    public function test_currency_api_returns_rates_and_conversion_on_success(): void
    {
        $user = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        Sanctum::actingAs($user);

        Http::fake([
            'api.frankfurter.dev/*' => Http::response([
                'amount' => 100.0,
                'base' => 'USD',
                'date' => '2026-12-17',
                'rates' => [
                    'IDR' => 1625000.0,
                    'EUR' => 92.5,
                ],
            ], 200),
        ]);

        $this->getJson('/api/external/currency?base=USD&symbols=IDR,EUR&amount=100')
            ->assertStatus(200)
            ->assertJsonPath('data.base', 'USD')
            ->assertJsonPath('data.amount', 100)
            ->assertJsonPath('data.rates.IDR', 1625000)
            ->assertJsonPath('data.unit_rates.IDR', 16250)
            ->assertJsonPath('data.rates.EUR', 92.5)
            ->assertJsonPath('data.provider', 'Frankfurter (ECB)');
    }

    public function test_currency_api_validates_query_parameters_and_handles_upstream_error(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        Sanctum::actingAs($user);

        $this->getJson('/api/external/currency?base=INVALID&amount=-5')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['base', 'amount']);

        Http::fake([
            'api.frankfurter.dev/*' => Http::response([], 503),
        ]);

        $this->getJson('/api/external/currency?base=USD&symbols=IDR&amount=10')
            ->assertStatus(502);
    }

    public function test_news_api_parses_rss_feed_on_success(): void
    {
        $user = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        Sanctum::actingAs($user);

        $rss = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Google News</title>
    <item>
      <title>Arus Kontainer Pelabuhan Tanjung Priok Meningkat - Kompas</title>
      <link>https://example.com/berita-1</link>
      <pubDate>Thu, 17 Dec 2026 08:00:00 GMT</pubDate>
      <source url="https://kompas.com">Kompas</source>
    </item>
    <item>
      <title>Ekspor Maritim Asia Tenggara Tumbuh Positif - Bisnis</title>
      <link>https://example.com/berita-2</link>
      <pubDate>Thu, 17 Dec 2026 06:30:00 GMT</pubDate>
      <source url="https://bisnis.com">Bisnis</source>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'news.google.com/*' => Http::response($rss, 200, ['Content-Type' => 'application/rss+xml']),
        ]);

        $this->getJson('/api/external/news?query=pelabuhan&limit=2')
            ->assertStatus(200)
            ->assertJsonPath('data.query', 'pelabuhan')
            ->assertJsonPath('data.count', 2)
            ->assertJsonPath('data.articles.0.title', 'Arus Kontainer Pelabuhan Tanjung Priok Meningkat')
            ->assertJsonPath('data.articles.0.source', 'Kompas')
            ->assertJsonPath('data.articles.0.url', 'https://example.com/berita-1')
            ->assertJsonPath('data.provider', 'Google News RSS');
    }

    public function test_news_api_validates_limit_and_handles_invalid_rss_or_upstream_error(): void
    {
        $user = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        Sanctum::actingAs($user);

        $this->getJson('/api/external/news?limit=99')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['limit']);

        Http::fake([
            'news.google.com/*' => Http::response('not valid xml', 200),
        ]);

        $this->getJson('/api/external/news?query=logistik')
            ->assertStatus(502);
    }

    public function test_web_external_currency_and_news_endpoints_require_auth_and_return_data(): void
    {
        $this->get('/external/currency')->assertRedirect('/login');
        $this->get('/external/news')->assertRedirect('/login');

        Http::fake([
            'api.frankfurter.dev/*' => Http::response([
                'amount' => 1.0,
                'base' => 'USD',
                'date' => '2026-12-17',
                'rates' => ['IDR' => 16250.0],
            ], 200),
            'news.google.com/*' => Http::response(
                '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><item><title>Info Pelabuhan - Antara</title><link>https://example.com/news</link><pubDate>Thu, 17 Dec 2026 08:00:00 GMT</pubDate><source>Antara</source></item></channel></rss>',
                200
            ),
        ]);

        $user = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $this->actingAs($user)
            ->getJson('/external/currency?base=USD&symbols=IDR&amount=1')
            ->assertStatus(200)
            ->assertJsonPath('data.rates.IDR', 16250);

        $this->actingAs($user)
            ->getJson('/external/news?query=pelabuhan&limit=5')
            ->assertStatus(200)
            ->assertJsonPath('data.articles.0.title', 'Info Pelabuhan');
    }
}
