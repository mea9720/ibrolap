<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ExchangeRateService
{
    /**
     * Fetch the live USD -> TRY exchange rate from public providers.
     *
     * @return array{base_rate: float, provider: string}
     */
    public function fetchLiveUsdToTryRate(): array
    {
        $providers = [
            fn () => $this->fetchFromOpenErApi(),
            fn () => $this->fetchFromFrankfurter(),
            fn () => $this->fetchFromTcmb(),
        ];

        foreach ($providers as $provider) {
            $result = $provider();
            if ($result !== null) {
                return $result;
            }
        }

        throw new RuntimeException('Unable to fetch a live USD/TRY exchange rate from any configured provider.');
    }

    public function applySafetyMargin(float $baseRate, float $safetyMargin): string
    {
        $final = round($baseRate + max(0.0, $safetyMargin), 4);
        $formatted = number_format($final, 4, '.', '');

        return str_contains($formatted, '.')
            ? rtrim(rtrim($formatted, '0'), '.')
            : $formatted;
    }

    /** @return array{base_rate: float, provider: string}|null */
    private function fetchFromOpenErApi(): ?array
    {
        try {
            $response = Http::timeout(8)->acceptJson()->get('https://open.er-api.com/v6/latest/USD');
            if (! $response->successful()) {
                return null;
            }

            $rate = $response->json('rates.TRY');

            return $this->validRate($rate) !== null
                ? ['base_rate' => $this->validRate($rate), 'provider' => 'open.er-api.com']
                : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array{base_rate: float, provider: string}|null */
    private function fetchFromFrankfurter(): ?array
    {
        try {
            $response = Http::timeout(8)->acceptJson()->get('https://api.frankfurter.app/latest', [
                'from' => 'USD',
                'to' => 'TRY',
            ]);
            if (! $response->successful()) {
                return null;
            }

            $rate = $response->json('rates.TRY');

            return $this->validRate($rate) !== null
                ? ['base_rate' => $this->validRate($rate), 'provider' => 'frankfurter.app']
                : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array{base_rate: float, provider: string}|null */
    private function fetchFromTcmb(): ?array
    {
        try {
            $response = Http::timeout(8)->get('https://www.tcmb.gov.tr/kurlar/today.xml');
            if (! $response->successful()) {
                return null;
            }

            $previous = libxml_use_internal_errors(true);
            $xml = simplexml_load_string($response->body(), 'SimpleXMLElement', LIBXML_NONET);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);

            if ($xml === false) {
                return null;
            }

            foreach ($xml->Currency ?? [] as $currency) {
                if ((string) ($currency['CurrencyCode'] ?? '') !== 'USD') {
                    continue;
                }

                $rate = (string) ($currency->ForexSelling ?: $currency->BanknoteSelling);
                $valid = $this->validRate($rate);

                if ($valid !== null) {
                    return ['base_rate' => $valid, 'provider' => 'TCMB'];
                }
            }

            return null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function validRate(mixed $rate): ?float
    {
        if (! is_numeric($rate)) {
            return null;
        }

        $value = round((float) $rate, 4);

        return ($value > 0 && $value < 999999) ? $value : null;
    }
}
