<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Deposit;
use App\Models\Commission;
use App\Models\Package;
use App\Models\PaymentCountry;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserLedger;
use App\Models\Withdrawal;
use App\Support\ProductEarnings;
use App\Services\WithdrawalOperatorCatalog;
use App\Services\UserDeletionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AdminConsoleController extends Controller
{
    public function dashboard(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $filters = [
            'from' => $request->input('from'),
            'to' => $request->input('to'),
        ];
        $from = filled($filters['from']) ? Carbon::parse($filters['from'])->startOfDay() : null;
        $to = filled($filters['to']) ? Carbon::parse($filters['to'])->endOfDay() : null;
        $withDateRange = function ($query) use ($from, $to) {
            if ($from) {
                $query->where('created_at', '>=', $from);
            }
            if ($to) {
                $query->where('created_at', '<=', $to);
            }

            return $query;
        };

        $deposits = $withDateRange(Deposit::query());
        $withdrawals = $withDateRange(Withdrawal::query());
        $activePurchases = $withDateRange(Purchase::query()->where('status', 'active'));
        $pendingDepositStatuses = ['pending', 'inactive'];
        $pendingWithdrawalStatuses = ['pending', 'processing'];
        $approvedDepositStatuses = ['approved', 'active'];

        $stats = [
            'users_total' => User::query()->count(),
            'new_users_today' => User::query()->whereDate('created_at', today())->count(),
            'active_investors' => (clone $activePurchases)->distinct()->count('user_id'),
            'active_products' => (clone $activePurchases)->count(),
            'deposits_approved' => $this->sumAmount(clone $deposits, 'amount', $approvedDepositStatuses),
            'deposits_today' => $this->sumAmount(
                Deposit::query()->whereDate('created_at', today()),
                'amount',
                $approvedDepositStatuses
            ),
            'pending_deposits_amount' => $this->sumAmount(clone $deposits, 'amount', $pendingDepositStatuses),
            'pending_deposits_count' => (clone $deposits)->whereIn('status', $pendingDepositStatuses)->count(),
            'withdrawals_approved' => $this->sumAmount(clone $withdrawals, 'amount', ['approved']),
            'withdrawals_today' => $this->sumAmount(
                Withdrawal::query()->whereDate('created_at', today()),
                'amount',
                ['approved']
            ),
            'pending_withdrawals_amount' => $this->sumAmount(clone $withdrawals, 'amount', $pendingWithdrawalStatuses),
            'pending_withdrawals_count' => (clone $withdrawals)->whereIn('status', $pendingWithdrawalStatuses)->count(),
            'platform_balance' => (float) User::query()->sum('balance'),
            'total_gains' => (float) UserLedger::query()
                ->where('status', 'approved')
                ->whereIn('reason', ['daily_income', 'commission', 'rebate', 'reword', 'spin'])
                ->sum('credit'),
            'commissions_paid' => (float) UserLedger::query()
                ->where('status', 'approved')
                ->where('reason', 'commission')
                ->sum('credit'),
        ];

        return view('admin.console.dashboard', compact('stats', 'filters'));
    }

    public function users(Request $request)
    {
        $countries = $this->countryOptions();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:active,inactive'],
            'country' => ['nullable', 'string', Rule::in($countries->pluck('id')->all())],
            'filter' => ['nullable', Rule::in(['all', 'banned', 'withdrawal_blocked', 'promoters'])],
        ]);

        $query = User::query()->orderByDesc('id');
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($builder) use ($search) {
                $builder->where('phone', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('ref_id', 'like', '%' . $search . '%')
                    ->orWhere('name', 'like', '%' . $search . '%')
                    ->orWhere('username', 'like', '%' . $search . '%');
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (($filters['filter'] ?? 'all') === 'banned') {
            $query->where(function ($builder) {
                $builder->where('ban_unban', 'ban')->orWhere('status', 'inactive');
            });
        } elseif (($filters['filter'] ?? 'all') === 'withdrawal_blocked') {
            $query->where(function ($builder) {
                $builder->where('withdrawals_blocked', true)
                    ->orWhere(function ($gateQuery) {
                        $gateQuery->where('withdrawal_requires_invite', true)
                            ->whereNotExists(function ($investedReferral) {
                                $investedReferral->selectRaw('1')
                                    ->from('users as direct_referrals')
                                    ->join('purchases as referral_purchases', 'referral_purchases.user_id', '=', 'direct_referrals.id')
                                    ->whereColumn('direct_referrals.ref_by', 'users.ref_id')
                                    ->where('referral_purchases.amount', '>', 0);
                            });
                    });
            });
        } elseif (($filters['filter'] ?? 'all') === 'promoters') {
            $query->where('is_promoter', true);
        }

        if (!empty($filters['country'])) {
            $phoneCode = $countries->firstWhere('id', $filters['country'])?->phone_code;
            if ($phoneCode) {
                $query->where('phone_code', $phoneCode);
            }
        }

        $users = $query->paginate(25)->withQueryString();
        $pageUsers = $users->getCollection();
        $rootRefIds = $pageUsers->pluck('ref_id')->filter()->unique()->values();
        $levelOne = $rootRefIds->isEmpty()
            ? collect()
            : User::whereIn('ref_by', $rootRefIds)->get(['id', 'ref_id', 'ref_by']);
        $levelTwo = $levelOne->isEmpty()
            ? collect()
            : User::whereIn('ref_by', $levelOne->pluck('ref_id'))->get(['id', 'ref_id', 'ref_by']);
        $levelThree = $levelTwo->isEmpty()
            ? collect()
            : User::whereIn('ref_by', $levelTwo->pluck('ref_id'))->get(['id', 'ref_by']);

        $teamCounts = $pageUsers->mapWithKeys(fn (User $user) => [$user->id => 0]);
        $firstLevelByRefId = $levelOne->keyBy('ref_id');
        $secondLevelByRefId = $levelTwo->keyBy('ref_id');
        foreach ($levelOne as $member) {
            $root = $pageUsers->firstWhere('ref_id', $member->ref_by);
            if ($root) {
                $teamCounts[$root->id] = ($teamCounts[$root->id] ?? 0) + 1;
            }
        }
        foreach ($levelTwo as $member) {
            $firstLevelMember = $firstLevelByRefId->get($member->ref_by);
            $root = $firstLevelMember
                ? $pageUsers->firstWhere('ref_id', $firstLevelMember->ref_by)
                : null;
            if ($root) {
                $teamCounts[$root->id] = ($teamCounts[$root->id] ?? 0) + 1;
            }
        }
        foreach ($levelThree as $member) {
            $secondLevelMember = $secondLevelByRefId->get($member->ref_by);
            $firstLevelMember = $secondLevelMember
                ? $firstLevelByRefId->get($secondLevelMember->ref_by)
                : null;
            $root = $firstLevelMember
                ? $pageUsers->firstWhere('ref_id', $firstLevelMember->ref_by)
                : null;
            if ($root) {
                $teamCounts[$root->id] = ($teamCounts[$root->id] ?? 0) + 1;
            }
        }

        $commissionTotals = $pageUsers->isEmpty()
            ? collect()
            : UserLedger::query()
                ->whereIn('user_id', $pageUsers->pluck('id'))
                ->where('reason', 'commission')
                ->whereIn('step', ['first', 'second', 'third'])
                ->selectRaw('user_id, COALESCE(SUM(amount), 0) as total')
                ->groupBy('user_id')
                ->pluck('total', 'user_id');

        $investingReferralCodes = $pageUsers->isEmpty()
            ? collect()
            : User::query()
                ->join('purchases', 'purchases.user_id', '=', 'users.id')
                ->whereIn('users.ref_by', $pageUsers->pluck('ref_id')->filter())
                ->where('purchases.amount', '>', 0)
                ->distinct()
                ->pluck('users.ref_by')
                ->flip();

        $pageUsers->each(function (User $user) use ($countries, $teamCounts, $commissionTotals, $investingReferralCodes) {
            $country = $countries->firstWhere('phone_code', $user->phone_code);
            $user->country = (object) ['name' => $country->name ?? '—'];
            $user->admin_team_size = (int) ($teamCounts[$user->id] ?? 0);
            $user->admin_commissions = (float) $commissionTotals->get($user->id, 0);
            $user->admin_is_banned = ($user->ban_unban ?? 'unban') === 'ban' || ($user->status ?? '') !== 'active';
            $user->admin_withdrawal_blocked = (bool) $user->withdrawals_blocked
                || ((bool) $user->withdrawal_requires_invite && !$investingReferralCodes->has($user->ref_id));
        });

        $canManageUsers = (auth('admin')->user()->access_level ?? 'support') === 'super_admin';
        $bulkRewardProducts = $canManageUsers
            ? Package::query()->where('category', 'product')->where('status', 'active')->orderBy('price')->get()
            : collect();

        return view('admin.console.users.index', compact(
            'users',
            'filters',
            'countries',
            'canManageUsers',
            'bulkRewardProducts'
        ));
    }

    public function user(int $user, UserDeletionService $deletionService)
    {
        $user = User::findOrFail($user);
        $canManageUsers = (auth('admin')->user()->access_level ?? 'support') === 'super_admin';
        $deletionPreview = $canManageUsers ? $deletionService->preview($user) : null;
        $countries = $this->countryOptions();
        $countryName = config('countries.phone_codes.' . ($user->phone_code ?? ''), 'Pays non reconnu');
        $withdrawalOperators = app(WithdrawalOperatorCatalog::class)
            ->forPhoneCode($user->phone_code ?? null);
        $user->withdrawal_invite_blocked = app(\App\Services\DirectReferralInvestmentGate::class)->isBlocked($user);
        $user->withdrawal_access = !((bool) ($user->withdrawals_blocked ?? false));
        $user->promoter = (bool) ($user->is_promoter ?? false);
        $purchases = Purchase::with('package')->where('user_id', $user->id)->orderByDesc('id')->limit(40)->get();
        $deposits = Deposit::where('user_id', $user->id)->orderByDesc('id')->limit(25)->get();
        $withdrawals = Withdrawal::where('user_id', $user->id)->orderByDesc('id')->limit(25)->get();
        $ledger = UserLedger::where('user_id', $user->id)->orderByDesc('id')->limit(40)->get();
        $packages = Package::where('status', 'active')->orderBy('price')->get();
        $bankAccounts = collect();
        if (filled($user->gateway_address ?? null) || filled($user->bank_name ?? null)) {
            $bankAccounts->push((object) [
                'id' => $user->id,
                'bank_name' => $user->bank_name,
                'account_name' => $user->realname,
                'account_number' => $user->gateway_address,
            ]);
        }

        $levelOne = User::where('ref_by', $user->ref_id)->get(['id', 'ref_id']);
        $levelTwo = $levelOne->isEmpty()
            ? collect()
            : User::whereIn('ref_by', $levelOne->pluck('ref_id'))->get(['id', 'ref_id']);
        $levelThree = $levelTwo->isEmpty()
            ? collect()
            : User::whereIn('ref_by', $levelTwo->pluck('ref_id'))->get(['id', 'ref_id']);
        $teamByLevel = [
            1 => $levelOne->count(),
            2 => $levelTwo->count(),
            3 => $levelThree->count(),
        ];

        return view('admin.console.users.show', compact(
            'user',
            'purchases',
            'deposits',
            'withdrawals',
            'ledger',
            'teamByLevel',
            'packages',
            'bankAccounts',
            'canManageUsers',
            'deletionPreview',
            'countryName',
            'withdrawalOperators',
            'countries'
        ));
    }

    public function deleteUser(Request $request, int $user, UserDeletionService $deletionService)
    {
        $request->attributes->set(
            'admin_audit_target_id',
            $deletionService->auditReference($user)
        );

        $admin = auth('admin')->user();
        abort_unless($admin instanceof Admin && $admin->access_level === 'super_admin', 403);

        $account = User::query()->findOrFail($user);
        $preview = $deletionService->preview($account);
        $request->attributes->set(
            'admin_audit_deleted_records',
            $deletionService->auditDetails($preview)
        );

        $data = $request->validate([
            'confirmation' => ['required', 'string', 'in:SUPPRIMER'],
            'current_password' => ['required', 'string', 'max:255'],
        ]);

        if (!$this->adminPasswordMatches($request, $admin, $data['current_password'])) {
            return back()->withErrors([
                'current_password' => 'Mot de passe administrateur incorrect. Reconnectez-vous si nécessaire.',
            ]);
        }

        try {
            $deletionService->delete($account, $request);
        } catch (\DomainException $exception) {
            return back()->withErrors(['deletion' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.console.users.index')
            ->with('success', 'Le compte a été supprimé définitivement. Les historiques financiers des autres utilisateurs ont été conservés.');
    }

    private function adminPasswordMatches(Request $request, Admin $admin, string $password): bool
    {
        $loginMode = $request->session()->get('admin_login_mode');

        if ($loginMode === 'primary') {
            $primaryLogin = config('admin.primary_login');

            return is_array($primaryLogin)
                && ($primaryLogin['enabled'] ?? false)
                && isset($primaryLogin['password'])
                && hash_equals((string) $primaryLogin['password'], $password);
        }

        if ($loginMode === 'delegated') {
            return filled($admin->password) && Hash::check($password, (string) $admin->password);
        }

        return false;
    }

    public function userTeam(Request $request, int $user)
    {
        $filters = $request->validate(['level' => ['nullable', 'in:1,2,3']]);
        $owner = User::findOrFail($user);
        $level = (int) ($filters['level'] ?? 1);
        $levelOne = User::where('ref_by', $owner->ref_id)->get(['id', 'ref_id']);
        $levelTwo = $levelOne->isEmpty()
            ? collect()
            : User::whereIn('ref_by', $levelOne->pluck('ref_id'))->get(['id', 'ref_id']);
        $levelThree = $levelTwo->isEmpty()
            ? collect()
            : User::whereIn('ref_by', $levelTwo->pluck('ref_id'))->get(['id', 'ref_id']);

        $levels = [1 => $levelOne, 2 => $levelTwo, 3 => $levelThree];
        $levelCounts = [
            1 => $levelOne->count(),
            2 => $levelTwo->count(),
            3 => $levelThree->count(),
        ];
        $allMemberIds = $levelOne->pluck('id')
            ->merge($levelTwo->pluck('id'))
            ->merge($levelThree->pluck('id'))
            ->unique()
            ->values();
        $totalInvested = $allMemberIds->isEmpty()
            ? 0
            : (float) Purchase::whereIn('user_id', $allMemberIds)->where('amount', '>', 0)->sum('amount');
        $commissionTotals = UserLedger::query()
            ->where('user_id', $owner->id)
            ->where('reason', 'commission')
            ->whereIn('step', ['first', 'second', 'third'])
            ->selectRaw('step, COALESCE(SUM(amount), 0) as total')
            ->groupBy('step')
            ->pluck('total', 'step');

        $selectedIds = $levels[$level]->pluck('id');
        $members = User::query()
            ->whereIn('id', $selectedIds)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
        $memberIds = $members->getCollection()->pluck('id');
        $investments = $memberIds->isEmpty()
            ? collect()
            : Purchase::query()
                ->whereIn('user_id', $memberIds)
                ->selectRaw('user_id, COALESCE(SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END), 0) as total')
                ->groupBy('user_id')
                ->pluck('total', 'user_id');
        $productsByMember = $memberIds->isEmpty()
            ? collect()
            : Purchase::with('package')->whereIn('user_id', $memberIds)->orderByDesc('id')->get()->groupBy('user_id');
        $countries = $this->countryOptions();
        $members->getCollection()->each(function (User $member) use ($countries, $investments, $productsByMember) {
            $country = $countries->firstWhere('phone_code', $member->phone_code);
            $member->admin_country = $country->name ?? '—';
            $member->admin_invested = (float) $investments->get($member->id, 0);
            $member->admin_purchases = $productsByMember->get($member->id, collect());
        });

        return view('admin.console.team.detail', compact(
            'owner',
            'level',
            'levelCounts',
            'totalInvested',
            'commissionTotals',
            'members'
        ));
    }

    public function team(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'level' => ['nullable', 'in:1,2,3'],
        ]);

        $referrer = null;
        $levelCounts = [1 => 0, 2 => 0, 3 => 0];
        $commissionTotals = ['first' => 0, 'second' => 0, 'third' => 0];
        $members = User::query()->whereRaw('1 = 0')->paginate(25);

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $referrer = User::query()
                ->where('ref_id', $search)
                ->orWhere('phone', $search)
                ->orWhere('email', $search)
                ->first();

            if ($referrer) {
                $levelOne = User::where('ref_by', $referrer->ref_id)->get(['id', 'ref_id']);
                $levelTwo = $levelOne->isEmpty()
                    ? collect()
                    : User::whereIn('ref_by', $levelOne->pluck('ref_id'))->get(['id', 'ref_id']);
                $levelThree = $levelTwo->isEmpty()
                    ? collect()
                    : User::whereIn('ref_by', $levelTwo->pluck('ref_id'))->get(['id', 'ref_id']);

                $levelCounts = [
                    1 => $levelOne->count(),
                    2 => $levelTwo->count(),
                    3 => $levelThree->count(),
                ];

                $level = (int) ($filters['level'] ?? 1);
                $parentRefIds = match ($level) {
                    2 => $levelOne->pluck('ref_id'),
                    3 => $levelTwo->pluck('ref_id'),
                    default => collect([$referrer->ref_id]),
                };
                $members = User::whereIn('ref_by', $parentRefIds)
                    ->orderByDesc('id')
                    ->paginate(25)
                    ->withQueryString();

                $commissionTotals = Commission::where('user_id', $referrer->id)
                    ->where('status', 'active')
                    ->whereIn('level', ['first', 'second', 'third'])
                    ->selectRaw('level, COALESCE(SUM(amount), 0) as total')
                    ->groupBy('level')
                    ->pluck('total', 'level')
                    ->toArray() + $commissionTotals;
            }
        }

        return view('admin.console.team.index', compact('filters', 'referrer', 'levelCounts', 'commissionTotals', 'members'));
    }

    public function updateUserStatus(Request $request, int $user)
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,inactive'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $account = User::findOrFail($user);
        $account->status = $data['status'];
        $account->ban_unban = $data['status'] === 'active' ? 'unban' : 'ban';
        $account->save();

        return back()->with('success', 'Le statut du compte a été mis à jour.');
    }

    public function updateUserCountry(Request $request, int $user)
    {
        $countries = $this->countryOptions();
        $data = $request->validate([
            'country' => ['required', 'string', Rule::in($countries->pluck('id')->all())],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
        ]);

        $country = $countries->firstWhere('id', $data['country']);
        $account = User::findOrFail($user);
        $account->phone_code = $country->phone_code;
        $account->save();

        return back()->with('success', 'Le pays du compte a été mis à jour. Vérifiez les coordonnées de retrait associées.');
    }

    public function updateUserBalance(Request $request, int $user)
    {
        $data = $request->validate([
            'balance' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
        ]);

        DB::transaction(function () use ($user, $data) {
            $account = User::query()->lockForUpdate()->findOrFail($user);
            $oldBalance = round((float) ($account->balance ?? 0), 2);
            $newBalance = round((float) $data['balance'], 4);
            $difference = round($newBalance - $oldBalance, 2);

            if ($difference === 0.0) {
                return;
            }

            $account->balance = $newBalance;
            $account->save();

            $ledger = new UserLedger();
            $ledger->user_id = $account->id;
            $ledger->reason = 'admin_balance_adjustment';
            $ledger->perticulation = $data['reason'];
            $ledger->amount = abs($difference);
            $ledger->credit = max(0, $difference);
            $ledger->debit = max(0, -$difference);
            $ledger->status = 'approved';
            $ledger->save();
        }, 3);

        return back()->with('success', 'Le solde unique du compte a été mis à jour et enregistré dans le journal.');
    }

    public function bulkRewardUsers(Request $request)
    {
        $data = $request->validate([
            'account_numbers' => ['required', 'string', 'max:20000'],
            'amount_fcfa' => ['nullable', 'integer', 'gt:0', 'max:1000000000'],
            'reason' => ['nullable', 'string', 'min:8', 'max:1000'],
            'product_id' => ['nullable', 'integer', 'exists:packages,id'],
            'mark_promoters' => ['nullable', 'boolean'],
        ]);

        $rawNumbers = collect(preg_split('/[\r\n,;]+/', $data['account_numbers']) ?: [])
            ->map(fn ($number) => trim((string) $number))
            ->filter()
            ->values();
        if ($rawNumbers->isEmpty() || $rawNumbers->count() > 100) {
            return back()->withErrors([
                'account_numbers' => 'Saisissez entre 1 et 100 numéros de compte.',
            ])->withInput();
        }

        $reason = trim((string) ($data['reason'] ?? '')) ?: 'Récompense de promotion';
        $creditFcfa = filled($data['amount_fcfa'] ?? null) ? (int) $data['amount_fcfa'] : null;
        $creditAmount = $creditFcfa !== null ? (float) $creditFcfa : null;
        $markPromoters = $request->boolean('mark_promoters');
        $package = null;
        if (filled($data['product_id'] ?? null)) {
            $package = Package::query()
                ->where('category', 'product')
                ->where('status', 'active')
                ->find($data['product_id']);
            if (!$package) {
                return back()->withErrors([
                    'product_id' => 'Le produit choisi n’est plus disponible.',
                ])->withInput();
            }
            if ((int) $package->validity < 1) {
                return back()->withErrors([
                    'product_id' => 'La durée du produit doit être configurée avant de l’offrir.',
                ])->withInput();
            }
        }

        if ($creditFcfa === null && !$package && !$markPromoters) {
            return back()->withErrors([
                'amount_fcfa' => 'Choisissez au moins une action : créditer, offrir un produit ou marquer Promoteur.',
            ])->withInput();
        }
        if ($creditFcfa !== null && (!is_finite((float) $creditAmount) || $creditAmount <= 0)) {
            return back()->withErrors([
                'amount_fcfa' => 'Le montant converti doit être supérieur à zéro.',
            ])->withInput();
        }

        $phonePrefixes = $this->countryOptions()
            ->pluck('phone_code')
            ->map(fn ($code) => preg_replace('/\D+/', '', (string) $code))
            ->filter()
            ->unique()
            ->values()
            ->all();
        $numberDetails = [];
        $candidatePhoneValues = [];

        foreach ($rawNumbers as $rawNumber) {
            $digits = preg_replace('/\D+/', '', $rawNumber);
            if (str_starts_with($digits, '00')) {
                $digits = substr($digits, 2);
            }
            if (strlen($digits) < 6 || strlen($digits) > 15) {
                return back()->withErrors([
                    'account_numbers' => "Le numéro « {$rawNumber} » n’est pas valide.",
                ])->withInput();
            }

            $countryPrefix = null;
            $localNumber = $digits;
            foreach ($phonePrefixes as $prefix) {
                if (str_starts_with($digits, $prefix) && strlen($digits) > strlen($prefix) + 5) {
                    $countryPrefix = $prefix;
                    $localNumber = substr($digits, strlen($prefix));
                    break;
                }
            }

            $numberDetails[] = [
                'input' => $digits,
                'local' => $localNumber,
                'country_prefix' => $countryPrefix,
                'label' => $rawNumber,
            ];

            $variants = [$digits, $localNumber];
            foreach ($phonePrefixes as $prefix) {
                $variants[] = $prefix . $localNumber;
            }
            foreach (array_unique($variants) as $variant) {
                $candidatePhoneValues[] = $variant;
                $candidatePhoneValues[] = '+' . $variant;
            }
        }

        $candidateUsers = User::query()
            ->whereIn('phone', array_values(array_unique($candidatePhoneValues)))
            ->get(['id', 'phone', 'phone_code']);
        $targetUsers = collect();
        $unresolvedNumbers = [];

        foreach ($numberDetails as $number) {
            $matches = $candidateUsers->filter(function (User $account) use ($number) {
                $accountPhone = preg_replace('/\D+/', '', (string) $account->phone);
                $accountCountryPrefix = preg_replace('/\D+/', '', (string) $account->phone_code);

                if ($accountPhone === $number['input']) {
                    return true;
                }
                if ($accountPhone === $number['local']) {
                    return !$number['country_prefix']
                        || $accountCountryPrefix === $number['country_prefix'];
                }

                return !$number['country_prefix']
                    && $accountCountryPrefix !== ''
                    && $accountPhone === $accountCountryPrefix . $number['local'];
            })->unique('id')->values();

            if ($matches->count() !== 1) {
                $unresolvedNumbers[] = $number['label'];
                continue;
            }

            $targetUsers->put($matches->first()->id, $matches->first());
        }

        if ($unresolvedNumbers) {
            return back()->withErrors([
                'account_numbers' => 'Aucun compte unique trouvé pour : ' . implode(', ', $unresolvedNumbers) . '. Aucune action n’a été appliquée.',
            ])->withInput();
        }

        if ($targetUsers->count() > 100) {
            return back()->withErrors([
                'account_numbers' => 'Une action groupée est limitée à 100 comptes.',
            ])->withInput();
        }

        $userIds = $targetUsers->keys()->map(fn ($id) => (int) $id)->values()->all();
        $packageId = $package?->id;
        $adminId = auth('admin')->id();
        $request->attributes->set('admin_audit_target_user_ids', $userIds);

        try {
            DB::transaction(function () use ($userIds, $creditAmount, $creditFcfa, $reason, $packageId, $markPromoters, $adminId) {
                $accounts = User::query()
                    ->whereIn('id', $userIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                if ($accounts->count() !== count($userIds)) {
                    throw new \DomainException('Un compte a changé pendant le traitement. Aucune action n’a été appliquée.');
                }

                $giftPackage = null;
                if ($packageId) {
                    $giftPackage = Package::query()
                        ->where('category', 'product')
                        ->where('status', 'active')
                        ->whereKey($packageId)
                        ->lockForUpdate()
                        ->first();
                    if (!$giftPackage || (int) $giftPackage->validity < 1) {
                        throw new \DomainException('Le produit choisi n’est plus disponible. Aucune action n’a été appliquée.');
                    }
                }

                foreach ($accounts as $account) {
                    if ($creditAmount !== null) {
                        $account->balance = round((float) ($account->balance ?? 0) + $creditAmount, 2);
                        $account->save();

                        $ledger = new UserLedger();
                        $ledger->user_id = $account->id;
                        $ledger->reason = 'admin_bulk_reward_credit';
                        $ledger->perticulation = $reason;
                        $ledger->amount = $creditAmount;
                        $ledger->credit = $creditAmount;
                        $ledger->debit = 0;
                        $ledger->status = 'approved';
                        $ledger->save();
                    }

                    if ($giftPackage) {
                        $validityDays = (int) $giftPackage->validity;
                        $commissionTotal = ProductEarnings::cycleTotal((float) $giftPackage->commission_with_avg_amount);
                        $dailyIncome = $commissionTotal / $validityDays;

                        $purchase = new Purchase();
                        $purchase->user_id = $account->id;
                        $purchase->package_id = $giftPackage->id;
                        $purchase->amount = 0;
                        $purchase->daily_income = $dailyIncome;
                        $purchase->hourly = $dailyIncome / 24;
                        $purchase->total_income_snapshot = round($commissionTotal, 2);
                        $purchase->paid_cycles = 0;
                        $purchase->total_cycles_snapshot = $validityDays;
                        $purchase->scheduleDailyEarningsFrom(now(), $validityDays);
                        $purchase->status = 'active';
                        $purchase->is_admin_gift = true;
                        $purchase->gifted_by_admin_id = $adminId;
                        $purchase->gift_reason = $reason;
                        $purchase->note = 'Produit offert par un administrateur; aucune somme n’a été débitée.';
                        $purchase->save();
                    }

                    if ($markPromoters && !(bool) $account->is_promoter) {
                        $account->is_promoter = true;
                        $account->save();
                    }
                }
            }, 3);
        } catch (\DomainException $exception) {
            return back()->withErrors(['account_numbers' => $exception->getMessage()])->withInput();
        }

        $actions = [];
        if ($creditFcfa !== null) {
            $actions[] = number_format($creditFcfa, 0, ',', ' ') . ' FCFA crédités par compte';
        }
        if ($package) {
            $actions[] = 'produit « ' . $package->name . ' » offert';
        }
        if ($markPromoters) {
            $actions[] = 'statut Promoteur activé';
        }

        return redirect()
            ->route('admin.console.users.index')
            ->with('success', count($userIds) . ' compte(s) traité(s) : ' . implode(' · ', $actions) . '.');
    }

    public function updateWithdrawalAccess(Request $request, int $user)
    {
        $data = $request->validate([
            'withdrawal_access' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $account = User::findOrFail($user);
        $account->withdrawals_blocked = !(bool) $data['withdrawal_access'];
        $account->withdrawal_block_reason = $account->withdrawals_blocked ? $data['reason'] : null;
        $account->save();

        return back()->with('success', 'L’accès aux retraits a été mis à jour.');
    }

    public function updateWithdrawalInviteGate(Request $request, int $user)
    {
        $data = $request->validate([
            'required' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
        ]);

        $account = User::findOrFail($user);
        $account->withdrawal_requires_invite = (bool) $data['required'];
        $account->save();

        return back()->with('success', $account->withdrawal_requires_invite
            ? 'Le retrait sera bloqué jusqu’à l’investissement d’un filleul direct.'
            : 'La condition d’investissement d’un filleul a été désactivée.');
    }

    public function updatePromoter(Request $request, int $user)
    {
        $data = $request->validate([
            'promoter' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $account = User::findOrFail($user);
        $account->is_promoter = (bool) $data['promoter'];
        $account->save();

        return back()->with('success', 'Le statut promoteur a été mis à jour.');
    }

    public function resetUserPassword(Request $request, int $user)
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $account = User::findOrFail($user);
        $account->password = Hash::make($data['password']);
        $account->save();

        return back()->with('success', 'Le nouveau mot de passe a été enregistré.');
    }

    public function updateUserBank(Request $request, int $user)
    {
        $account = User::findOrFail($user);
        $operatorCatalog = app(WithdrawalOperatorCatalog::class);
        $operators = collect($operatorCatalog->forPhoneCode($account->phone_code ?? null));
        $operatorCodes = $operators
            ->pluck('code')
            ->all();
        $data = $request->validate([
            'realname' => ['required', 'string', 'max:150'],
            'gateway_method' => ['required', Rule::in($operatorCodes)],
            'gateway_address' => ['required', 'string', 'max:120'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $operator = $operators
            ->firstWhere('code', $data['gateway_method']);

        $account->bank_name = $operator['name'] ?? 'Compte de retrait';
        $account->realname = $data['realname'];
        $account->gateway_method = $data['gateway_method'];
        $account->gateway_address = $data['gateway_address'];
        $account->save();

        return back()->with('success', 'Le moyen de retrait du compte a été mis à jour pour les prochaines demandes.');
    }

    public function giftProduct(Request $request, int $user)
    {
        $data = $request->validate([
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        try {
            DB::transaction(function () use ($user, $data) {
            $account = User::whereKey($user)->lockForUpdate()->firstOrFail();
            $package = Package::where('status', 'active')->whereKey($data['package_id'])->lockForUpdate()->firstOrFail();
            $validityDays = (int) ($package->validity ?? 0);
            if ($validityDays < 1) {
                throw new \DomainException('La durée de ce produit doit être configurée avant de l’attribuer.');
            }

            $commissionTotal = ProductEarnings::cycleTotal((float) ($package->commission_with_avg_amount ?? 0));
            $dailyIncome = $validityDays > 0 ? $commissionTotal / $validityDays : 0;
            $purchase = new Purchase();
            $purchase->user_id = $account->id;
            $purchase->package_id = $package->id;
            $purchase->amount = 0;
            $purchase->daily_income = $dailyIncome;
            $purchase->hourly = $dailyIncome / 24;
            $purchase->total_income_snapshot = round($commissionTotal, 2);
            $purchase->paid_cycles = 0;
            $purchase->total_cycles_snapshot = $validityDays;
            $purchase->scheduleDailyEarningsFrom(now(), $validityDays);
            $purchase->status = 'active';
            $purchase->is_admin_gift = true;
            $purchase->gifted_by_admin_id = auth('admin')->id();
            $purchase->gift_reason = $data['reason'];
            $purchase->note = 'Produit offert par un administrateur; aucune somme n’a été débitée.';
            $purchase->save();
            });
        } catch (\DomainException $exception) {
            return back()->withErrors(['package_id' => $exception->getMessage()]);
        }

        return back()->with('success', 'Le produit a été offert sans mouvement de dépôt ou de débit.');
    }

    public function revokeGift(Request $request, int $user, int $purchase)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        try {
            DB::transaction(function () use ($user, $purchase, $data) {
            $purchaseRecord = Purchase::where('user_id', $user)
                ->whereKey($purchase)
                ->lockForUpdate()
                ->firstOrFail();
            if (!($purchaseRecord->is_admin_gift ?? false)) {
                throw new \DomainException('Seuls les produits attribués par l’administration peuvent être révoqués ici.');
            }
            $purchaseRecord->status = 'inactive';
            $purchaseRecord->revoked_by_admin_id = auth('admin')->id();
            $purchaseRecord->revoked_at = now();
            $purchaseRecord->revocation_reason = $data['reason'];
            $purchaseRecord->save();
            });
        } catch (\DomainException $exception) {
            return back()->withErrors(['purchase' => $exception->getMessage()]);
        }

        return back()->with('success', 'Le produit offert a été désactivé; son historique est conservé.');
    }

    private function countryOptions()
    {
        $defaults = [
            'BJ' => ['name' => 'Bénin', 'phone_code' => '+229', 'currency' => 'XOF'],
            'TG' => ['name' => 'Togo', 'phone_code' => '+228', 'currency' => 'XOF'],
            'CI' => ['name' => 'Côte d’Ivoire', 'phone_code' => '+225', 'currency' => 'XOF'],
            'CM' => ['name' => 'Cameroun', 'phone_code' => '+237', 'currency' => 'XAF'],
        ];

        $saved = Schema::hasTable('payment_countries')
            ? PaymentCountry::all()->keyBy('country_code')
            : collect();

        return collect($defaults)->map(function (array $default, string $code) use ($saved) {
            $row = $saved->get($code);
            $isActive = $row ? (bool) $row->is_active : true;

            return (object) [
                'id' => $code,
                'country_code' => $code,
                'name' => $row->name ?? $default['name'],
                'phone_code' => $row->phone_code ?? $default['phone_code'],
                'currency' => $row->currency ?? $default['currency'],
                'is_active' => $isActive,
                'status' => $isActive ? 'active' : 'inactive',
            ];
        })->values();
    }

    private function sumAmount($query, string $column, array $statuses): float
    {
        $values = $query->whereIn('status', $statuses)->pluck($column);

        return (float) $values->sum(function ($value) {
            return is_numeric($value) ? (float) $value : 0;
        });
    }
}
