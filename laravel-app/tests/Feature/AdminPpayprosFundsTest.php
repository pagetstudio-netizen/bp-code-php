<?php

use App\Models\Admin;
use App\Models\AdminPpayprosPayout;
use App\Services\Ppaypros\PpayprosClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function ppayprosFundsAdmin(string $accessLevel = 'super_admin'): Admin
{
    return Admin::create([
        'name' => 'Funds Administrator',
        'email' => 'funds-' . uniqid() . '@example.invalid',
        'password' => Hash::make('SafeFundsPassword123'),
        'type' => 'admin',
        'access_level' => $accessLevel,
        'is_active' => true,
    ]);
}

function configurePpayprosFundsTest(): void
{
    config([
        'ppaypros.countries.TG.mch_no' => 'test-merchant',
        'ppaypros.countries.TG.app_id' => 'test-app',
        'ppaypros.countries.TG.private_key' => 'test-private-key',
    ]);
}

function signedPpayprosFundsResponse(array $data): array
{
    return [
        'code' => 0,
        'data' => $data,
        'sign' => PpayprosClient::signature($data, 'test-private-key'),
    ];
}

test('admin can refresh the verified PPayPros payout balance by country', function () {
    configurePpayprosFundsTest();
    $admin = ppayprosFundsAdmin();
    $data = [
        'mchNo' => 'test-merchant',
        'appId' => 'test-app',
        'balance' => 1250000,
        'payoutBalance' => 875000,
        'agentBalance' => 0,
    ];
    Http::fake([
        'https://pay.ppaypros.com/api/payout/balance' => Http::response(
            signedPpayprosFundsResponse($data)
        ),
    ]);

    $this->actingAs($admin, 'admin')
        ->post(route('admin.fund.ppaypros.balance'), ['country_code' => 'TG'])
        ->assertRedirect()
        ->assertSessionHas('success')
        ->assertSessionHas('ppaypros_balance_result.payout_balance_minor', 875000);

    Http::assertSent(fn (HttpRequest $request) => str_ends_with($request->url(), '/api/payout/balance')
        && $request['mchNo'] === 'test-merchant'
        && $request['appId'] === 'test-app'
        && $request['sign'] === PpayprosClient::signature([
            'mchNo' => 'test-merchant',
            'appId' => 'test-app',
        ], 'test-private-key'));
});

test('fund page keeps legacy funds and displays available PPayPros countries', function () {
    $admin = ppayprosFundsAdmin();

    $this->actingAs($admin, 'admin')
        ->get(route('admin.fund.index'))
        ->assertOk()
        ->assertSee('Solde PPayPros par pays')
        ->assertSee('Bénin')
        ->assertSee('Togo')
        ->assertSee('Côte d’Ivoire')
        ->assertSee('Cameroun')
        ->assertSee('Produits Fonds')
        ->assertSee('La gestion existante des produits d’investissement');
});

test('super administrator can send and verify an outbound PPayPros transfer without storing full account details', function () {
    configurePpayprosFundsTest();
    $admin = ppayprosFundsAdmin();
    Http::fake(function (HttpRequest $request) {
        if (str_ends_with($request->url(), '/api/payout/pay')) {
            return Http::response(signedPpayprosFundsResponse([
                'mchOrderNo' => $request['mchOrderNo'],
                'transferId' => 'PPAY-REAL-REF-4455',
                'amount' => $request['amount'] - 500,
                'mchFeeAmount' => 500,
                'amountTo' => $request['amount'],
                'state' => 1,
            ]));
        }

        return Http::response(signedPpayprosFundsResponse([
            'mchOrderNo' => $request['mchOrderNo'],
            'transferId' => 'PPAY-REAL-REF-4455',
            'amount' => $request['amount'] ?? 99500,
            'state' => 2,
            'voucher' => 'VOUCHER-4455',
        ]));
    });

    $html = $this->actingAs($admin, 'admin')
        ->get(route('admin.fund.index'))
        ->assertOk()
        ->getContent();
    preg_match('/name="request_token" value="([^"]+)"/', $html, $matches);
    $requestToken = $matches[1] ?? '';

    $this->actingAs($admin, 'admin')
        ->post(route('admin.fund.ppaypros.send'), [
            'request_token' => $requestToken,
            'country_code' => 'TG',
            'operator_code' => 'tg_mixx_yas',
            'amount_fcfa' => 1000,
            'account_no' => '901234567890',
            'account_name' => 'Test Recipient',
            'account_email' => 'recipient@example.test',
            'account_phone' => '+22890123456',
            'note' => 'Règlement fournisseur',
            'confirmed' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $payout = AdminPpayprosPayout::query()->firstOrFail();
    expect($payout->status)->toBe('processing')
        ->and($payout->transfer_id)->toBe('PPAY-REAL-REF-4455')
        ->and($payout->amount_minor)->toBe(100000)
        ->and($payout->recipient_number_masked)->toBe('••••••••7890')
        ->and($payout->toArray())->not->toHaveKey('account_no');

    Http::assertSent(fn (HttpRequest $request) => str_ends_with($request->url(), '/api/payout/pay')
        && $request['accountNo'] === '901234567890'
        && $request['accountCode'] === 'bank'
        && $request['entryType'] === 'BANK_CARD');

    $this->actingAs($admin, 'admin')
        ->post(route('admin.fund.ppaypros.send'), [
            'request_token' => $requestToken,
            'country_code' => 'TG',
            'operator_code' => 'tg_mixx_yas',
            'amount_fcfa' => 1000,
            'account_no' => '901234567890',
            'account_name' => 'Test Recipient',
            'account_email' => 'recipient@example.test',
            'account_phone' => '+22890123456',
            'confirmed' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHas('error');
    Http::assertSentCount(1);

    $this->actingAs($admin, 'admin')
        ->post(route('admin.fund.ppaypros.check', $payout), ['_token' => csrf_token()])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($payout->fresh()->status)->toBe('paid')
        ->and($payout->fresh()->transfer_id)->toBe('PPAY-REAL-REF-4455')
        ->and($payout->fresh()->provider_voucher)->toBe('VOUCHER-4455');
});

test('operations administrators cannot submit treasury payouts', function () {
    configurePpayprosFundsTest();
    $admin = ppayprosFundsAdmin('operations');

    $this->actingAs($admin, 'admin')
        ->post(route('admin.fund.ppaypros.send'), [
            'request_token' => (string) \Illuminate\Support\Str::uuid(),
            'country_code' => 'TG',
            'operator_code' => 'tg_mixx_yas',
            'amount_fcfa' => 1000,
            'account_no' => '901234567890',
            'account_name' => 'Test Recipient',
            'account_email' => 'recipient@example.test',
            'account_phone' => '+22890123456',
            'confirmed' => '1',
        ])
        ->assertForbidden();

    Http::assertNothingSent();
});
