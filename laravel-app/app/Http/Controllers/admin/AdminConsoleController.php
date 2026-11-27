<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\Commission;
use App\Models\Package;
use App\Models\PaymentCountry;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserLedger;
use App\Models\Withdrawal;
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
            'country' => ['nullable', 'string', Rule::in($this->countryOptions()->pluck('id')->all())],
        ]);

        $countries = $this->countryOptions();
        $filters = [
            'from' => $request->input('from', now()->startOfMonth()->toDateString()),
            'to' => $request->input('to', now()->toDateString()),
            'country' => $request->input('country'),
        ];
        $from = Carbon::parse($filters['from'])->startOfDay();
        $to = Carbon::parse($filters['to'])->endOfDay();
        $phoneCode = $countries->firstWhere('id', $filters['country'])?->phone_code;

        $allUsersQuery = User::query();
        $newUsersQuery = User::query()->whereBetween('created_at', [$from, $to]);
        if ($phoneCode) {
            $allUsersQuery->where('phone_code', $phoneCode);
            $newUsersQuery->where('phone_code', $phoneCode);
        }

        $userIds = User::query()
            ->when($phoneCode, fn ($query) => $query->where('phone_code', $phoneCode))
            ->select('id');

        $depositsQuery = Deposit::query()
            ->whereBetween('created_at', [$from, $to])
            ->whereIn('user_id', $userIds);
        $withdrawalsQuery = Withdrawal::query()
            ->whereBetween('created_at', [$from, $to])
            ->whereIn('user_id', $userIds);

        $stats = [
            'users' => (clone $allUsersQuery)->count(),
            'new_users' => (clone $newUsersQuery)->count(),
            'pending_deposits' => (clone $depositsQuery)->whereIn('status', ['pending', 'inactive'])->count(),
            'pending_withdrawals' => (clone $withdrawalsQuery)->whereIn('status', ['pending', 'processing'])->count(),
            'deposits_total' => $this->sumAmount(clone $depositsQuery, 'amount', ['approved', 'active']),
            'withdrawals_total' => $this->sumAmount(clone $withdrawalsQuery, 'amount', ['approved']),
        ];

        $recentUsers = (clone $newUsersQuery)->orderByDesc('id')->limit(8)->get();
        $recentDeposits = (clone $depositsQuery)->with('user')->orderByDesc('id')->limit(8)->get();
        $recentWithdrawals = (clone $withdrawalsQuery)->with('user')->orderByDesc('id')->limit(8)->get();

        return view('admin.console.dashboard', compact(
            'stats',
            'filters',
            'countries',
            'recentUsers',
            'recentDeposits',
            'recentWithdrawals'
        ));
    }

    public function users(Request $request)
    {
        $countries = $this->countryOptions();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:active,inactive'],
            'country' => ['nullable', 'string', Rule::in($countries->pluck('id')->all())],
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

        if (!empty($filters['country'])) {
            $phoneCode = $countries->firstWhere('id', $filters['country'])?->phone_code;
            if ($phoneCode) {
                $query->where('phone_code', $phoneCode);
            }
        }

        $users = $query->paginate(25)->withQueryString();
        $users->getCollection()->each(function (User $user) use ($countries) {
            $country = $countries->firstWhere('phone_code', $user->phone_code);
            $user->country = (object) ['name' => $country->name ?? '—'];
        });

        return view('admin.console.users.index', compact('users', 'filters', 'countries'));
    }

    public function user(int $user)
    {
        $user = User::findOrFail($user);
        $canManageUsers = in_array(auth('admin')->user()->access_level ?? 'support', ['super_admin', 'operations'], true);
        $countryName = config('countries.phone_codes.' . ($user->phone_code ?? ''), 'Pays non reconnu');
        $withdrawalOperators = collect(config('countries.withdrawal_operators.' . ($user->phone_code ?? ''), []));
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
            'countryName',
            'withdrawalOperators'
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
        $operatorCodes = collect(config('countries.withdrawal_operators.' . ($account->phone_code ?? ''), []))
            ->pluck('code')
            ->all();
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:150'],
            'realname' => ['required', 'string', 'max:150'],
            'gateway_method' => ['required', Rule::in($operatorCodes)],
            'gateway_address' => ['required', 'string', 'max:120'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $account->bank_name = $data['bank_name'];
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

            $maxPurchases = max(1, (int) ($package->max_purchase_limit ?? 1));
            $alreadyPurchased = Purchase::where('user_id', $account->id)
                ->where('package_id', $package->id)
                ->where('status', 'active')
                ->count();
            if ($alreadyPurchased >= $maxPurchases) {
                throw new \DomainException('La limite de produits actifs de cette catégorie est déjà atteinte.');
            }

            $commissionTotal = max(0, (float) ($package->commission_with_avg_amount ?? 0));
            $dailyIncome = $validityDays > 0 ? $commissionTotal / $validityDays : 0;
            $purchase = new Purchase();
            $purchase->user_id = $account->id;
            $purchase->package_id = $package->id;
            $purchase->amount = 0;
            $purchase->daily_income = $dailyIncome;
            $purchase->hourly = $dailyIncome / 24;
            $purchase->date = now()->addHours(24);
            $purchase->validity = now()->addDays($validityDays);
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
