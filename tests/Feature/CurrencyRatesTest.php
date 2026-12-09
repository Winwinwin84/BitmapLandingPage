<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CurrencyRatesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_bnm_rates_are_normalised_to_units_per_usd(): void
    {
        Http::fake([
            'api.bnm.gov.my/*' => Http::response([
                'data' => [
                    ['currency_code' => 'USD', 'unit' => 1, 'rate' => ['date' => '2026-12-09', 'middle_rate' => 4.0]],
                    ['currency_code' => 'SGD', 'unit' => 1, 'rate' => ['date' => '2026-12-09', 'middle_rate' => 3.0]],
                    ['currency_code' => 'JPY', 'unit' => 100, 'rate' => ['date' => '2026-12-09', 'middle_rate' => 2.6]],
                ],
            ]),
        ]);

        $response = $this->getJson('/currency/rates?source=bnm');

        $response->assertOk()
            ->assertJsonPath('source', 'bnm')
            ->assertJsonPath('base', 'MYR')
            ->assertJsonPath('date', '2026-12-09');

        $rates = $response->json('rates');
        $this->assertEqualsWithDelta(1.0, $rates['USD'], 0.0001);
        $this->assertEqualsWithDelta(4.0, $rates['MYR'], 0.0001);
        $this->assertEqualsWithDelta(4 / 3, $rates['SGD'], 0.0001);
        // JPY is quoted per 100 units: MYR per JPY = 0.026, so 4.0 / 0.026 per USD.
        $this->assertEqualsWithDelta(4.0 / 0.026, $rates['JPY'], 0.01);

        Http::assertSent(fn ($request) => $request->hasHeader('Accept', 'application/vnd.BNM.API.v1+json'));
    }

    public function test_mas_rates_are_normalised_to_units_per_usd(): void
    {
        Http::fake([
            'eservices.mas.gov.sg/*' => Http::response([
                'success' => true,
                'result' => [
                    'records' => [
                        ['end_of_day' => '2026-12-08', 'usd_sgd' => '1.30', 'eur_sgd' => '1.40', 'jpy_sgd_100' => '0.85', 'blank_sgd' => null],
                    ],
                ],
            ]),
        ]);

        $response = $this->getJson('/currency/rates?source=mas');

        $response->assertOk()
            ->assertJsonPath('source', 'mas')
            ->assertJsonPath('base', 'SGD')
            ->assertJsonPath('date', '2026-12-08');

        $rates = $response->json('rates');
        $this->assertEqualsWithDelta(1.0, $rates['USD'], 0.0001);
        $this->assertEqualsWithDelta(1.3, $rates['SGD'], 0.0001);
        $this->assertEqualsWithDelta(1.3 / 1.4, $rates['EUR'], 0.0001);
        $this->assertEqualsWithDelta(1.3 / 0.0085, $rates['JPY'], 0.01);
        $this->assertArrayNotHasKey('BLANK', $rates);
    }

    public function test_unparsable_feed_returns_service_unavailable(): void
    {
        // MAS maintenance windows answer HTTP 200 with an HTML page.
        Http::fake([
            'eservices.mas.gov.sg/*' => Http::response('<!DOCTYPE html><html><head><title>MAS</title></head><body>maintenance</body></html>', 200),
        ]);

        $this->getJson('/currency/rates?source=mas')->assertStatus(503);
    }

    public function test_stale_cache_is_served_when_the_feed_goes_down(): void
    {
        Http::fake([
            'api.bnm.gov.my/*' => Http::sequence()
                ->push([
                    'data' => [
                        ['currency_code' => 'USD', 'unit' => 1, 'rate' => ['date' => '2026-12-09', 'middle_rate' => 4.0]],
                        ['currency_code' => 'SGD', 'unit' => 1, 'rate' => ['date' => '2026-12-09', 'middle_rate' => 3.0]],
                    ],
                ])
                ->push('server error', 500),
        ]);

        $this->getJson('/currency/rates?source=bnm')->assertOk();

        $this->getJson('/currency/rates?source=bnm')
            ->assertOk()
            ->assertJsonPath('stale', true);
    }

    public function test_unknown_source_is_rejected(): void
    {
        $this->getJson('/currency/rates?source=xe')->assertStatus(422);
    }
}
