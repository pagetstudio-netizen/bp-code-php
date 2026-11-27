<?php

namespace Tests\Unit;

use App\Http\Controllers\admin\ManageUserController;
use App\Http\Controllers\admin\ManageWithdrawController;
use App\Http\Middleware\AdminMiddleware;
use App\Models\Admin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AdminConsoleSecurityAndPaymentsTest extends TestCase
{
    public function test_support_can_read_the_dashboard_but_cannot_change_accounts(): void
    {
        $response = $this->runAdminRoute('support', 'admin.console.dashboard', 'GET');
        $this->assertSame(200, $response->getStatusCode());
        $teamResponse = $this->runAdminRoute('support', 'admin.console.users.team', 'GET');
        $this->assertSame(200, $teamResponse->getStatusCode());

        try {
            $this->runAdminRoute('support', 'admin.console.users.status', 'POST');
            $this->fail('Support must not be able to change account status.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_operations_cannot_manage_admin_accounts(): void
    {
        try {
            $this->runAdminRoute('operations', 'admin.console.admins.index', 'GET');
            $this->fail('Operations users must not manage administrator accounts.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_operations_cannot_credit_balances_or_change_financial_configuration(): void
    {
        foreach ([
            'admin.user.balance.add',
            'admin.console.products.update',
            'admin.console.products.delete',
            'admin.package.delete',
            'admin.console.users.gift',
            'admin.console.users.balance',
            'admin.console.users.country',
            'admin.console.users.withdrawal-invite',
            'admin.console.users.withdrawal-password',
            'admin.setting.insert',
        ] as $routeName) {
            try {
                $this->runAdminRoute('operations', $routeName, 'POST');
                $this->fail('Operations must not access super-admin financial actions: '.$routeName);
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }
    }

    public function test_manual_deposit_approval_credits_the_user_only_once(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::connection('sqlite')->create('users', function (Blueprint $table) {
            $table->id();
            $table->decimal('balance', 20, 2)->default(0);
            $table->timestamps();
        });
        Schema::connection('sqlite')->create('deposits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('provider')->nullable();
            $table->string('status');
            $table->decimal('amount', 20, 2);
            $table->decimal('final_amount', 20, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamps();
        });
        Schema::connection('sqlite')->create('user_ledgers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('reason');
            $table->string('perticulation')->nullable();
            $table->decimal('amount', 20, 2)->default(0);
            $table->decimal('debit', 20, 2)->default(0);
            $table->decimal('credit', 20, 2)->default(0);
            $table->string('status')->default('default');
            $table->timestamp('date')->nullable();
            $table->timestamps();
        });

        $userId = DB::table('users')->insertGetId([
            'balance' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $depositId = DB::table('deposits')->insertGetId([
            'user_id' => $userId,
            'provider' => null,
            'status' => 'pending',
            'amount' => 25,
            'final_amount' => 24,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $request = Request::create('/admin/customer/payment/approved/'.$depositId, 'POST', [
            'reason' => 'Reçu vérifié',
        ]);
        $controller = app(ManageUserController::class);

        $controller->paymentStatusApproved($request, $depositId);
        $controller->paymentStatusApproved($request, $depositId);

        $this->assertSame(34.0, (float) DB::table('users')->where('id', $userId)->value('balance'));
        $this->assertSame('approved', DB::table('deposits')->where('id', $depositId)->value('status'));
        $this->assertSame(1, DB::table('user_ledgers')->where('user_id', $userId)->count());
        $this->assertSame(24.0, (float) DB::table('user_ledgers')->where('user_id', $userId)->value('credit'));
    }

    public function test_rejected_withdrawal_refund_is_applied_only_once(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::connection('sqlite')->create('users', function (Blueprint $table) {
            $table->id();
            $table->decimal('income', 20, 2)->default(0);
            $table->timestamps();
        });
        Schema::connection('sqlite')->create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->decimal('amount', 20, 2)->default(0);
            $table->string('status')->default('pending');
            $table->string('trx')->nullable();
            $table->text('admin_feedback')->nullable();
            $table->timestamps();
        });
        Schema::connection('sqlite')->create('user_ledgers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('reason');
            $table->string('perticulation')->nullable();
            $table->decimal('amount', 20, 2)->default(0);
            $table->decimal('debit', 20, 2)->default(0);
            $table->decimal('credit', 20, 2)->default(0);
            $table->string('status')->default('default');
            $table->timestamp('date')->nullable();
            $table->timestamps();
        });

        $userId = DB::table('users')->insertGetId([
            'income' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $withdrawalId = DB::table('withdrawals')->insertGetId([
            'user_id' => $userId,
            'amount' => 20,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $request = Request::create('/admin/customer/withdraw/status/'.$withdrawalId, 'POST', [
            'status' => 'rejected',
            'note' => 'Coordonnées vérifiées',
        ]);
        $controller = app(ManageWithdrawController::class);

        $controller->withdrawStatus($request, $withdrawalId);
        $controller->withdrawStatus($request, $withdrawalId);

        $this->assertSame(30.0, (float) DB::table('users')->where('id', $userId)->value('income'));
        $this->assertSame('rejected', DB::table('withdrawals')->where('id', $withdrawalId)->value('status'));
        $this->assertSame(1, DB::table('user_ledgers')->where('user_id', $userId)->count());
    }

    private function runAdminRoute(string $role, string $routeName, string $method)
    {
        Auth::forgetGuards();
        $admin = new Admin();
        $admin->type = 'admin';
        $admin->access_level = $role;
        $admin->is_active = true;
        Auth::guard('admin')->setUser($admin);

        $route = new RoutingRoute($method, 'admin/console/test', static fn () => response('ok'));
        $route->name($routeName);
        $request = Request::create('/admin/console/test', $method);
        $request->setRouteResolver(static fn () => $route);

        return app(AdminMiddleware::class)->handle($request, static fn () => response('ok'));
    }
}
