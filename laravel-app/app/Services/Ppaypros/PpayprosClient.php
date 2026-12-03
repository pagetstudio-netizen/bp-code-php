<?php

namespace App\Services\Ppaypros;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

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
        $phoneDigits = preg_replace('/\D+/', '', trim((string) $phoneCode)) ?? '';
        if (str_starts_with($phoneDigits, '00')) {
            $phoneDigits = substr($phoneDigits, 2);
        }

        foreach (config('ppaypros.countries', []) as $countryCode => $country) {
            $configuredDigits = preg_replace('/\D+/', '', (string) ($country['phone_code'] ?? '')) ?? '';
            if ($phoneDigits !== '' && $configuredDigits === $phoneDigits) {
                return strtoupper((string) $countryCode);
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

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout((int) config('ppaypros.timeout_seconds', 20))
                ->post(config('ppaypros.base_url') . $path, $parameters);
        } catch (Throwable $exception) {
            $message = self::sanitizeProviderMessage($exception->getMessage());

            throw new PpayprosApiException(
                $message !== '' ? $message : 'La connexion au fournisseur a échoué.',
                previous: $exception
            );
        }

        $body = $response->json();
        if (!$response->successful()) {
            $reason = is_array($body) ? self::extractErrorReason($body) : null;
            $message = 'Réponse HTTP ' . $response->status() . ' du fournisseur.';
            if ($reason !== null) {
                $message .= ' ' . $reason;
            }

            throw new PpayprosApiException($message);
        }

        if (!is_array($body)) {
            throw new PpayprosApiException('La réponse API ne contient pas de JSON exploitable.');
        }

        if ((int) ($body['code'] ?? -1) !== 0) {
            $code = is_scalar($body['code'] ?? null) ? (string) $body['code'] : 'inconnu';
            $reason = self::extractErrorReason($body);

            throw new PpayprosApiException(
                $reason !== null
                    ? 'Code API ' . $code . ' : ' . $reason
                    : 'Le fournisseur a refusé la requête (code API ' . $code . ').'
            );
        }

        $data = $body['data'] ?? [];
        if (is_string($data)) {
            $data = json_decode($data, true);
        }

        if (!is_array($data)) {
            throw new PpayprosApiException('La réponse API ne contient pas de données de paiement valides.');
        }

        if ($data !== []) {
            $responseSign = (string) ($body['sign'] ?? '');
            $signedData = $data;
            $signedData['sign'] = $responseSign;

            if ($responseSign === '' || !self::verifySignature($signedData, (string) $country['private_key'])) {
                throw new PpayprosApiException('La signature de la réponse API n’a pas pu être vérifiée.');
            }
        }

        $body['data'] = $data;
        $state = (int) ($data['state'] ?? $data['orderState'] ?? -1);
        $body['provider_error'] = in_array($state, [3, 4, 5, 6], true)
            ? (self::extractErrorReason($data) ?? self::extractErrorReason($body))
            : null;

        return $body;
    }

    public function payoutBalance(string $countryCode): array
    {
        return $this->post('/api/payout/balance', $countryCode, []);
    }

    public static function extractErrorReason(array $payload): ?string
    {
        $containers = [$payload];
        $data = $payload['data'] ?? null;
        if (is_array($data)) {
            $containers[] = $data;
        } elseif (is_string($data)) {
            $decoded = json_decode($data, true);
            if (is_array($decoded)) {
                $containers[] = $decoded;
            }
        }

        foreach ($containers as $container) {
            foreach (['failReason', 'failureReason', 'errorMsg', 'errMsg', 'error_message', 'error', 'reason', 'msg', 'message'] as $key) {
                $value = $container[$key] ?? null;
                if (is_scalar($value)) {
                    $message = self::sanitizeProviderMessage((string) $value);
                    if ($message !== '' && !in_array(strtolower($message), ['success', 'successful', 'succeeded', 'ok'], true)) {
                        return $message;
                    }
                }
            }
        }

        return null;
    }

    public static function failureDetail(Throwable $exception): string
    {
        $message = self::sanitizeProviderMessage($exception->getMessage());

        return $message !== '' ? $message : 'Le fournisseur n’a pas retourné de détail exploitable.';
    }

    public static function sanitizeProviderMessage(string $message): string
    {
        $message = trim(strip_tags(html_entity_decode($message, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $message = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $message) ?? '';
        $message = preg_replace('/\s+/u', ' ', $message) ?? trim($message);

        return function_exists('mb_substr')
            ? mb_substr($message, 0, 500)
            : substr($message, 0, 500);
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
