<?php

use App\Http\Controllers\admin\AdminController;
use App\Http\Controllers\admin\AdminConsoleController;
use App\Http\Controllers\admin\AdminCatalogController;
use App\Http\Controllers\admin\AdminSecurityController;
use App\Http\Controllers\admin\AdminPpayprosFundsController;
use App\Http\Controllers\admin\BonusController;
use App\Http\Controllers\admin\FundController;
use App\Http\Controllers\admin\HiruSliderController;
use App\Http\Controllers\admin\IconController;
use App\Http\Controllers\admin\ManageUserController;
use App\Http\Controllers\admin\ManageWithdrawController;
use App\Http\Controllers\admin\PpayprosWithdrawalController;
use App\Http\Controllers\admin\NoticeController;
use App\Http\Controllers\admin\PackageController;
use App\Http\Controllers\admin\PaymentMethodController;
use App\Http\Controllers\admin\PpayprosDepositController;
use App\Http\Controllers\admin\RebateController;
use App\Http\Controllers\user\OnepayController;
use App\Http\Controllers\user\PpayprosPaymentController;
use App\Http\Controllers\PpayprosWebhookController;
use App\Http\Controllers\admin\SettingController;
use App\Http\Controllers\admin\TaskController;
use App\Http\Controllers\admin\VipSliderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\user\MiningController;
use App\Http\Controllers\user\PurchaseController;
use App\Http\Controllers\user\SpinController;
use App\Http\Controllers\user\BankAccountController;
use App\Http\Controllers\user\TeamController;
use App\Http\Controllers\user\UserController;
use App\Http\Controllers\user\UserFundInvestController;
use App\Http\Controllers\user\WithdrawController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware('throttle:limit-check')->group(function (){

    Route::prefix(config('admin.route', 'admin'))->group(function () {
        Route::get('/', function () {
            return redirect()->route('admin.login');
        });
        Route::get('login', [AdminController::class, 'login'])->name('admin.login');
        Route::post('login', [AdminController::class, 'login_submit'])->middleware('throttle:6,1')->name('admin.login-submit');
    });

    Route::prefix(config('admin.route', 'admin'))->middleware(['admin', 'admin.audit'])->group(function () {
        Route::post('logout', [AdminController::class, 'logout'])->name('admin.logout');
        Route::get('dashboard', [AdminConsoleController::class, 'dashboard'])->name('admin.dashboard');
        Route::get('console', [AdminConsoleController::class, 'dashboard'])->name('admin.console.dashboard');

        // Admin console: real database views and controlled administrative actions.
        Route::get('console/users', [AdminConsoleController::class, 'users'])->name('admin.console.users.index');
        Route::get('console/users/{user}', [AdminConsoleController::class, 'user'])->whereNumber('user')->name('admin.console.users.show');
        Route::delete('console/users/{user}', [AdminConsoleController::class, 'deleteUser'])->whereNumber('user')->name('admin.console.users.delete');
        Route::get('console/users/{user}/team', [AdminConsoleController::class, 'userTeam'])->whereNumber('user')->name('admin.console.users.team');
        Route::post('console/users/{user}/status', [AdminConsoleController::class, 'updateUserStatus'])->whereNumber('user')->name('admin.console.users.status');
        Route::post('console/users/{user}/country', [AdminConsoleController::class, 'updateUserCountry'])->whereNumber('user')->name('admin.console.users.country');
        Route::post('console/users/{user}/balance', [AdminConsoleController::class, 'updateUserBalance'])->whereNumber('user')->name('admin.console.users.balance');
        Route::post('console/users/bulk-reward', [AdminConsoleController::class, 'bulkRewardUsers'])->name('admin.console.users.bulk-reward');
        Route::post('console/users/{user}/withdrawal-access', [AdminConsoleController::class, 'updateWithdrawalAccess'])->whereNumber('user')->name('admin.console.users.withdrawal-access');
        Route::post('console/users/{user}/withdrawal-invite', [AdminConsoleController::class, 'updateWithdrawalInviteGate'])->whereNumber('user')->name('admin.console.users.withdrawal-invite');
        Route::post('console/users/{user}/promoter', [AdminConsoleController::class, 'updatePromoter'])->whereNumber('user')->name('admin.console.users.promoter');
        Route::post('console/users/{user}/password', [AdminConsoleController::class, 'resetUserPassword'])->whereNumber('user')->name('admin.console.users.password');
        Route::post('console/users/{user}/bank', [AdminConsoleController::class, 'updateUserBank'])->whereNumber('user')->name('admin.console.users.bank');
        Route::post('console/users/{user}/gift', [AdminConsoleController::class, 'giftProduct'])->whereNumber('user')->name('admin.console.users.gift');
        Route::post('console/users/{user}/purchases/{purchase}/revoke', [AdminConsoleController::class, 'revokeGift'])->whereNumber('user')->whereNumber('purchase')->name('admin.console.users.revoke');
        Route::get('console/team', [AdminConsoleController::class, 'team'])->name('admin.console.team.index');

        Route::get('console/products', [AdminCatalogController::class, 'products'])->name('admin.console.products.index');
        Route::post('console/products', [AdminCatalogController::class, 'storeProduct'])->name('admin.console.products.store');
        Route::put('console/products/{package}', [AdminCatalogController::class, 'updateProduct'])->whereNumber('package')->name('admin.console.products.update');
        Route::put('console/products/{package}/availability', [AdminCatalogController::class, 'setProductAvailability'])->whereNumber('package')->name('admin.console.products.availability');
        Route::delete('console/products/{package}', [AdminCatalogController::class, 'deleteProduct'])->whereNumber('package')->name('admin.console.products.delete');

        Route::get('console/payments', [AdminCatalogController::class, 'paymentMethods'])->name('admin.console.payments.index');
        Route::post('console/payments', [AdminCatalogController::class, 'storePaymentMethod'])->name('admin.console.payments.store');
        Route::put('console/payments/{method}', [AdminCatalogController::class, 'updatePaymentMethod'])->whereNumber('method')->name('admin.console.payments.update');
        Route::delete('console/payments/{method}', [AdminCatalogController::class, 'deactivatePaymentMethod'])->whereNumber('method')->name('admin.console.payments.delete');

        Route::get('console/countries', [AdminCatalogController::class, 'countries'])->name('admin.console.countries.index');
        Route::put('console/countries/{country}', [AdminCatalogController::class, 'updateCountry'])->where('country', '[A-Z]{2}')->name('admin.console.countries.update');
        Route::put('console/countries/{country}/operators', [AdminCatalogController::class, 'updateCountryOperators'])->where('country', '[A-Z]{2}')->name('admin.console.countries.operators.update');

        Route::get('console/gift-codes', [AdminCatalogController::class, 'giftCodes'])->name('admin.console.gifts.index');
        Route::post('console/gift-codes', [AdminCatalogController::class, 'storeGiftCode'])->name('admin.console.gifts.store');
        Route::put('console/gift-codes/{bonus}/status', [AdminCatalogController::class, 'toggleGiftCode'])->whereNumber('bonus')->name('admin.console.gifts.toggle');

        Route::get('console/audit', [AdminSecurityController::class, 'audit'])->name('admin.console.audit.index');
        Route::get('console/admins', [AdminSecurityController::class, 'admins'])->name('admin.console.admins.index');
        Route::post('console/admins', [AdminSecurityController::class, 'storeAdmin'])->name('admin.console.admins.store');
        Route::put('console/admins/{admin}', [AdminSecurityController::class, 'updateAdmin'])->whereNumber('admin')->name('admin.console.admins.update');

        //ADMIN PROFILE
        Route::get('profile', [AdminController::class, 'profile'])->name('admin.profile');
        Route::get('change/password', [AdminController::class, 'change_password'])->name('admin.changepassword');
        Route::post('check/password', [AdminController::class, 'check_password'])->middleware('throttle:6,1')->name('admin.check.password');
        Route::post('change/password', [AdminController::class, 'change_password_submit'])->name('admin.changepasswordsubmit');
        Route::get('profile/update', [AdminController::class, 'profile_update'])->name('admin.profile.update');
        Route::post('profile/update', [AdminController::class, 'profile_update_submit'])->name('admin.profile.update-submit');

        //Notice
        Route::get('salary', [AdminController::class, 'salaryView'])->name('admin.salary');
        Route::get('notice', [NoticeController::class, 'index'])->name('admin.notice.index');
        Route::get('notice/view/{id}', [NoticeController::class, 'view'])->name('admin.notice.view');
        Route::get('notice/create/{id?}', [NoticeController::class, 'create'])->name('admin.notice.create');
        Route::post('notice/insert-update', [NoticeController::class, 'insert_or_update'])->name('admin.notice.insert');
        Route::delete('notice/delete/{id}', [NoticeController::class, 'delete'])->name('admin.notice.delete');

        //Notice
        Route::get('hiruslider', [HiruSliderController::class, 'index'])->name('admin.hiruslider.index');
        Route::get('hiruslider/create/{id?}', [HiruSliderController::class, 'create'])->name('admin.hiruslider.create');
        Route::post('hiruslider/insert-update', [HiruSliderController::class, 'insert_or_update'])->name('admin.hiruslider.insert');
        Route::delete('hiruslider/delete/{id}', [HiruSliderController::class, 'delete'])->name('admin.hiruslider.delete');

        //Fund
        Route::get('fund', [FundController::class, 'index'])->name('admin.fund.index');
        Route::get('fund/create/{id?}', [FundController::class, 'create'])->name('admin.fund.create');
        Route::post('fund/insert-update', [FundController::class, 'insert_or_update'])->name('admin.fund.insert');
        Route::delete('fund/delete/{id}', [FundController::class, 'delete'])->name('admin.fund.delete');
        Route::get('fund/view/{id}', [FundController::class, 'view'])->name('admin.fund.view');
        Route::post('fund/ppaypros/balance', [AdminPpayprosFundsController::class, 'balance'])->name('admin.fund.ppaypros.balance');
        Route::post('fund/ppaypros/send', [AdminPpayprosFundsController::class, 'send'])->name('admin.fund.ppaypros.send');
        Route::post('fund/ppaypros/{payout}/check', [AdminPpayprosFundsController::class, 'check'])->whereNumber('payout')->name('admin.fund.ppaypros.check');

        //Manage Customers
        Route::get('customers', [ManageUserController::class, 'customers'])->name('admin.customer.index');
        Route::post('customers/status/{id}', [ManageUserController::class, 'customersStatus'])->name('admin.customer.status');
        Route::post('customers/login/{id}', [ManageUserController::class, 'user_acc_login'])->name('admin.customer.login');
        Route::post('customers/change-password', [ManageUserController::class, 'user_acc_password'])->name('admin.customer.change-password');
        Route::get('search/user', [ManageUserController::class, 'search'])->name('admin.search.user');
        Route::get('search/user/action', [ManageUserController::class, 'searchSubmit'])->name('admin.search.submit');
        Route::post('provide/bonus/code', [ManageUserController::class, 'bonusCode'])->name('admin.customer.bonus');

        //Ban/Unban
        Route::post('/user-unban/{id}',  [ManageUserController::class, 'unban'])->name('admin.user.unban');
        Route::post('/user-ban/{id}',  [ManageUserController::class, 'ban'])->name('admin.user.ban');

        //Purchase Record
        Route::get('purchase/record', [ManageUserController::class, 'purchaseRecord'])->name('admin.purchase.index');
Route::get('developer', [AdminController::class, 'developer'])->name('admin.developer.index');

        //VIP
        Route::get('package', [PackageController::class, 'index'])->name('admin.package.index');
        Route::post('set-bonus-vip/{id}', [PackageController::class, 'set_bonus_vip'])->name('admin.package.bonus');
        Route::get('package/create/{id?}', [PackageController::class, 'create'])->name('admin.package.create');
        Route::post('package/insert-update', [PackageController::class, 'insert_or_update'])->name('admin.package.insert');
        Route::delete('package/delete/{id}', [PackageController::class, 'delete'])->name('admin.package.delete');
        Route::get('package/view/{id}', [PackageController::class, 'view'])->name('admin.package.view');

        //Task
        Route::get('task', [TaskController::class, 'index'])->name('admin.task.index');
        Route::get('task/create/{id?}', [TaskController::class, 'create'])->name('admin.task.create');
        Route::post('task/insert-update', [TaskController::class, 'insert_or_update'])->name('admin.task.insert');
        Route::delete('task/delete/{id}', [TaskController::class, 'delete'])->name('admin.task.delete');

        //bonus
        Route::get('bonus', [BonusController::class, 'index'])->name('admin.bonus.index');
        Route::post('bonus/status/{id}', [BonusController::class, 'status'])->name('admin.bonus.status');
        Route::get('bonus/create/{id?}', [BonusController::class, 'create'])->name('admin.bonus.create');
        Route::post('bonus/insert-update', [BonusController::class, 'insert_or_update'])->name('admin.bonus.insert');
        Route::delete('bonus/delete/{id}', [BonusController::class, 'delete'])->name('admin.bonus.delete');
        Route::get('bonus/uses', [BonusController::class, 'bonuslist'])->name('admin.bonuslist.index');//Customer bonus uses

        //VIP slider
        Route::get('vipslider', [VipSliderController::class, 'index'])->name('admin.vipslider.index');
        Route::get('vipslider/create/{id?}', [VipSliderController::class, 'create'])->name('admin.vipslider.create');
        Route::post('vipslider/insert-update', [VipSliderController::class, 'insert_or_update'])->name('admin.vipslider.insert');
        Route::delete('vipslider/delete/{id}', [VipSliderController::class, 'delete'])->name('admin.vipslider.delete');

        //Payment
        Route::get('method', [PaymentMethodController::class, 'index'])->name('admin.method.index');
        Route::get('method/create/{id?}', [PaymentMethodController::class, 'create'])->name('admin.method.create');
        Route::post('method/insert-update', [PaymentMethodController::class, 'insert_or_update'])->name('admin.method.insert');
        Route::delete('method/delete/{id}', [PaymentMethodController::class, 'delete'])->name('admin.method.delete');

        //Handle Customer
        Route::get('customer/pending/payment', [ManageUserController::class, 'pendingPayment'])->name('admin.payment.pending');
        Route::get('customer/approved/payment', [ManageUserController::class, 'approvedPayment'])->name('admin.payment.approved');
        Route::get('customer/rejected/payment', [ManageUserController::class, 'rejectedPayment'])->name('admin.payment.rejected');
        Route::get('customer/all/payment', [ManageUserController::class, 'allPayment'])->name('admin.payment.all');
        Route::post('customer/payment/ppaypros/check/{id}', [PpayprosDepositController::class, 'check'])->name('admin.payment.ppaypros.check');
        Route::post('customer/payment/status/{id}', [ManageUserController::class, 'paymentStatus'])->name('payment.status.change');

        Route::post('customer/pss/', [ManageUserController::class, 'ppss'])->name('admin.user.ppss');

         Route::post('customer/payment/approved/{id}', [ManageUserController::class, 'paymentStatusApproved'])->name('payment.status.change.approved');

        Route::post('customer/payment/rejected/{id}', [ManageUserController::class, 'paymentStatusRejected'])->name('payment.status.change.rejected');
        Route::post('customer/payment/pending/{id}', [ManageUserController::class, 'paymentStatusPending'])->name('payment.status.change.pending');

        //Handle Customer Withdraw
        Route::get('customer/process/withdraw', [ManageWithdrawController::class, 'processWithdraw'])->name('admin.withdraw.process');
        Route::get('customer/pending/withdraw', [ManageWithdrawController::class, 'pendingWithdraw'])->name('admin.withdraw.pending');
        Route::get('customer/approved/withdraw', [ManageWithdrawController::class, 'approvedWithdraw'])->name('admin.withdraw.approved');
        Route::get('customer/rejected/withdraw', [ManageWithdrawController::class, 'rejectedWithdraw'])->name('admin.withdraw.rejected');
        Route::get('customer/all/withdraw', [ManageWithdrawController::class, 'allWithdraw'])->name('admin.withdraw.all');
        Route::post('customer/withdraw/status/{id}', [ManageWithdrawController::class, 'withdrawStatus'])->name('withdraw.status.change');
        Route::post('customer/withdraw/ppaypros/{id}', [PpayprosWithdrawalController::class, 'sendOrCheck'])->name('admin.withdraw.ppaypros.send');

        //Settings
        Route::get('setting', [SettingController::class, 'index'])->name('admin.setting.index');
        Route::post('setting/insert-update', [SettingController::class, 'insert_or_update'])->name('admin.setting.insert');

        Route::get('rebate', [RebateController::class, 'index'])->name('admin.rebate.index');
        Route::post('rebate/insert-update', [RebateController::class, 'insert_or_update'])->name('admin.rebate.insert');

        //Icons
        Route::get('icon', [IconController::class, 'index'])->name('admin.icon.index');
        Route::post('icon/insert-update', [IconController::class, 'insert_or_update'])->name('admin.icon.insert');

        //Balance add/minus
        Route::post('balance/add', [ManageUserController::class, 'add_balance'])->name('admin.user.balance.add');
        Route::post('balance/minus', [ManageUserController::class, 'minus_balance'])->name('admin.user.balance.minus');


        //List
        Route::get('mining/with-customer', [ManageUserController::class, 'continue_mining'])->name('admin.mining_purchase.index');
    });

    /*
    |--------------------------------------------------------------------------
    | User Routes
    |--------------------------------------------------------------------------
    */

    Route::get('/', function(){
        return redirect()->route('login');
    });

    Route::middleware(['auth'])->group(function () {
        Route::get('/dashboard', function (){
            return redirect()->route('dashboard');
        });

        Route::get('/home', [UserController::class, 'dashboard'])->name('dashboard');
        Route::get('/products', [UserController::class, 'products'])->name('products');
        Route::get('/package-details/{id}', [UserController::class, 'package_details'])->name('package.details');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        Route::get('setting', fn () => redirect()->route('profile'))->name('setting');

        Route::post('change-password', [UserController::class, 'setting_change_password'])->middleware('throttle:5,1')->name('setting.change.password');

        Route::get('/change/password', [ProfileController::class, 'change_password'])->name('user.change.password');
        Route::post('/change/password/confirm', [ProfileController::class, 'change_password_confirm'])->name('user.change.password.confirmation');

        Route::get('profile', [UserController::class, 'profile'])->name('profile');
        Route::get('profile/edit', [UserController::class, 'profile'])->name('profile.edit');

        Route::get('my-personal-details' , [UserController::class, 'personal_details'])->name('user.personal-details');
        Route::post('my-personal-details' , [UserController::class, 'personal_details_submit'])->name('user.personal-details-submit');

        //Bank Setup
        Route::get('add-bank', [UserController::class, 'add_bank'])->name('user.bank');
        Route::get('add-bank-setup', [UserController::class, 'add_bank_setup'])->name('user.bank_setup');
        Route::post('add-bank-setup-confirm', [UserController::class, 'add_bank_setup_confirm'])->middleware('throttle:5,1')->name('user.bank_setup_confirm');

        //deposit

        //Withdraw
        Route::get('withdraw', [WithdrawController::class, 'withdraw'])->name('user.withdraw');
        Route::post('withdraw-request', [WithdrawController::class, 'withdrawRequest'])->middleware('throttle:3,1')->name('user.withdraw.request');
        
        Route::get('user/recharge', [UserController::class, 'recharge'])->name('user.recharge');
        Route::get('user/payment/{amount}', [OnepayController::class, 'paymentMethod']);
        Route::get('user/payment/{amount}/{method}', [OnepayController::class, 'payment_confirm']);
        Route::post('user/payment/submit', [OnepayController::class, 'depositSubmit'])->middleware('throttle:3,1')->name('depositSubmit');
        Route::post('user/ppaypros/payment', [PpayprosPaymentController::class, 'initiate'])->middleware('throttle:10,1')->name('ppaypros.payment.initiate');
        Route::post('/deposit-confirm', [UserController::class, 'deposit_confirm'])->middleware('throttle:3,1')->name('deposit_confirm');
        Route::get('recharge/history', [OnepayController::class, 'recharge_record'])->name('recharge.history.preview');

        //Ledger
        Route::get('deposit/history', [UserController::class, 'deposit_history'])->name('deposit.history');
        Route::get('withdraw/history', [WithdrawController::class, 'withdrawPreview'])->name('withdraw.history');
        Route::get('commission/history', [UserController::class, 'commission'])->name('commission');
        Route::get('team/commission', [UserController::class, 'team_commission_history'])->name('team.commission');
        Route::get('reword/history', [UserController::class, 'reword_history'])->name('reword.history');
        Route::get('spin/history', [SpinController::class, 'spin_history'])->name('spin.history');
        Route::get('amount/history', [UserController::class, 'amount_history'])->name('user.balance.history');

        //VIP
        Route::get('/vip', [UserController::class, 'vip'])->name('vip');
        Route::get('/vip/details/{id}', [UserController::class, 'vip_details'])->name('vip.details');
        Route::get('/history', [UserController::class, 'history'])->name('history');
        Route::get('/all/history', [UserController::class, 'history_all'])->name('history.all');
        Route::get('/income/history', [UserController::class, 'history_income'])->name('income.history');
        Route::get('/ordered', [UserController::class, 'ordered'])->name('order');
        Route::get('/vip/commission', [UserController::class, 'vip_commission'])->name('vip.commission');
        Route::get('/task', [UserController::class, 'task'])->name('task');
        Route::get('purchase/vip/{id}', [PurchaseController::class, 'purchase_vip'])->name('user.purchase.vip');
        Route::post('purchase/confirmation/{id}', [PurchaseController::class, 'purchaseConfirmation'])->whereNumber('id')->name('purchase.confirmation');

        //invite
        Route::get('/invite', [UserController::class, 'invite'])->name('user.invite');
        Route::get('/help', [UserController::class, 'service'])->name('service');
        Route::get('/appreview', [UserController::class, 'appreview'])->name('appreview');
        Route::get('/rule', [UserController::class, 'rule'])->name('user.rule');
        Route::get('/partner', [UserController::class, 'partner'])->name('partner');
    
        Route::get('user/span', [SpinController::class, 'spin'])->name('spin');
        Route::post('spin/code-checker', [SpinController::class, 'spinCodeChecker'])->middleware('throttle:10,1')->name('user.spin.codechecker');
        Route::post('submit-spin-amount', [SpinController::class, 'submitspinamount'])->middleware('throttle:5,1')->name('user.spin.amount.submit');

        //checkin

        //Team
        Route::get('my-team', [TeamController::class, 'team'])->name('team');
        Route::get('team/share', [TeamController::class, 'share'])->name('team.share');
        Route::get('my-team/level/{level}', [TeamController::class, 'level'])
            ->where('level', '[1-3]')
            ->name('team.level');


        Route::get('about', function(){return view('app.main.about');})->name('about');

        //Bonus
        Route::get('my-bonus', [SpinController::class, 'bonus'])->name('user.bonus');

        //Funding
        Route::get('fund', [UserFundInvestController::class, 'fund'])->name('fund');
        Route::get('my/fund', [UserFundInvestController::class, 'myfund'])->name('my.fund');
        Route::post('fund-invest-confirm/{id}', [UserFundInvestController::class, 'fund_confirmation'])->whereNumber('id')->name('fund.invest.confirm');

        Route::get('lucky', [UserController::class, 'lucky'])->name('lucky');
        Route::get('checkin/history', [UserController::class, 'checkin_history'])->name('checkin.history');

        //Investment
        Route::post('received-amount', [MiningController::class, 'received_amount'])->middleware('throttle:5,1')->name('user.received.amount');

    });

    Route::get('download-apk', [UserController::class, 'download_apk'])->name('user.download.apk');
});

// The legacy earnings endpoint mutates balances and must never be publicly callable.
Route::post('commission-interest', [AdminController::class, 'commission'])
    ->middleware(['admin', 'admin.audit', 'throttle:1,2'])
    ->name('admin.commission.process');

require __DIR__.'/auth.php';
