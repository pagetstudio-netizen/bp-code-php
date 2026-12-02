<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $admin = Auth::guard('admin')->user();
        if (!$admin) {
            return redirect()->route('admin.login')->with('error', 'Veuillez vous connecter.');
        }

        if (
            !in_array($admin->type ?? null, ['admin', 'super_admin'], true)
            || !($admin->is_active ?? true)
        ) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->with('error', 'Ce compte administrateur est désactivé.');
        }

        $accessLevel = $admin->access_level ?? 'support';
        if (!in_array($accessLevel, ['support', 'operations', 'super_admin'], true)) {
            abort(403, 'Le niveau d’accès de ce compte n’est pas configuré.');
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        $isAdminManagementRoute = str_starts_with($routeName, 'admin.console.admins.');
        $superAdminOnlyRoutes = [
            'admin.customer.login',
            'admin.customer.change-password',
            'admin.customer.status',
            'admin.customer.bonus',
            'admin.user.balance.add',
            'admin.user.balance.minus',
            'admin.user.ppss',
            'admin.user.ban',
            'admin.user.unban',
            'admin.developer.index',
            'admin.package.bonus',
            'admin.method.delete',
            'admin.bonus.delete',
            'admin.bonus.status',
            'admin.commission.process',
            'admin.maintenance.clear',
            'admin.salary.submit',
            'admin.console.users.password',
            'admin.console.users.bank',
            'admin.console.users.gift',
            'admin.console.users.revoke',
            'admin.console.users.promoter',
            'admin.console.users.status',
            'admin.console.users.country',
            'admin.console.users.balance',
            'admin.console.users.bulk-reward',
            'admin.console.users.withdrawal-access',
            'admin.console.users.withdrawal-invite',
            'admin.console.users.delete',
            'admin.console.products.store',
            'admin.console.products.update',
            'admin.console.products.delete',
            'admin.package.delete',
            'admin.console.payments.store',
            'admin.console.payments.update',
            'admin.console.payments.delete',
            'admin.console.countries.update',
            'admin.console.countries.operators.update',
            'admin.console.gifts.store',
            'admin.console.gifts.toggle',
            'admin.setting.insert',
            'admin.rebate.insert',
            'admin.package.insert',
            'admin.method.insert',
            'admin.bonus.insert',
            'admin.fund.insert',
            'admin.fund.delete',
            'admin.fund.ppaypros.send',
            'admin.fund.ppaypros.check',
            'admin.task.insert',
            'admin.task.delete',
            'admin.vipslider.insert',
            'admin.vipslider.delete',
            'admin.hiruslider.insert',
            'admin.hiruslider.delete',
            'admin.notice.insert',
            'admin.notice.delete',
            'admin.icon.insert',
        ];
        $isSuperAdminOnlyRoute = in_array($routeName, $superAdminOnlyRoutes, true);
        $selfServiceRoutes = [
            'admin.logout',
            'admin.profile',
            'admin.changepassword',
            'admin.check.password',
            'admin.changepasswordsubmit',
            'admin.profile.update',
            'admin.profile.update-submit',
        ];

        $roleCanAccess = match ($accessLevel) {
            'super_admin' => true,
            'operations' => !$isAdminManagementRoute && !$isSuperAdminOnlyRoute,
            'support' => in_array($routeName, $selfServiceRoutes, true)
                || ($request->isMethod('GET') && in_array($routeName, [
                    'admin.dashboard',
                    'admin.console.dashboard',
                    'admin.console.users.index',
                    'admin.console.users.show',
                    'admin.console.users.team',
                    'admin.console.team.index',
                    'admin.console.audit.index',
                    'admin.customer.index',
                    'admin.search.user',
                    'admin.search.submit',
                    'admin.purchase.index',
                    'admin.payment.pending',
                    'admin.payment.approved',
                    'admin.payment.rejected',
                    'admin.payment.all',
                    'admin.withdraw.pending',
                    'admin.withdraw.process',
                    'admin.withdraw.approved',
                    'admin.withdraw.rejected',
                    'admin.withdraw.all',
                ], true)),
            default => false,
        };

        if (!$roleCanAccess) {
            abort(403, 'Votre niveau d’accès ne permet pas d’ouvrir cette page.');
        }

        return $next($request);
    }
}
