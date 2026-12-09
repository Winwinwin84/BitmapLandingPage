<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Official central-bank exchange-rate feeds for the Currency Converter.
 *
 * Both feeds are proxied server-side: neither sends CORS headers, and the
 * office network blocks several third-party hosts, so a browser-side fetch
 * would fail on exactly the machines that need it most. Responses are cached
 * (bank rates are quoted once per business day) and a stale copy is served
 * when a feed is temporarily down — MAS in particular runs maintenance
 * windows where it answers HTTP 200 with an HTML page instead of JSON.
 */
class CurrencyRateController extends Controller
{
    private const BNM_URL = 'https://api.bnm.gov.my/public/exchange-rate';

    private const BNM_ACCEPT = 'application/vnd.BNM.API.v1+json';

    private const MAS_URL = 'https://eservices.mas.gov.sg/api/action/datastore/search.json';

    private const MAS_RESOURCE_ID = '95932927-c8bc-4e7a-b484-68a66a24edfe';

    private const FRESH_TTL = 21600;

    private const STALE_TTL = 604800;

    public function rates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'source' => ['required', 'string', 'in:bnm,mas'],
        ]);
        $source = $validated['source'];

        try {
            $payload = $source === 'bnm' ? $this->fetchBnm() : $this->fetchMas();

            Cache::put($this->cacheKey($source), $payload, self::FRESH_TTL);
            Cache::put($this->staleKey($source), $payload, self::STALE_TTL);

            return response()->json($payload);
        } catch (Throwable $e) {
            foreach ([$this->cacheKey($source), $this->staleKey($source)] as $key) {
                $cached = Cache::get($key);
                if (is_array($cached)) {
                    return response()->json($cached + ['stale' => true]);
                }
            }

            report($e);

            return response()->json([
                'message' => 'The '.strtoupper($source).' rate feed is unavailable right now. Try again later or pick another source.',
            ], 503);
        }
    }

    /**
     * Bank Negara Malaysia: MYR per unit of foreign currency, quoted at fixed
     * sessions each business day. The `unit` field (100 for JPY and AED) must
     * divide the quote before it can be compared with other currencies.
     *
     * @return array{source: string, base: string, label: string, date: string, rates: array<string, float>}
     *
     * @throws RuntimeException when the payload is missing or malformed
     */
    private function fetchBnm(): array
    {
        $json = Http::withHeaders(['Accept' => self::BNM_ACCEPT])
            ->timeout(15)
            ->get(self::BNM_URL)
            ->throw()
            ->json();

        $perMyr = [];
        $date = '';

        foreach ($json['data'] ?? [] as $entry) {
            $code = strtoupper((string) ($entry['currency_code'] ?? ''));
            $middle = $entry['rate']['middle_rate'] ?? null;
            if ($code === '' || $middle === null) {
                continue;
            }
            $unit = max(1, (int) ($entry['unit'] ?? 1));
            $perMyr[$code] = ((float) $middle) / $unit;
            $date = $date ?: (string) ($entry['rate']['date'] ?? '');
        }

        if (! isset($perMyr['USD']) || count($perMyr) < 2) {
            throw new RuntimeException('Unexpected BNM exchange-rate payload.');
        }

        // BNM quotes foreign currencies against the ringgit, so add the ringgit itself.
        $perMyr['MYR'] = 1.0;

        return [
            'source' => 'bnm',
            'base' => 'MYR',
            'label' => 'Bank Negara Malaysia',
            'date' => $date,
            'rates' => $this->normalise($perMyr),
        ];
    }

    /**
     * MAS "Exchange Rates - End of Period, Daily": one row per business day
     * with columns such as usd_sgd (S$ per unit) or jpy_sgd_100 (S$ per 100
     * units).
     *
     * @return array{source: string, base: string, label: string, date: string, rates: array<string, float>}
     *
     * @throws RuntimeException when the payload is missing or malformed
     */
    private function fetchMas(): array
    {
        $json = Http::timeout(15)
            ->get(self::MAS_URL, [
                'resource_id' => self::MAS_RESOURCE_ID,
                'limit' => 1,
                'sort' => 'end_of_day desc',
            ])
            ->throw()
            ->json();

        $record = $json['result']['records'][0] ?? null;
        if (! is_array($record)) {
            throw new RuntimeException('Unexpected MAS exchange-rate payload.');
        }

        $perSgd = [];
        foreach ($record as $field => $value) {
            if (! is_string($field) || ! preg_match('/^([a-z]{3})_sgd(_100)?$/i', $field, $m)) {
                continue;
            }
            $amount = (float) $value;
            if ($amount <= 0) {
                continue;
            }
            $perSgd[strtoupper($m[1])] = ($m[2] ?? '') === '_100' ? $amount / 100 : $amount;
        }

        if (! isset($perSgd['USD']) || count($perSgd) < 2) {
            throw new RuntimeException('Unexpected MAS exchange-rate payload.');
        }

        // MAS quotes foreign currencies against the Singapore dollar.
        $perSgd['SGD'] = 1.0;

        return [
            'source' => 'mas',
            'base' => 'SGD',
            'label' => 'Monetary Authority of Singapore',
            'date' => (string) ($record['end_of_day'] ?? ''),
            'rates' => $this->normalise($perSgd),
        ];
    }

    /**
     * Convert "base currency per unit of X" into "units of X per 1 USD" so the
     * converter can reuse the same USD-anchored maths as the mid-market feed.
     *
     * @param  array<string, float>  $basePerCurrency
     * @return array<string, float>
     */
    private function normalise(array $basePerCurrency): array
    {
        $basePerUsd = $basePerCurrency['USD'];

        $rates = [];
        foreach ($basePerCurrency as $code => $amount) {
            $rates[$code] = $basePerUsd / $amount;
        }

        return $rates;
    }

    private function cacheKey(string $source): string
    {
        return "currency-rates:{$source}";
    }

    private function staleKey(string $source): string
    {
        return "currency-rates:{$source}:stale";
    }
}
