<?php

use App\Models\Admin;
use App\Models\Deposit;
use App\Models\User;
use App\Models\UserLedger;
use App\Services\Ppaypros\PpayprosClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function ppayprosDepositAdmin(): Admin
{
    return Admin::create([
        'name' => 'Deposit Administrator',
        'email' => 'ppay-deposits-admin@example.invalid',
        'password' => Hash::make('SafeDepositPassword123'),
        'type' => 'admin',
        'access_level' => 'super_admin',
        'is_active' => true,
    ]);
}

function pendingPpayprosDeposit(User $user): Deposit
{
    $reference = 'PPIN-TEST-' . uniqid();
    $deposit = new Deposit();
    $deposit->user_id = $user->id;
    $deposit->method_name = 'PPayPros - Togo';
    $deposit->method_number = '90123456';
    $deposit->order_id = $reference;
    $deposit->transaction_id = $reference;
    $deposit->number = '90123456';
    $deposit->amount = '5.00';
    $deposit->final_amount = 5;
    $deposit->date = now()->format('d-m-Y H:i:s');
    $deposit->status = 'pending';
    $deposit->provider = 'ppaypros';
    $deposit->provider_country = 'TG';
    $deposit->provider_amount_minor = 300000;
    $deposit->provider_order_id = $reference;
    $deposit->provider_status = 'processing';
    $deposit->save();

    return $deposit;
}

function configurePpayprosDepositTest(): void
{
    config([
        'ppaypros.countries.TG.mch_no' => 'test-merchant',
        'ppaypros.countries.TG.app_id' => 'test-app',
        'ppaypros.countries.TG.private_key' => 'test-private-key',
    ]);
}

test('admin deposit cards show searchable PPayPros references', function () {
    $admin = ppayprosDepositAdmin();
    $user = User::factory()->create([
        'name' => 'Test Payer',
        'phone' => '90123456',
        'phone_code' => '+228',
    ]);
    $deposit = pendingPpayprosDeposit($user);
    $deposit->transaction_id = 'P202611270000123456';
    $deposit->save();

    $response = $this->actingAs($admin, 'admin')
        ->get(route('admin.payment.pending'));

    $response->assertOk()
        ->assertSee('Rechercher par nom, numéro, référence')
        ->assertSee('Référence marchand PPayPros')
        ->assertSee('Numéro de commande PPayPros')
        ->assertSee($deposit->provider_order_id)
        ->assertSee($deposit->transaction_id)
        ->assertSee('Vérifier PPayPros');

    $this->actingAs($admin, 'admin')
        ->get(route('admin.payment.pending', ['search' => $deposit->provider_order_id]))
        ->assertOk()
        ->assertSee($deposit->provider_order_id);

    $this->actingAs($admin, 'admin')
        ->get(route('admin.payment.all'))
        ->assertOk()
        ->assertSee($deposit->provider_order_id)
        ->assertSee('Tous');
});

test('admin can query a pending PPayPros deposit and credit it only after provider confirmation', function () {
    configurePpayprosDepositTest();
    $admin = ppayprosDepositAdmin();
    $user = User::factory()->create(['balance' => 0]);
    $deposit = pendingPpayprosDeposit($user);

    $providerData = [
        'mchOrderNo' => $deposit->provider_order_id,
        'payOrderId' => 'P202611270000123456',
        'amount' => 300000,
        'state' => 2,
    ];
    $responseSignature = PpayprosClient::signature($providerData, 'test-private-key');
    Http::fake([
        'https://pay.ppaypros.com/api/pay/query' => Http::response([
            'code' => 0,
            'data' => $providerData,
            'sign' => $responseSignature,
        ]),
    ]);

    $checkResponse = $this->actingAs($admin, 'admin')
        ->post(route('admin.payment.ppaypros.check', $deposit->id));
    $checkResponse->assertRedirect()->assertSessionHas('success');

    expect($deposit->fresh()->status)->toBe('approved')
        ->and($deposit->fresh()->provider_status)->toBe('paid')
        ->and($deposit->fresh()->transaction_id)->toBe('P202611270000123456')
        ->and((float) $user->fresh()->balance)->toBe(5.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->where('reason', 'payment_approved')->count())->toBe(1);

    Http::assertSent(fn (HttpRequest $request) => str_ends_with($request->url(), '/api/pay/query')
        && $request['mchOrderNo'] === $deposit->provider_order_id);
});

test('provider query that is still processing does not credit the account', function () {
    configurePpayprosDepositTest();
    $admin = ppayprosDepositAdmin();
    $user = User::factory()->create(['balance' => 0]);
    $deposit = pendingPpayprosDeposit($user);
    $providerData = [
        'mchOrderNo' => $deposit->provider_order_id,
        'payOrderId' => 'P202611270000123457',
        'amount' => 300000,
        'state' => 1,
    ];
    $responseSignature = PpayprosClient::signature($providerData, 'test-private-key');
    Http::fake([
        'https://pay.ppaypros.com/api/pay/query' => Http::response([
            'code' => 0,
            'data' => $providerData,
            'sign' => $responseSignature,
        ]),
    ]);

    $this->actingAs($admin, 'admin')
        ->post(route('admin.payment.ppaypros.check', $deposit->id))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($deposit->fresh()->status)->toBe('pending')
        ->and($deposit->fresh()->provider_status)->toBe('processing')
        ->and((float) $user->fresh()->balance)->toBe(0.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->count())->toBe(0);

    $this->actingAs($admin, 'admin')
        ->post(route('payment.status.change.approved', $deposit->id), [
            'reason' => 'Tentative de validation manuelle',
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($deposit->fresh()->status)->toBe('pending')
        ->and((float) $user->fresh()->balance)->toBe(0.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->count())->toBe(0);
});
