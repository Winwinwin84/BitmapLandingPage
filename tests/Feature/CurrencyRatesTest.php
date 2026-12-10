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

    public function test_hlb_rates_are_parsed_from_the_rates_page(): void
    {
        $html = <<<'HTML'
        <html><body><table>
          <tr><td>RINGGIT TO 1 UNIT OF FOREIGN CURRENCY</td><td>US DOLLAR (USD)</td><td>Selling (TT/OD/TC) 4.2000</td><td>Buying (TT) 4.1000</td></tr>
          <tr><td>AUSTRALIAN DOLLAR (AUD)</td><td>Selling (TT/OD/TC) 2.6000</td><td>Buying (TT) 2.5000</td></tr>
          <tr><td>RINGGIT TO 100 UNITS OF FOREIGN CURRENCY</td><td>SINGAPORE DOLLAR (SGD)</td><td>Selling (TT/OD/TC) 325.7000</td><td>Buying (TT) 310.8000</td></tr>
          <tr><td>NEW TAIWAN DOLLAR (TWD)</td><td>Selling (TT/OD/TC) 13.7100</td><td>Buying (TT) --</td><td>Buying (OD/TC) 12.0000</td></tr>
        </table></body></html>
        HTML;

        Http::fake(['hlb.com.my/*' => Http::response($html)]);

        $response = $this->getJson('/currency/rates?source=hlb');

        $response->assertOk()
            ->assertJsonPath('source', 'hlb')
            ->assertJsonPath('base', 'MYR');

        $rates = $response->json('rates');
        // Mid of buy/sell: USD 4.15 MYR, AUD 2.55 MYR, SGD quoted per 100 units.
        $this->assertEqualsWithDelta(1.0, $rates['USD'], 0.0001);
        $this->assertEqualsWithDelta(4.15, $rates['MYR'], 0.0001);
        $this->assertEqualsWithDelta(4.15 / 2.55, $rates['AUD'], 0.0001);
        $this->assertEqualsWithDelta(4.15 / 3.1825, $rates['SGD'], 0.0001);
        // TWD has no Buying (TT) rate and must be skipped, not read from the next column.
        $this->assertArrayNotHasKey('TWD', $rates);
    }

    public function test_ocbc_rates_are_normalised_to_units_per_usd(): void
    {
        Http::fake([
            'ocbc.com/*' => Http::response([
                'lastUpdated' => '10 Dec 2026 10:00',
                'fxRatesSgd' => [
                    ['baseCurrencyCode' => 'USD', 'middleExchangeRate' => 1.30, 'unitForSGDExchange' => 1],
                    ['baseCurrencyCode' => 'JPY', 'middleExchangeRate' => 0.85, 'unitForSGDExchange' => 100],
                    ['baseCurrencyCode' => 'EUR', 'middleExchangeRate' => 1.40, 'unitForSGDExchange' => 1],
                ],
            ]),
        ]);

        $response = $this->getJson('/currency/rates?source=ocbc');

        $response->assertOk()
            ->assertJsonPath('source', 'ocbc')
            ->assertJsonPath('base', 'SGD');

        $rates = $response->json('rates');
        $this->assertEqualsWithDelta(1.0, $rates['USD'], 0.0001);
        $this->assertEqualsWithDelta(1.3, $rates['SGD'], 0.0001);
        $this->assertEqualsWithDelta(1.3 / 0.0085, $rates['JPY'], 0.01);
    }

    public function test_mas_falls_back_to_ecb_rates_when_the_datastore_is_down(): void
    {
        // MAS maintenance windows answer HTTP 200 with an HTML page.
        Http::fake([
            'eservices.mas.gov.sg/*' => Http::response('<!DOCTYPE html><html><head><title>MAS</title></head><body>maintenance</body></html>', 200),
            'api.frankfurter.dev/*' => Http::response([
                'date' => '2026-12-09',
                'base' => 'SGD',
                'rates' => ['USD' => 1 / 1.3, 'EUR' => 1 / 1.4, 'JPY' => 90.0],
            ]),
        ]);

        $response = $this->getJson('/currency/rates?source=mas');

        $response->assertOk()
            ->assertJsonPath('source', 'mas')
            ->assertJsonPath('base', 'SGD')
            ->assertJsonPath('date', '2026-12-09');
        $this->assertStringContainsString('ECB', $response->json('label'));

        $rates = $response->json('rates');
        $this->assertEqualsWithDelta(1.0, $rates['USD'], 0.0001);
        $this->assertEqualsWithDelta(1.3, $rates['SGD'], 0.0001);
        $this->assertEqualsWithDelta(1.3 / 1.4, $rates['EUR'], 0.0001);
        $this->assertEqualsWithDelta(1.3 * 90.0, $rates['JPY'], 0.01);
    }

    public function test_unparsable_feed_returns_service_unavailable(): void
    {
        // MAS maintenance page and the ECB fallback both failing => 503.
        Http::fake([
            'eservices.mas.gov.sg/*' => Http::response('<!DOCTYPE html><html><head><title>MAS</title></head><body>maintenance</body></html>', 200),
            'api.frankfurter.dev/*' => Http::response('gateway error', 502),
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
