<?php

namespace App\Services\Ppaypros;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class PpayprosClient
{
    public function country(string $countryCode): array
    {
        $country = config('ppaypros.countries.' . strtoupper($countryCode));

        if (!is_array($country)) {
            throw new RuntimeException('PPayPros is not configured for this country.');
        }

        return $country;
    }

    public function isConfigured(string $countryCode): bool
    {
        $country = config('ppaypros.countries.' . strtoupper($countryCode));

        return is_array($country)
            && filled($country['mch_no'] ?? null)
            && filled($country['app_id'] ?? null)
            && filled($country['private_key'] ?? null);
    }

    public function countryCodeForPhoneCode(?string $phoneCode): ?string
    {
        foreach (config('ppaypros.countries', []) as $countryCode => $country) {
            if (($country['phone_code'] ?? null) === $phoneCode) {
                return $countryCode;
            }
        }

        return null;
    }

    public function countryForCallback(array $payload): ?array
    {
        $merchantNumber = (string) ($payload['mchNo'] ?? '');
        $appId = (string) ($payload['appId'] ?? '');

        foreach (config('ppaypros.countries', []) as $countryCode => $country) {
            if (
                filled($country['mch_no'] ?? null)
                && filled($country['app_id'] ?? null)
                && hash_equals((string) $country['mch_no'], $merchantNumber)
                && hash_equals((string) $country['app_id'], $appId)
            ) {
                $country['country_code'] = $countryCode;

                return $country;
            }
        }

        return null;
    }

    public function post(string $path, string $countryCode, array $parameters): array
    {
        $country = $this->country($countryCode);

        if (!$this->isConfigured($countryCode)) {
            throw new RuntimeException('PPayPros credentials are not configured for this country.');
        }

        $parameters['mchNo'] = $country['mch_no'];
        $parameters['appId'] = $country['app_id'];
        $parameters['sign'] = self::signature($parameters, (string) $country['private_key']);

        $response = Http::acceptJson()
            ->asJson()
            ->timeout((int) config('ppaypros.timeout_seconds', 20))
            ->post(config('ppaypros.base_url') . $path, $parameters);

        if (!$response->successful()) {
            throw new RuntimeException('PPayPros did not return a successful HTTP response.');
        }

        $body = $response->json();

        if (!is_array($body) || (int) ($body['code'] ?? -1) !== 0) {
            throw new RuntimeException('PPayPros rejected the request.');
        }

        $data = $body['data'] ?? [];
        if (is_string($data)) {
            $data = json_decode($data, true);
        }

        if (!is_array($data)) {
            throw new RuntimeException('PPayPros returned an invalid response payload.');
        }

        if ($data !== []) {
            $responseSign = (string) ($body['sign'] ?? '');
            $signedData = $data;
            $signedData['sign'] = $responseSign;

            if ($responseSign === '' || !self::verifySignature($signedData, (string) $country['private_key'])) {
                throw new RuntimeException('PPayPros response signature could not be verified.');
            }
        }

        $body['data'] = $data;

        return $body;
    }

    public static function signature(array $parameters, string $privateKey): string
    {
        unset($parameters['sign']);
        ksort($parameters, SORT_STRING);

        $pairs = [];
        foreach ($parameters as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if (!is_scalar($value)) {
                continue;
            }

            $pairs[] = $key . '=' . (string) $value;
        }

        return strtoupper(md5(implode('&', $pairs) . '&key=' . $privateKey));
    }

    public static function verifySignature(array $parameters, string $privateKey): bool
    {
        $receivedSignature = strtoupper((string) ($parameters['sign'] ?? ''));

        return $receivedSignature !== ''
            && hash_equals(self::signature($parameters, $privateKey), $receivedSignature);
    }

    public static function amountToMinorUnits(float $amountInFcfa): int
    {
        $factor = max(1, (int) config('ppaypros.amount_minor_units_per_fcfa', 100));

        return (int) round($amountInFcfa * $factor);
    }
}
