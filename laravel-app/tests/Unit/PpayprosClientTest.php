<?php

namespace Tests\Unit;

use App\Services\Ppaypros\PpayprosClient;
use App\Services\Ppaypros\PpayprosApiException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PpayprosClientTest extends TestCase
{
    public function test_it_builds_and_verifies_the_documented_md5_signature(): void
    {
        $parameters = [
            'b' => 'second',
            'a' => 'first',
            'optional' => '',
        ];

        $signature = PpayprosClient::signature($parameters, 'private-key');
        $expected = strtoupper(md5('a=first&b=second&key=private-key'));

        $this->assertSame($expected, $signature);
        $this->assertTrue(PpayprosClient::verifySignature(
            $parameters + ['sign' => $signature],
            'private-key'
        ));
        $this->assertFalse(PpayprosClient::verifySignature(
            $parameters + ['sign' => $signature],
            'incorrect-key'
        ));
    }

    public function test_it_maps_the_four_supported_phone_country_codes(): void
    {
        $client = app(PpayprosClient::class);

        $this->assertSame('BJ', $client->countryCodeForPhoneCode('+229'));
        $this->assertSame('TG', $client->countryCodeForPhoneCode('+228'));
        $this->assertSame('CI', $client->countryCodeForPhoneCode('+225'));
        $this->assertSame('CM', $client->countryCodeForPhoneCode('+237'));
        $this->assertNull($client->countryCodeForPhoneCode('+1'));
    }

    public function test_it_converts_fcfa_to_the_documented_integer_minor_units(): void
    {
        config(['ppaypros.amount_minor_units_per_fcfa' => 100]);

        $this->assertSame(250000, PpayprosClient::amountToMinorUnits(2500));
    }

    public function test_it_preserves_a_sanitized_provider_error_message(): void
    {
        config([
            'ppaypros.base_url' => 'https://pay.ppaypros.com',
            'ppaypros.countries.TG.mch_no' => 'test-merchant',
            'ppaypros.countries.TG.app_id' => 'test-app',
            'ppaypros.countries.TG.private_key' => 'test-private-key',
        ]);
        Http::fake([
            'https://pay.ppaypros.com/api/pay/pay' => Http::response([
                'code' => 1004,
                'msg' => '<b>Beneficiary account is blocked</b>',
            ]),
        ]);

        try {
            app(PpayprosClient::class)->post('/api/pay/pay', 'TG', ['mchOrderNo' => 'ORDER-1']);
            $this->fail('Expected the provider rejection to be reported.');
        } catch (PpayprosApiException $exception) {
            $this->assertSame('Code API 1004 : Beneficiary account is blocked', $exception->getMessage());
        }
    }

    public function test_it_reads_failure_reasons_from_status_payloads(): void
    {
        $this->assertSame(
            'Beneficiary account does not exist',
            PpayprosClient::extractErrorReason([
                'state' => 3,
                'data' => ['failReason' => 'Beneficiary account does not exist'],
            ])
        );
    }

    public function test_it_does_not_treat_a_generic_success_message_as_a_failure_reason(): void
    {
        $this->assertNull(PpayprosClient::extractErrorReason([
            'code' => 0,
            'msg' => 'SUCCESS',
            'data' => ['orderState' => 3],
        ]));
    }
}
