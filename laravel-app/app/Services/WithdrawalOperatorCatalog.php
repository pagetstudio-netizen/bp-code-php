<?php

namespace App\Services;

use App\Models\PaymentCountry;
use Illuminate\Support\Facades\Schema;

class WithdrawalOperatorCatalog
{
    public function forPhoneCode(?string $phoneCode): array
    {
        $countryCode = $this->countryCodeForPhoneCode($phoneCode);

        return $countryCode ? $this->forCountryCode($countryCode) : [];
    }

    public function forCountryCode(string $countryCode): array
    {
        $countryCode = strtoupper($countryCode);
        $storedOperators = null;

        if (
            Schema::hasTable('payment_countries')
            && Schema::hasColumn('payment_countries', 'withdrawal_operators')
        ) {
            $record = PaymentCountry::query()
                ->where('country_code', $countryCode)
                ->first();
            $storedOperators = $record?->withdrawal_operators;
        }

        if (is_array($storedOperators)) {
            return $this->normalize($storedOperators);
        }

        $country = config('ppaypros.countries.' . $countryCode, []);
        $phoneCode = $country['phone_code'] ?? null;
        $defaults = config('countries.withdrawal_operators.' . $phoneCode, []);
        $providerCodes = $country['payout_account_codes'] ?? [];

        return $this->normalize(array_map(
            fn (array $operator) => [
                'code' => $operator['code'] ?? '',
                'name' => $operator['name'] ?? '',
                'provider_code' => $providerCodes[$operator['code'] ?? ''] ?? '',
            ],
            $defaults
        ));
    }

    public function findForPhoneAndCode(?string $phoneCode, string $operatorCode): ?array
    {
        foreach ($this->forPhoneCode($phoneCode) as $operator) {
            if (hash_equals((string) $operator['code'], $operatorCode)) {
                return $operator;
            }
        }

        return null;
    }

    public function findForCountryAndCode(string $countryCode, string $operatorCode): ?array
    {
        foreach ($this->forCountryCode($countryCode) as $operator) {
            if (hash_equals((string) $operator['code'], $operatorCode)) {
                return $operator;
            }
        }

        return null;
    }

    public function countryCodeForPhoneCode(?string $phoneCode): ?string
    {
        if (!filled($phoneCode)) {
            return null;
        }

        if (Schema::hasTable('payment_countries')) {
            $countryCode = PaymentCountry::query()
                ->where('phone_code', $phoneCode)
                ->value('country_code');

            if (filled($countryCode)) {
                return strtoupper((string) $countryCode);
            }
        }

        foreach (config('ppaypros.countries', []) as $countryCode => $country) {
            if (($country['phone_code'] ?? null) === $phoneCode) {
                return strtoupper((string) $countryCode);
            }
        }

        return null;
    }

    private function normalize(array $operators): array
    {
        $normalized = [];

        foreach ($operators as $operator) {
            if (!is_array($operator)) {
                continue;
            }

            $code = trim((string) ($operator['code'] ?? ''));
            $name = trim((string) ($operator['name'] ?? ''));
            if ($code === '' || $name === '') {
                continue;
            }

            $normalized[] = [
                'code' => $code,
                'name' => $name,
                'provider_code' => trim((string) ($operator['provider_code'] ?? '')),
            ];
        }

        return $normalized;
    }
}
