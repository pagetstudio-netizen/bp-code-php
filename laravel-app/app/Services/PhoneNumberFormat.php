<?php

namespace App\Services;

class PhoneNumberFormat
{
    private const PHONE_CODE_COUNTRIES = [
        '+229' => 'BJ',
        '+228' => 'TG',
        '+225' => 'CI',
        '+237' => 'CM',
    ];

    private const LOCAL_NUMBER_PATTERNS = [
        'BJ' => '/^01\d{8}$/',
        'TG' => '/^\d{8}$/',
        'CI' => '/^0\d{9}$/',
        'CM' => '/^(?:[1-9]\d{8}|0\d{9})$/',
    ];

    public function countryForPhoneCode(?string $phoneCode): ?string
    {
        return self::PHONE_CODE_COUNTRIES[$phoneCode ?? ''] ?? null;
    }

    public function isValidForPhoneCode(?string $phoneCode, ?string $phone): bool
    {
        $countryCode = $this->countryForPhoneCode($phoneCode);

        return $countryCode !== null && $this->isValidForCountry($countryCode, $phone);
    }

    public function isValidForCountry(string $countryCode, ?string $phone): bool
    {
        $pattern = self::LOCAL_NUMBER_PATTERNS[strtoupper($countryCode)] ?? null;

        return $pattern !== null
            && is_string($phone)
            && preg_match($pattern, $phone) === 1;
    }

    public function errorMessageForPhoneCode(?string $phoneCode): string
    {
        return match ($this->countryForPhoneCode($phoneCode)) {
            'BJ' => 'Le numéro du Bénin doit contenir 10 chiffres et commencer par 01.',
            'TG' => 'Le numéro du Togo doit contenir exactement 8 chiffres.',
            'CI' => 'Le numéro de Côte d’Ivoire doit contenir 10 chiffres et commencer par 0.',
            'CM' => 'Le numéro du Cameroun doit contenir 9 chiffres sans zéro initial, ou 10 chiffres commençant par 0.',
            default => 'Le numéro de téléphone n’a pas le format attendu pour ce pays.',
        };
    }
}
