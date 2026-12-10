<?php

namespace App\Http\Controllers;

use DOMDocument;
use DOMXPath;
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

    private const HLB_URL = 'https://www.hlb.com.my/en/global-markets/forex-rates.html';

    private const OCBC_URL = 'https://www.ocbc.com/fxrates/bootstrap.json';

    private const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125 Safari/537.36';

    private const FRESH_TTL = 21600;

    private const STALE_TTL = 604800;

    public function rates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'source' => ['required', 'string', 'in:bnm,mas,hlb,ocbc'],
        ]);
        $source = $validated['source'];

        try {
            $payload = match ($source) {
                'bnm' => $this->fetchBnm(),
                'mas' => $this->fetchMas(),
                'hlb' => $this->fetchHlb(),
                'ocbc' => $this->fetchOcbc(),
            };

            // Commercial banks reprice through the day; central banks quote once a day.
            $ttl = in_array($source, ['hlb', 'ocbc'], true) ? 3600 : self::FRESH_TTL;
            Cache::put($this->cacheKey($source), $payload, $ttl);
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
     * MAS "Exchange Rates - End of Period, Daily". Tries the official MAS
     * datastore first and falls back to the ECB daily reference rates
     * (mirrored by frankfurter.dev) while MAS's API gateway is down for its
     * extended maintenance window, so the source keeps working either way.
     *
     * @return array{source: string, base: string, label: string, date: string, rates: array<string, float>}
     */
    private function fetchMas(): array
    {
        try {
            return $this->fetchMasDatastore();
        } catch (Throwable $e) {
            report($e);

            return $this->fetchSgdFallback();
        }
    }

    /**
     * Official MAS datastore: one row per business day with columns such as
     * usd_sgd (S$ per unit) or jpy_sgd_100 (S$ per 100 units).
     *
     * @return array{source: string, base: string, label: string, date: string, rates: array<string, float>}
     *
     * @throws RuntimeException when the payload is missing or malformed
     */
    private function fetchMasDatastore(): array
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
     * Alternate route for SGD-based rates: the ECB daily reference rates
     * mirrored by frankfurter.dev (no API key, same business-day cadence as
     * MAS). Used only while the MAS datastore is unreachable so the MAS toggle
     * keeps working; the label makes the substitution visible to the user.
     *
     * @return array{source: string, base: string, label: string, date: string, rates: array<string, float>}
     *
     * @throws RuntimeException when the payload is missing or malformed
     */
    private function fetchSgdFallback(): array
    {
        $json = Http::timeout(15)
            ->get('https://api.frankfurter.dev/v1/latest', ['base' => 'SGD'])
            ->throw()
            ->json();

        // frankfurter quotes "X per 1 SGD"; invert to "SGD per 1 X".
        $perSgd = [];
        foreach ($json['rates'] ?? [] as $code => $amount) {
            $amount = (float) $amount;
            if ($amount > 0) {
                $perSgd[strtoupper((string) $code)] = 1 / $amount;
            }
        }

        if (! isset($perSgd['USD']) || count($perSgd) < 2) {
            throw new RuntimeException('Unexpected SGD fallback exchange-rate payload.');
        }

        $perSgd['SGD'] = 1.0;

        return [
            'source' => 'mas',
            'base' => 'SGD',
            'label' => 'MAS unavailable — ECB reference rates',
            'date' => (string) ($json['date'] ?? ''),
            'rates' => $this->normalise($perSgd),
        ];
    }

    /**
     * Hong Leong Bank publishes its counter rates as a server-rendered HTML
     * table: "RINGGIT TO 1 UNIT OF FOREIGN CURRENCY" with Selling (TT/OD/TC)
     * and Buying (TT) columns. The midpoint of selling and buying is used for
     * indicative conversion, mirroring the central-bank middle rates.
     *
     * @return array{source: string, base: string, label: string, date: string, rates: array<string, float>}
     *
     * @throws RuntimeException when the table cannot be found or parsed
     */
    private function fetchHlb(): array
    {
        $html = Http::withUserAgent(self::BROWSER_UA)
            ->timeout(20)
            ->get(self::HLB_URL)
            ->throw()
            ->body();

        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding=UTF-8>'.$html);
        libxml_clear_errors();

        $xpath = new DOMXPath($document);
        $perMyr = [];

        foreach ($xpath->query('//tr') as $row) {
            $text = preg_replace('/\s+/', ' ', strip_tags($row->textContent));
            if (preg_match('/\(([A-Z]{3})\)/', $text, $code)
                && preg_match('/Selling \(TT\/OD\/TC\)\s*([\d.,]+)/', $text, $sell)
                && preg_match('/Buying \(TT\)\s*([\d.,]+)/', $text, $buy)) {
                $selling = (float) str_replace(',', '', $sell[1]);
                $buying = (float) str_replace(',', '', $buy[1]);
                if ($selling > 0 && $buying > 0) {
                    // The page has separate sections quoting per 1 unit and per 100 units.
                    $unit = str_contains($text, 'RINGGIT TO 100 UNITS') ? 100 : 1;
                    $perMyr[$code[1]] = (($selling + $buying) / 2) / $unit;
                }
            }
        }

        if (! isset($perMyr['USD']) || count($perMyr) < 2) {
            throw new RuntimeException('Unexpected HLB exchange-rate page.');
        }

        $perMyr['MYR'] = 1.0;

        return [
            'source' => 'hlb',
            'base' => 'MYR',
            'label' => 'Hong Leong Bank (mid of buy/sell)',
            'date' => '',
            'rates' => $this->normalise($perMyr),
        ];
    }

    /**
     * OCBC Singapore exposes the JSON behind its rates page directly:
     * fxRatesSgd entries with a middleExchangeRate quoted per
     * unitForSGDExchange units of the foreign currency.
     *
     * @return array{source: string, base: string, label: string, date: string, rates: array<string, float>}
     *
     * @throws RuntimeException when the payload is missing or malformed
     */
    private function fetchOcbc(): array
    {
        $json = Http::withUserAgent(self::BROWSER_UA)
            ->timeout(20)
            ->get(self::OCBC_URL)
            ->throw()
            ->json();

        $perSgd = [];
        foreach ($json['fxRatesSgd'] ?? [] as $entry) {
            $code = strtoupper((string) ($entry['baseCurrencyCode'] ?? ''));
            $middle = $entry['middleExchangeRate'] ?? null;
            if ($code === '' || $middle === null || (float) $middle <= 0) {
                continue;
            }
            $unit = max(1, (int) ($entry['unitForSGDExchange'] ?? 1));
            $perSgd[$code] = ((float) $middle) / $unit;
        }

        if (! isset($perSgd['USD']) || count($perSgd) < 2) {
            throw new RuntimeException('Unexpected OCBC exchange-rate payload.');
        }

        $perSgd['SGD'] = 1.0;

        $updated = (string) ($json['lastUpdated'] ?? '');
        if ($updated !== '') {
            try {
                $updated = \Carbon::parse($updated)->format('j M Y, H:i');
            } catch (Throwable) {
                // keep the raw string if it is not a recognisable date
            }
        }

        return [
            'source' => 'ocbc',
            'base' => 'SGD',
            'label' => 'OCBC Singapore (mid of buy/sell)',
            'date' => $updated,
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
            if ($amount > 0) {
                $rates[$code] = $basePerUsd / $amount;
            }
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
