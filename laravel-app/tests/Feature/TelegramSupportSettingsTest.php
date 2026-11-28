<?php

use App\Models\Admin;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('administrator configures Telegram support and channel links shown on the customer page', function () {
    $admin = Admin::create([
        'name' => 'Telegram Settings Administrator',
        'email' => 'telegram-settings@example.invalid',
        'password' => Hash::make('SafeTelegramSettings123'),
        'type' => 'admin',
        'access_level' => 'super_admin',
        'is_active' => true,
    ]);

    $setting = new Setting();
    $setting->logo = 'logo.png';
    $setting->favicon = 'favicon.png';
    $setting->site_name = 'Test';
    $setting->site_title = 'Test';
    $setting->save();

    $supportUrl = 'https://t.me/CustomerSupportExample';
    $channelUrl = 'https://t.me/PlatformNewsExample';

    $this->actingAs($admin, 'admin')
        ->post(route('admin.setting.insert'), [
            'withdraw_charge' => 0,
            'minimum_withdraw' => 0,
            'maximum_withdraw' => 0,
            'w_time_status' => 'inactive',
            'withdrawal_start_time' => '11:00',
            'withdrawal_end_time' => '17:00',
            'withdrawal_daily_limit' => 1,
            'checkin' => 0,
            'registration_bonus' => 800,
            'team_commission1' => 30,
            'team_commission2' => 3,
            'team_commission3' => 2,
            'total_member_register_reword_amount' => 0,
            'total_member_register_reword' => 0,
            'minimum_recharge' => 0,
            'maximum_recharge' => 0,
            'telegram' => $supportUrl,
            'channel' => $channelUrl,
        ])
        ->assertRedirect(route('admin.setting.index'));

    expect($setting->fresh()->telegram)->toBe($supportUrl)
        ->and($setting->fresh()->channel)->toBe($channelUrl);

    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->get(route('service'))
        ->assertOk()
        ->assertSee('href="' . $channelUrl . '"', false)
        ->assertSee('href="' . $supportUrl . '"', false)
        ->assertDontSee('https://t.me/JayDinTech');

    $this->actingAs($customer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Dernière actualité de la plateforme')
        ->assertSee('Bienvenue sur notre plateforme')
        ->assertSee('href="' . $channelUrl . '"', false)
        ->assertDontSee('href="' . $supportUrl . '"', false)
        ->assertSee('/public/site/img/user/telegram.png', false)
        ->assertSee('Rejoindre la chaîne Telegram')
        ->assertSee('class="home-announcement__close"', false)
        ->assertSee('class="home-announcement-open"', false)
        ->assertSee("document.body.classList.remove('home-announcement-open')", false)
        ->assertDontSee('https://t.me/JayDinTech');

    $this->actingAs($admin, 'admin')
        ->get(route('admin.setting.index'))
        ->assertOk()
        ->assertSee('Lien du support Telegram')
        ->assertSee('Lien de la chaîne Telegram')
        ->assertSee('type="url"', false);
});

test('unconfigured Telegram links are not replaced by a hard-coded address', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('service'))
        ->assertOk()
        ->assertDontSee('https://t.me/JayDinTech')
        ->assertDontSee('id="service"');

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Dernière actualité de la plateforme')
        ->assertSee('home-announcement__telegram--disabled', false)
        ->assertDontSee('href="' . route('service') . '"', false)
        ->assertDontSee('https://t.me/JayDinTech');
});

test('home Telegram button never uses the support link instead of the channel', function () {
    $setting = new Setting();
    $setting->logo = 'logo.png';
    $setting->favicon = 'favicon.png';
    $setting->site_name = 'Test';
    $setting->site_title = 'Test';
    $setting->telegram = 'https://t.me/CustomerSupportExample';
    $setting->save();

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('href="https://t.me/CustomerSupportExample"', false)
        ->assertSee('Rejoindre la chaîne Telegram')
        ->assertSee('home-announcement__telegram--disabled', false)
        ->assertSee('class="home-announcement__close"', false);
});
