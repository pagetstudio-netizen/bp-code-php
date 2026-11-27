<?php

use App\Models\Admin;
use App\Models\User;
use App\Models\UserLedger;
use App\Models\Withdrawal;
use App\Services\Ppaypros\PpayprosClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function ppayprosWithdrawalAdmin(): Admin
{
    return Admin::create([
        'name' => 'Withdrawal Administrator',
        'email' => 'ppay-withdrawals-admin@example.invalid',
        'password' => Hash::make('SafeWithdrawalPassword123'),
        'type' => 'admin',
        'access_level' => 'super_admin',
        'is_active' => true,
    ]);
}

function ppayprosWithdrawalRecord(
    User $user,
    string $status = 'processing',
    ?string $provider = 'ppaypros',
    ?string $providerOrderId = null,
    ?string $providerTransferId = null
): Withdrawal {
    $withdrawal = new Withdrawal();
    $withdrawal->user_id = $user->id;
    $withdrawal->method_name = 'Mixx by Yas';
    $withdrawal->number = '90123456';
    $withdrawal->amount = 10;
    $withdrawal->charge = 1;
    $withdrawal->final_amount = 9;
    $withdrawal->oid = 'WDR-' . uniqid();
    $withdrawal->status = $status;
    $withdrawal->account_info = json_encode([
        'full_name' => $user->name,
        'bank_name' => 'Mixx by Yas',
        'bank_code' => 'tg_mixx_yas',
        'bank_account' => '90123456',
    ]);
    $withdrawal->provider = $provider;
    $withdrawal->provider_country = $provider === 'ppaypros' ? 'TG' : null;
    $withdrawal->provider_amount_minor = $provider === 'ppaypros' ? 540000 : null;
    $withdrawal->provider_order_id = $providerOrderId;
    $withdrawal->provider_transfer_id = $providerTransferId;
    $withdrawal->provider_status = $provider === 'ppaypros' ? 'processing' : null;
    $withdrawal->save();

    return $withdrawal;
}

function configurePpayprosWithdrawalTest(): void
{
    config([
        'ppaypros.countries.TG.mch_no' => 'test-merchant',
        'ppaypros.countries.TG.app_id' => 'test-app',
        'ppaypros.countries.TG.private_key' => 'test-private-key',
    ]);
}

function signedPpayprosWithdrawalResponse(array $data): array
{
    return [
        'code' => 0,
        'data' => $data,
        'sign' => PpayprosClient::signature($data, 'test-private-key'),
    ];
}

test('withdrawal cards show supplier references and can be searched', function () {
    $admin = ppayprosWithdrawalAdmin();
    $user = User::factory()->create([
        'name' => 'Withdrawal Member',
        'phone' => '90123456',
        'phone_code' => '+228',
        'is_promoter' => true,
    ]);
    $withdrawal = ppayprosWithdrawalRecord(
        $user,
        'processing',
        'ppaypros',
        'WD00000000000000000001',
        'TRF-REAL-12345'
    );

    $this->actingAs($admin, 'admin')
        ->get(route('admin.withdraw.process'))
        ->assertOk()
        ->assertSee('Rechercher par numéro ou nom')
        ->assertSee('Référence marchand PPayPros')
        ->assertSee('Référence de transfert fournisseur')
        ->assertSee('WD00000000000000000001')
        ->assertSee('TRF-REAL-12345')
        ->assertSee('admin-promoter-badge">Promoteur</span>', false)
        ->assertSee('Vérifier PPayPros');

    $this->actingAs($admin, 'admin')
        ->get(route('admin.withdraw.process', ['search' => 'TRF-REAL-12345']))
        ->assertOk()
        ->assertSee($withdrawal->oid);

    $this->actingAs($admin, 'admin')
        ->get(route('admin.withdraw.all'))
        ->assertOk()
        ->assertSee($withdrawal->oid)
        ->assertSee('Tous');
});

test('pending Togo withdrawal enables PPayPros when Togo credentials are configured', function () {
    configurePpayprosWithdrawalTest();
    config([
        'ppaypros.countries.BJ.mch_no' => null,
        'ppaypros.countries.BJ.app_id' => null,
        'ppaypros.countries.BJ.private_key' => null,
    ]);

    $admin = ppayprosWithdrawalAdmin();
    $user = User::factory()->create([
        'name' => 'Togo Withdrawal Member',
        'phone' => '90123456',
        'phone_code' => '+228',
        'gateway_method' => 'tg_mixx_yas',
    ]);
    $withdrawal = ppayprosWithdrawalRecord($user, 'pending', null);
    $withdrawal->provider_country = null;
    $withdrawal->save();

    $this->actingAs($admin, 'admin')
        ->get(route('admin.withdraw.pending'))
        ->assertOk()
        ->assertSee('Envoyer à PPayPros')
        ->assertDontSee('PPayPros non configuré');
});

test('admin can send a pending withdrawal to PPayPros and save its provider reference', function () {
    configurePpayprosWithdrawalTest();
    $admin = ppayprosWithdrawalAdmin();
    $user = User::factory()->create([
        'name' => 'PPay Receiver',
        'realname' => 'PPay Receiver',
        'phone' => '90123456',
        'phone_code' => '+228',
        'gateway_method' => 'tg_mixx_yas',
        'income' => 0,
    ]);
    $withdrawal = ppayprosWithdrawalRecord($user, 'pending', null);
    $transferId = 'TRF-SENT-123';
    Http::fake(function (HttpRequest $request) use ($transferId) {
        $data = [
            'mchOrderNo' => $request['mchOrderNo'],
            'amount' => $request['amount'],
            'transferId' => $transferId,
            'state' => 1,
        ];

        return Http::response(signedPpayprosWithdrawalResponse($data));
    });

    $this->actingAs($admin, 'admin')
        ->post(route('admin.withdraw.ppaypros.send', $withdrawal->id), [
            'reason' => 'Envoi de test à PPayPros',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($withdrawal->fresh()->provider)->toBe('ppaypros')
        ->and($withdrawal->fresh()->status)->toBe('processing')
        ->and($withdrawal->fresh()->provider_transfer_id)->toBe($transferId);

    Http::assertSent(fn (HttpRequest $request) => str_ends_with($request->url(), '/api/payout/pay')
        && $request['mchOrderNo'] === $withdrawal->fresh()->provider_order_id);
});

test('failed payout API request keeps the real provider reason on the admin card', function () {
    configurePpayprosWithdrawalTest();
    $admin = ppayprosWithdrawalAdmin();
    $user = User::factory()->create([
        'name' => 'PPay Receiver',
        'realname' => 'PPay Receiver',
        'email' => 'receiver@example.test',
        'phone' => '90123456',
        'phone_code' => '+228',
        'gateway_method' => 'tg_mixx_yas',
        'balance' => 0,
    ]);
    $withdrawal = ppayprosWithdrawalRecord($user, 'pending', null);
    Http::fake([
        'https://pay.ppaypros.com/api/payout/pay' => Http::response([
            'code' => 2007,
            'msg' => 'Beneficiary account number is invalid',
        ]),
    ]);

    $this->actingAs($admin, 'admin')
        ->post(route('admin.withdraw.ppaypros.send', $withdrawal->id), [
            'reason' => 'Envoi de test',
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($withdrawal->fresh()->provider_error)->toBe('Code API 2007 : Beneficiary account number is invalid')
        ->and($withdrawal->fresh()->provider_status)->toBe('unknown');

    $this->actingAs($admin, 'admin')
        ->get(route('admin.withdraw.all'))
        ->assertOk()
        ->assertSee('Motif réel de l’erreur API')
        ->assertSee('Beneficiary account number is invalid');
});

test('checking a PPayPros withdrawal updates its reference and state from the provider', function () {
    configurePpayprosWithdrawalTest();
    $admin = ppayprosWithdrawalAdmin();
    $user = User::factory()->create(['income' => 0]);
    $withdrawal = ppayprosWithdrawalRecord(
        $user,
        'processing',
        'ppaypros',
        'WD00000000000000000002'
    );
    $providerData = [
        'mchOrderNo' => $withdrawal->provider_order_id,
        'amount' => 540000,
        'transferId' => 'TRF-PAID-456',
        'state' => 2,
    ];
    Http::fake([
        'https://pay.ppaypros.com/api/payout/query' => Http::response(
            signedPpayprosWithdrawalResponse($providerData)
        ),
    ]);

    $this->actingAs($admin, 'admin')
        ->post(route('admin.withdraw.ppaypros.send', $withdrawal->id), [
            'reason' => 'Vérification de test',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($withdrawal->fresh()->status)->toBe('approved')
        ->and($withdrawal->fresh()->provider_status)->toBe('paid')
        ->and($withdrawal->fresh()->provider_transfer_id)->toBe('TRF-PAID-456')
        ->and($withdrawal->fresh()->trx)->toBe('TRF-PAID-456');
});

test('manual rejection restores the held amount to the account balance', function () {
    $admin = ppayprosWithdrawalAdmin();
    $user = User::factory()->create(['balance' => 0, 'income' => 0]);
    $withdrawal = ppayprosWithdrawalRecord($user, 'pending', null);

    $this->actingAs($admin, 'admin')
        ->post(route('withdraw.status.change', $withdrawal->id), [
            'status' => 'rejected',
            'note' => 'Refus manuel de test',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($withdrawal->fresh()->status)->toBe('rejected')
        ->and((float) $user->fresh()->balance)->toBe(10.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->where('reason', 'withdraw_refund')->count())->toBe(1);
});

test('a failed PPayPros payout restores the held amount to the account balance', function () {
    $user = User::factory()->create(['balance' => 0, 'income' => 0]);
    $withdrawal = ppayprosWithdrawalRecord(
        $user,
        'processing',
        'ppaypros',
        'WD00000000000000000003'
    );

    app(\App\Services\Ppaypros\PpayprosWithdrawalStatusService::class)->apply(
        $withdrawal->id,
        'TG',
        [
            'mchOrderNo' => $withdrawal->provider_order_id,
            'amount' => 540000,
            'state' => 3,
            'failReason' => 'Beneficiary account was rejected',
        ]
    );

    expect($withdrawal->fresh()->status)->toBe('rejected')
        ->and($withdrawal->fresh()->provider_error)->toBe('Beneficiary account was rejected')
        ->and((float) $user->fresh()->balance)->toBe(10.0)
        ->and((float) $user->fresh()->income)->toBe(0.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->where('reason', 'withdraw_refund')->count())->toBe(1);
});
