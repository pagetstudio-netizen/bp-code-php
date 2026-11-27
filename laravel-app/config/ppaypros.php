<?php

$countryCredential = static function (string $country, string $field) {
    $countryFirst = env('PPAYPROS_' . $country . '_' . $field);

    if ($countryFirst !== null && $countryFirst !== '') {
        return $countryFirst;
    }

    return env('PPAYPROS_' . $field . '_' . $country);
};

return [
    'base_url' => rtrim(env('PPAYPROS_BASE_URL', 'https://pay.ppaypros.com'), '/'),
    'timeout_seconds' => (int) env('PPAYPROS_TIMEOUT_SECONDS', 20),
    // PPayPros documents integer amounts in cents for both PayIN and PayOUT.
    'amount_minor_units_per_fcfa' => (int) env('PPAYPROS_AMOUNT_MINOR_UNITS_PER_FCFA', 100),

    'countries' => [
        'BJ' => [
            'name' => 'Bénin',
            'phone_code' => '+229',
            'way_code' => '850',
            'mch_no' => $countryCredential('BJ', 'MCH_NO'),
            'app_id' => $countryCredential('BJ', 'APP_ID'),
            'private_key' => $countryCredential('BJ', 'PRIVATE_KEY'),
            'payout_entry_type' => 'BANK_CARD',
            'payout_account_codes' => [
                'bj_mtn_momo' => 'Bank',
                'bj_moov_money' => 'Bank',
                'bj_celtiis_cash' => 'Bank',
            ],
            'payout_operators' => [
                'bj_mtn_momo' => 'MTN Mobile Money',
                'bj_moov_money' => 'Moov Money',
                'bj_celtiis_cash' => 'Celtiis Cash',
            ],
        ],
        'TG' => [
            'name' => 'Togo',
            'phone_code' => '+228',
            'way_code' => '710',
            'mch_no' => $countryCredential('TG', 'MCH_NO'),
            'app_id' => $countryCredential('TG', 'APP_ID'),
            'private_key' => $countryCredential('TG', 'PRIVATE_KEY'),
            'payout_entry_type' => 'BANK_CARD',
            'payout_account_codes' => [
                'tg_mixx_yas' => 'bank',
                'tg_flooz' => 'bank',
            ],
            'payout_operators' => [
                'tg_mixx_yas' => 'Mixx by Yas',
                'tg_flooz' => 'Flooz',
            ],
        ],
        'CI' => [
            'name' => 'Côte d’Ivoire',
            'phone_code' => '+225',
            'way_code' => '837',
            'mch_no' => $countryCredential('CI', 'MCH_NO'),
            'app_id' => $countryCredential('CI', 'APP_ID'),
            'private_key' => $countryCredential('CI', 'PRIVATE_KEY'),
            'payout_entry_type' => 'BANK_CARD',
            'payout_account_codes' => [
                'ci_wave' => '6',
            ],
            'payout_operators' => [
                'ci_wave' => 'Wave',
            ],
        ],
        'CM' => [
            'name' => 'Cameroun',
            'phone_code' => '+237',
            'way_code' => '890',
            'mch_no' => $countryCredential('CM', 'MCH_NO'),
            'app_id' => $countryCredential('CM', 'APP_ID'),
            'private_key' => $countryCredential('CM', 'PRIVATE_KEY'),
            'payout_entry_type' => 'BANK_CARD',
            'payout_account_codes' => [
                'cm_orange_money' => 'ORANGE',
                'cm_mtn_momo' => 'MTN',
            ],
            'payout_operators' => [
                'cm_orange_money' => 'Orange Money',
                'cm_mtn_momo' => 'MTN Mobile Money',
            ],
        ],
    ],
];
