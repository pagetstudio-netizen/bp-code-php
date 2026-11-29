<?php

use App\Models\Bonus;
use App\Models\BonusLedger;
use App\Models\User;
use App\Models\UserLedger;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createSpinGiftCodeFixture(array $overrides = []): Bonus
{
    $attributes = array_merge([
        'bonus_name' => 'Code de roue',
        'counter' => 0,
        'set_service_counter' => 3,
        'code' => 'WHEEL-GIFT',
        'amount' => 0,
        'status' => 'active',
        'expiry_duration_minutes' => 60,
        'expires_at' => now()->addHour(),
    ], $overrides);

    $bonus = new Bonus();
    foreach ($attributes as $key => $value) {
        $bonus->{$key} = $value;
    }
    $bonus->save();

    return $bonus;
}

function recordSpinGiftCodeUse(Bonus $bonus, User $user, int $amount = 50): BonusLedger
{
    $ledger = new BonusLedger();
    $ledger->user_id = $user->id;
    $ledger->bonus_id = $bonus->id;
    $ledger->bonus_code = $bonus->code;
    $ledger->amount = $amount;
    $ledger->date = now();
    $ledger->save();

    return $ledger;
}

test('game validates the exact active gift code before starting the wheel', function () {
    $user = User::factory()->create();
    createSpinGiftCodeFixture(['code' => 'OTHER-CODE']);
    createSpinGiftCodeFixture(['code' => 'VALID-CODE']);
    createSpinGiftCodeFixture(['code' => 'INACTIVE-CODE', 'status' => 'inactive']);

    $this->actingAs($user)
        ->post(route('user.spin.codechecker'), ['bonus_code' => 'VALID-CODE'])
        ->assertOk()
        ->assertJsonPath('status', true);

    $this->actingAs($user)
        ->post(route('user.spin.codechecker'), ['bonus_code' => 'UNKNOWN-CODE'])
        ->assertOk()
        ->assertJsonPath('status', false);

    $this->actingAs($user)
        ->post(route('user.spin.codechecker'), ['bonus_code' => 'INACTIVE-CODE'])
        ->assertOk()
        ->assertJsonPath('status', false);
});

test('expired and exhausted gift codes are refused before the wheel spins', function () {
    $user = User::factory()->create();
    createSpinGiftCodeFixture([
        'code' => 'EXPIRED-CODE',
        'expires_at' => now()->subMinute(),
    ]);

    $exhausted = createSpinGiftCodeFixture([
        'code' => 'EXHAUSTED-CODE',
        'set_service_counter' => 1,
    ]);
    recordSpinGiftCodeUse($exhausted, User::factory()->create());

    $this->actingAs($user)
        ->post(route('user.spin.codechecker'), ['bonus_code' => 'EXPIRED-CODE'])
        ->assertOk()
        ->assertJsonPath('status', false)
        ->assertJsonPath('message', 'This gift code has expired.');

    $this->actingAs($user)
        ->post(route('user.spin.codechecker'), ['bonus_code' => 'EXHAUSTED-CODE'])
        ->assertOk()
        ->assertJsonPath('status', false)
        ->assertJsonPath('message', 'This gift code has reached its user limit.');
});

test('server awards a random FCFA prize and ignores the client amount', function () {
    $user = User::factory()->create(['balance' => 100]);
    $bonus = createSpinGiftCodeFixture([
        'code' => 'RANDOM-PRIZE',
        'set_service_counter' => 1,
    ]);

    $this->actingAs($user)
        ->post(route('user.spin.codechecker'), ['bonus_code' => $bonus->code])
        ->assertOk()
        ->assertJsonPath('status', true);

    $response = $this->post(route('user.spin.amount.submit'), [
        'bonus_code' => $bonus->code,
        'amount' => 999999,
    ])->assertOk()->assertJsonPath('status', true);

    $prize = (int) $response->json('amount');
    expect($prize)->toBeGreaterThanOrEqual(20)
        ->toBeLessThanOrEqual(200)
        ->and((float) $user->fresh()->balance)->toBe(100.0 + $prize)
        ->and((int) $bonus->fresh()->counter)->toBe(1)
        ->and((int) BonusLedger::query()->where('bonus_id', $bonus->id)->where('user_id', $user->id)->value('amount'))->toBe($prize)
        ->and((int) UserLedger::query()->where('user_id', $user->id)->where('reason', 'spin')->value('credit'))->toBe($prize);

    $this->post(route('user.spin.codechecker'), ['bonus_code' => $bonus->code])
        ->assertOk()
        ->assertJsonPath('status', false)
        ->assertJsonPath('message', 'You have already used this gift code.');

    $this->post(route('user.spin.amount.submit'), [
        'bonus_code' => $bonus->code,
        'amount' => 200,
    ])->assertOk()
        ->assertJsonPath('status', false)
        ->assertJsonPath('message', 'Verify a valid gift code before spinning.');

    expect((float) $user->fresh()->balance)->toBe(100.0 + $prize)
        ->and(BonusLedger::query()->where('bonus_id', $bonus->id)->where('user_id', $user->id)->count())->toBe(1);
});

test('final prize endpoint refuses a code that was not checked first', function () {
    $user = User::factory()->create(['balance' => 25]);
    $bonus = createSpinGiftCodeFixture(['code' => 'CHECK-FIRST']);

    $this->actingAs($user)
        ->post(route('user.spin.amount.submit'), ['bonus_code' => $bonus->code])
        ->assertOk()
        ->assertJsonPath('status', false)
        ->assertJsonPath('message', 'Verify a valid gift code before spinning.');

    expect((float) $user->fresh()->balance)->toBe(25.0)
        ->and(BonusLedger::query()->where('bonus_id', $bonus->id)->count())->toBe(0)
        ->and(UserLedger::query()->where('user_id', $user->id)->where('reason', 'spin')->count())->toBe(0);
});

test('final prize endpoint rechecks expiry after the code was validated', function () {
    $user = User::factory()->create(['balance' => 50]);
    $startedAt = now();
    Carbon::setTestNow($startedAt);
    try {
        $bonus = createSpinGiftCodeFixture([
            'code' => 'EXPIRES-DURING-SPIN',
            'expires_at' => $startedAt->copy()->addMinute(),
        ]);

        $this->actingAs($user)
            ->post(route('user.spin.codechecker'), ['bonus_code' => $bonus->code])
            ->assertOk()
            ->assertJsonPath('status', true);

        Carbon::setTestNow($startedAt->copy()->addMinutes(2));
        $this->post(route('user.spin.amount.submit'), ['bonus_code' => $bonus->code])
            ->assertOk()
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'This gift code has expired.');

        expect((float) $user->fresh()->balance)->toBe(50.0)
            ->and(BonusLedger::query()->where('bonus_id', $bonus->id)->count())->toBe(0);
    } finally {
        Carbon::setTestNow();
    }
});

test('game shows the random prize range without submitting a client prize', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('spin'))
        ->assertOk()
        ->assertSee('/public/public/site/layui/layui.js', false)
        ->assertSee('function showSpinMessage', false)
        ->assertSee('20 to 200 FCFA')
        ->assertDontSee('"xp"')
        ->assertDontSee('amount: amount');
});
