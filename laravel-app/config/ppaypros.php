<?php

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
            'mch_no' => env('PPAYPROS_BJ_MCH_NO'),
            'app_id' => env('PPAYPROS_BJ_APP_ID'),
            'private_key' => env('PPAYPROS_BJ_PRIVATE_KEY'),
            'payout_entry_type' => 'BANK_CARD',
            'payout_account_codes' => [
                'bj_mtn_momo' => 'Bank',
                'bj_moov_money' => 'Bank',
                'bj_celtiis_cash' => 'Bank',
            ],
        ],
        'TG' => [
            'name' => 'Togo',
            'phone_code' => '+228',
            'way_code' => '710',
            'mch_no' => env('PPAYPROS_TG_MCH_NO'),
            'app_id' => env('PPAYPROS_TG_APP_ID'),
            'private_key' => env('PPAYPROS_TG_PRIVATE_KEY'),
            'payout_entry_type' => 'BANK_CARD',
            'payout_account_codes' => [
                'tg_mixx_yas' => 'bank',
                'tg_flooz' => 'bank',
            ],
        ],
        'CI' => [
            'name' => 'Côte d’Ivoire',
            'phone_code' => '+225',
            'way_code' => '837',
            'mch_no' => env('PPAYPROS_CI_MCH_NO'),
            'app_id' => env('PPAYPROS_CI_APP_ID'),
            'private_key' => env('PPAYPROS_CI_PRIVATE_KEY'),
            'payout_entry_type' => 'BANK_CARD',
            'payout_account_codes' => [
                'ci_orange_money' => '1',
                'ci_mtn_momo' => '2',
                'ci_moov_money' => '3',
                'ci_wave' => '6',
            ],
        ],
        'CM' => [
            'name' => 'Cameroun',
            'phone_code' => '+237',
            'way_code' => '890',
            'mch_no' => env('PPAYPROS_CM_MCH_NO'),
            'app_id' => env('PPAYPROS_CM_APP_ID'),
            'private_key' => env('PPAYPROS_CM_PRIVATE_KEY'),
            'payout_entry_type' => 'BANK_CARD',
            'payout_account_codes' => [
                'cm_orange_money' => 'ORANGE',
                'cm_mtn_momo' => 'MTN',
            ],
        ],
    ],
];
