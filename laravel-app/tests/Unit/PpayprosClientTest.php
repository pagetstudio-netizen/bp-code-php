<?php

namespace Tests\Unit;

use App\Services\Ppaypros\PpayprosClient;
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
}
