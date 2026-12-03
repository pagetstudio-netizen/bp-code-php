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
    $deposit->amount = '3000.00';
    $deposit->final_amount = 3000;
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
        'is_promoter' => true,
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
        ->assertSee('admin-promoter-badge">Promoteur</span>', false)
        ->assertSee('Vérifier PPayPros')
        ->assertSee('Valider manuellement')
        ->assertSee('Annuler');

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

test('admin deposit cards never display generic success messages as failure reasons', function (string $message) {
    $admin = ppayprosDepositAdmin();
    $user = User::factory()->create();
    $deposit = pendingPpayprosDeposit($user);
    $deposit->provider_error = $message;
    $deposit->save();

    $this->actingAs($admin, 'admin')
        ->get(route('admin.payment.pending'))
        ->assertOk()
        ->assertSee('Aucun détail supplémentaire n’a été renvoyé par le fournisseur.')
        ->assertDontSee('SUCCESS')
        ->assertDontSee('&lt;b&gt;');
})->with(['SUCCESS', '<b>SUCCESS</b>', '  success  ']);

test('customer can start a Togo mobile payment without exposing the provider name', function () {
    configurePpayprosDepositTest();
    $user = User::factory()->create([
        'name' => 'Test Payer',
        'email' => 'payer@example.test',
        'phone' => '90123456',
        'phone_code' => '+228',
        'realname' => 'Test Payer',
    ]);

    Http::fake([
        'https://pay.ppaypros.com/api/pay/pay' => function (HttpRequest $request) {
            $data = [
                'mchOrderNo' => $request['mchOrderNo'],
                'payOrderId' => 'P202611270000999999',
                'payData' => 'https://checkout.example.test/pay/123',
                'payDataType' => 'payUrl',
                'orderState' => 1,
            ];

            return Http::response([
                'code' => 0,
                'data' => $data,
                'sign' => PpayprosClient::signature($data, 'test-private-key'),
            ]);
        },
    ]);

    $this->actingAs($user)
        ->get(route('user.recharge'))
        ->assertOk()
        ->assertSee('Paiement mobile')
        ->assertDontSee('PPayPros');

    $this->actingAs($user)
        ->post(route('ppaypros.payment.initiate'), [
            'country' => 'TG',
            'amount' => 3000,
        ])
        ->assertRedirect('https://checkout.example.test/pay/123');

    $deposit = Deposit::query()->where('user_id', $user->id)->firstOrFail();
    expect($deposit->status)->toBe('pending')
        ->and($deposit->provider_status)->toBe('pending')
        ->and($deposit->method_name)->toBe('Paiement mobile - Togo')
        ->and($deposit->provider)->toBe('ppaypros');
});

test('customers can initiate mobile payments for their registered BJ CI and CM countries', function () {
    $countries = [
        'BJ' => ['phone_code' => '+229', 'phone' => '0191234567', 'way_code' => '850'],
        'CI' => ['phone_code' => '+225', 'phone' => '0701234567', 'way_code' => '837'],
        'CM' => ['phone_code' => '+237', 'phone' => '691234567', 'way_code' => '890'],
    ];

    foreach ($countries as $countryCode => $details) {
        $countryConfig = config('ppaypros.countries.' . $countryCode);
        $countryConfig['mch_no'] = 'test-merchant-' . $countryCode;
        $countryConfig['app_id'] = 'test-app-' . $countryCode;
        $countryConfig['private_key'] = 'test-private-key';
        config(['ppaypros.countries.' . $countryCode => $countryConfig]);
    }

    Http::fake([
        'https://pay.ppaypros.com/api/pay/pay' => function (HttpRequest $request) {
            $data = [
                'mchOrderNo' => $request['mchOrderNo'],
                'payOrderId' => $request['mchOrderNo'],
                'payData' => 'https://checkout.example.test/' . $request['wayCode'],
                'payDataType' => 'payUrl',
                'orderState' => 1,
            ];

            return Http::response([
                'code' => 0,
                'data' => $data,
                'sign' => PpayprosClient::signature($data, 'test-private-key'),
            ]);
        },
    ]);

    foreach ($countries as $countryCode => $details) {
        $user = User::factory()->create([
            'name' => 'Test Payer ' . $countryCode,
            'email' => strtolower($countryCode) . '-payer@example.test',
            'phone' => $details['phone'],
            'phone_code' => $details['phone_code'],
            'realname' => 'Test Payer',
        ]);

        $rechargePage = $this->actingAs($user)
            ->get(route('user.recharge'))
            ->assertOk();
        preg_match_all(
            '/<input\b(?=[^>]*name="payment_method")(?=[^>]*value="ppaypros:([A-Z]{2})")[^>]*>/s',
            $rechargePage->getContent(),
            $radioMatches,
            PREG_SET_ORDER
        );
        $accountRadio = array_values(array_filter(
            $radioMatches,
            fn (array $match) => $match[1] === $countryCode
        ))[0] ?? null;
        expect($accountRadio)->not->toBeNull()
            ->and(str_contains($accountRadio[0], 'checked'))->toBeFalse()
            ->and(str_contains($accountRadio[0], 'disabled'))->toBeFalse();

        foreach ($radioMatches as $radioMatch) {
            expect(str_contains($radioMatch[0], 'checked'))->toBeFalse()
                ->and(str_contains($radioMatch[0], 'disabled'))->toBeFalse();
        }

        $this->actingAs($user)
            ->post(route('ppaypros.payment.initiate'), [
                'country' => $countryCode,
                'amount' => 3000,
                'extParam' => '0999999999',
            ])
            ->assertRedirect('https://checkout.example.test/' . $details['way_code']);

        Http::assertSent(function (HttpRequest $request) use ($countryCode, $details) {
            $parameters = $request->data();

            return $request->url() === 'https://pay.ppaypros.com/api/pay/pay'
                && $parameters['mchNo'] === 'test-merchant-' . $countryCode
                && $parameters['appId'] === 'test-app-' . $countryCode
                && $parameters['wayCode'] === $details['way_code']
                && $parameters['customerPhone'] === $details['phone']
                && $parameters['amount'] === 300000
                && ($countryCode === 'CI'
                    ? ($parameters['extParam'] ?? null) === $details['phone']
                    : !array_key_exists('extParam', $parameters))
                && PpayprosClient::verifySignature($parameters, 'test-private-key');
        });

        expect(Deposit::query()->where('user_id', $user->id)->value('provider_country'))->toBe($countryCode);
    }
});

test('selecting a payment country different from the account country shows the existing mismatch message', function () {
    $user = User::factory()->create([
        'phone' => '0191234567',
        'phone_code' => '+229',
    ]);

    $this->actingAs($user)
        ->from(route('user.recharge'))
        ->post(route('ppaypros.payment.initiate'), [
            'country' => 'CI',
            'amount' => 3000,
        ])
        ->assertRedirect(route('user.recharge'))
        ->assertSessionHas('error', 'Choisissez le canal correspondant au pays de votre compte.');

    expect(Deposit::query()->where('user_id', $user->id)->count())->toBe(0);
});

test('customer can retry PPayPros payment without hitting the old three-attempt limit', function () {
    configurePpayprosDepositTest();
    $user = User::factory()->create([
        'name' => 'Test Payer',
        'email' => 'payer@example.test',
        'phone' => '90123456',
        'phone_code' => '+228',
        'realname' => 'Test Payer',
    ]);

    Http::fake([
        'https://pay.ppaypros.com/api/pay/pay' => function (HttpRequest $request) {
            $data = [
                'mchOrderNo' => $request['mchOrderNo'],
                'payOrderId' => $request['mchOrderNo'],
                'payData' => 'https://checkout.example.test/pay/123',
                'payDataType' => 'payUrl',
                'orderState' => 1,
            ];

            return Http::response([
                'code' => 0,
                'data' => $data,
                'sign' => PpayprosClient::signature($data, 'test-private-key'),
            ]);
        },
    ]);

    for ($attempt = 0; $attempt < 4; $attempt++) {
        $response = $this->actingAs($user)->post(route('ppaypros.payment.initiate'), [
            'country' => 'TG',
            'amount' => 3000,
        ]);
        $response->assertRedirect('https://checkout.example.test/pay/123');
    }

    expect(Deposit::query()->where('user_id', $user->id)->count())->toBe(4);
});

test('failed payment initiation keeps the real API reason visible to administrators', function () {
    configurePpayprosDepositTest();
    $admin = ppayprosDepositAdmin();
    $user = User::factory()->create([
        'name' => 'Test Payer',
        'email' => 'payer@example.test',
        'phone' => '90123456',
        'phone_code' => '+228',
        'realname' => 'Test Payer',
    ]);
    Http::fake([
        'https://pay.ppaypros.com/api/pay/pay' => Http::response([
            'code' => 1004,
            'msg' => 'The payer account is not eligible',
        ]),
    ]);

    $this->actingAs($user)
        ->post(route('ppaypros.payment.initiate'), [
            'country' => 'TG',
            'amount' => 3000,
        ])
        ->assertRedirect(route('user.recharge'));

    $deposit = Deposit::query()->where('user_id', $user->id)->firstOrFail();
    expect($deposit->provider_error)->toBe('Code API 1004 : The payer account is not eligible');

    $this->actingAs($admin, 'admin')
        ->get(route('admin.payment.pending'))
        ->assertOk()
        ->assertSee('Motif réel de l’erreur API')
        ->assertSee('The payer account is not eligible');
});

test('failed payment initiation ignores a generic success message and marks the deposit failed', function () {
    configurePpayprosDepositTest();
    $user = User::factory()->create([
        'name' => 'Test Payer',
        'email' => 'payer@example.test',
        'phone' => '90123456',
        'phone_code' => '+228',
        'realname' => 'Test Payer',
    ]);
    Http::fake([
        'https://pay.ppaypros.com/api/pay/pay' => function (HttpRequest $request) {
            $data = [
                'mchOrderNo' => $request['mchOrderNo'],
                'payOrderId' => 'P202612030000000001',
                'orderState' => 3,
            ];

            return Http::response([
                'code' => 0,
                'msg' => 'SUCCESS',
                'data' => $data,
                'sign' => PpayprosClient::signature($data, 'test-private-key'),
            ]);
        },
    ]);

    $this->actingAs($user)
        ->post(route('ppaypros.payment.initiate'), [
            'country' => 'TG',
            'amount' => 3000,
        ])
        ->assertRedirect(route('user.recharge'))
        ->assertSessionHas('error', 'Le fournisseur a signalé un échec et n’a pas créé de lien de paiement. Aucun paiement n’a été confirmé.');

    $deposit = Deposit::query()->where('user_id', $user->id)->firstOrFail();
    expect($deposit->status)->toBe('failed')
        ->and($deposit->provider_status)->toBe('failed')
        ->and($deposit->provider_error)->toBe('Le fournisseur a signalé un échec sans motif exploitable.');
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
        ->and((float) $user->fresh()->balance)->toBe(3000.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->where('reason', 'payment_approved')->count())->toBe(1);

    Http::assertSent(fn (HttpRequest $request) => str_ends_with($request->url(), '/api/pay/query')
        && $request['mchOrderNo'] === $deposit->provider_order_id);
});

test('admin can check a timed-out PPayPros deposit and credit it if the provider confirms payment', function () {
    configurePpayprosDepositTest();
    $admin = ppayprosDepositAdmin();
    $user = User::factory()->create(['balance' => 0]);
    $deposit = pendingPpayprosDeposit($user);
    $deposit->status = 'failed';
    $deposit->save();

    $providerData = [
        'mchOrderNo' => $deposit->provider_order_id,
        'payOrderId' => 'P202611270000123458',
        'amount' => 300000,
        'state' => 2,
    ];
    Http::fake([
        'https://pay.ppaypros.com/api/pay/query' => Http::response([
            'code' => 0,
            'data' => $providerData,
            'sign' => PpayprosClient::signature($providerData, 'test-private-key'),
        ]),
    ]);

    $this->actingAs($admin, 'admin')
        ->get(route('admin.payment.rejected'))
        ->assertOk()
        ->assertSee('Échoué')
        ->assertSee('Vérifier PPayPros');

    $this->actingAs($admin, 'admin')
        ->post(route('admin.payment.ppaypros.check', $deposit->id))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($deposit->fresh()->status)->toBe('approved')
        ->and($deposit->fresh()->provider_status)->toBe('paid')
        ->and((float) $user->fresh()->balance)->toBe(3000.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->where('reason', 'payment_approved')->count())->toBe(1);
});

test('provider-confirmed failed deposits stay failed and are not credited', function () {
    configurePpayprosDepositTest();
    $admin = ppayprosDepositAdmin();
    $user = User::factory()->create(['balance' => 0]);
    $deposit = pendingPpayprosDeposit($user);
    $deposit->status = 'failed';
    $deposit->save();

    $providerData = [
        'mchOrderNo' => $deposit->provider_order_id,
        'payOrderId' => 'P202611270000123459',
        'amount' => 300000,
        'state' => 3,
    ];
    Http::fake([
        'https://pay.ppaypros.com/api/pay/query' => Http::response([
            'code' => 0,
            'data' => $providerData,
            'sign' => PpayprosClient::signature($providerData, 'test-private-key'),
        ]),
    ]);

    $this->actingAs($admin, 'admin')
        ->post(route('admin.payment.ppaypros.check', $deposit->id))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($deposit->fresh()->status)->toBe('failed')
        ->and($deposit->fresh()->provider_status)->toBe('failed')
        ->and($deposit->fresh()->provider_error)->toBe('Le fournisseur a signalé un échec sans motif exploitable.')
        ->and((float) $user->fresh()->balance)->toBe(0.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->count())->toBe(0);

    $this->actingAs($admin, 'admin')
        ->get(route('admin.payment.rejected'))
        ->assertOk()
        ->assertSee('Le fournisseur a rejeté le dépôt; les actions manuelles sont désactivées.')
        ->assertDontSee('Valider manuellement')
        ->assertDontSee('Annuler')
        ->assertDontSee('Vérifier PPayPros');

    $this->post(route('payment.status.change.approved', $deposit->id), [
        'reason' => 'Validation interdite après rejet fournisseur',
    ])->assertRedirect()->assertSessionHas('error');
    $this->post(route('payment.status.change.rejected', $deposit->id), [
        'reason' => 'Annulation après rejet fournisseur',
    ])->assertRedirect()->assertSessionHas('error');

    expect((float) $user->fresh()->balance)->toBe(0.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->count())->toBe(0);
});

test('timed-out deposits remain uncredited while the provider still processes them', function () {
    configurePpayprosDepositTest();
    $admin = ppayprosDepositAdmin();
    $user = User::factory()->create(['balance' => 0]);
    $deposit = pendingPpayprosDeposit($user);
    $deposit->status = 'failed';
    $deposit->save();

    $providerData = [
        'mchOrderNo' => $deposit->provider_order_id,
        'payOrderId' => 'P202611270000123460',
        'amount' => 300000,
        'state' => 1,
    ];
    Http::fake([
        'https://pay.ppaypros.com/api/pay/query' => Http::response([
            'code' => 0,
            'data' => $providerData,
            'sign' => PpayprosClient::signature($providerData, 'test-private-key'),
        ]),
    ]);

    $this->actingAs($admin, 'admin')
        ->post(route('admin.payment.ppaypros.check', $deposit->id))
        ->assertRedirect()
        ->assertSessionHas('success', 'Le statut PPayPros a été actualisé : le paiement est toujours en cours.');

    expect($deposit->fresh()->status)->toBe('failed')
        ->and($deposit->fresh()->provider_status)->toBe('processing')
        ->and((float) $user->fresh()->balance)->toBe(0.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->count())->toBe(0);

    $this->actingAs($admin, 'admin')
        ->get(route('admin.payment.rejected'))
        ->assertOk()
        ->assertSee('Vérifier PPayPros')
        ->assertSee('Valider manuellement')
        ->assertSee('Annuler');
});

test('admin can manually approve a failed non-provider deposit after review', function () {
    $admin = ppayprosDepositAdmin();
    $user = User::factory()->create(['balance' => 0]);
    $deposit = new Deposit();
    $deposit->user_id = $user->id;
    $deposit->method_name = 'Dépôt manuel';
    $deposit->method_number = '90123456';
    $deposit->order_id = 'MANUAL-FAILED-' . uniqid();
    $deposit->transaction_id = $deposit->order_id;
    $deposit->number = '90123456';
    $deposit->amount = '3000.00';
    $deposit->final_amount = 3000;
    $deposit->date = now()->format('d-m-Y H:i:s');
    $deposit->status = 'failed';
    $deposit->save();

    $this->actingAs($admin, 'admin')
        ->post(route('payment.status.change.approved', $deposit->id), [
            'reason' => 'Paiement vérifié manuellement',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($deposit->fresh()->status)->toBe('approved')
        ->and((float) $user->fresh()->balance)->toBe(3000.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->where('reason', 'payment_approved')->count())->toBe(1);
});

test('admin can manually approve a PPayPros deposit while the provider is still processing', function () {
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
            'reason' => 'Paiement contrôlé par l’administrateur',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($deposit->fresh()->status)->toBe('approved')
        ->and($deposit->fresh()->provider_status)->toBe('processing')
        ->and((float) $user->fresh()->balance)->toBe(3000.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->where('reason', 'payment_approved')->count())->toBe(1);

    $this->actingAs($admin, 'admin')
        ->post(route('payment.status.change.approved', $deposit->id), [
            'reason' => 'Nouvelle tentative',
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect((float) $user->fresh()->balance)->toBe(3000.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->where('reason', 'payment_approved')->count())->toBe(1);
});

test('admin can cancel a PPayPros deposit while the provider status is nonterminal', function () {
    $admin = ppayprosDepositAdmin();
    $user = User::factory()->create(['balance' => 0]);
    $deposit = pendingPpayprosDeposit($user);

    $this->actingAs($admin, 'admin')
        ->post(route('payment.status.change.rejected', $deposit->id), [
            'reason' => 'Annulation après contrôle manuel',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($deposit->fresh()->status)->toBe('rejected')
        ->and($deposit->fresh()->feedback)->toBe('Annulation après contrôle manuel')
        ->and((float) $user->fresh()->balance)->toBe(0.0)
        ->and(UserLedger::query()->where('user_id', $user->id)->count())->toBe(0);
});
