<?php

namespace App\Services;

use App\Models\User;
use DomainException;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserDeletionService
{
    private const USER_OWNED_RECORDS = [
        'purchases' => 'Achats',
        'deposits' => 'Dépôts',
        'withdrawals' => 'Retraits',
        'user_ledgers' => 'Journaux de solde',
        'bonus_ledgers' => 'Récompenses et codes',
        'commissions' => 'Commissions',
        'fund_invests' => 'Investissements de fonds',
        'minings' => 'Historique de minage',
        'lucky_ledgers' => 'Récompenses du jeu',
        'checkins' => 'Pointages',
    ];

    private const TERMINAL_DEPOSIT_STATUSES = [
        'approved', 'active', 'failed', 'rejected', 'cancelled', 'canceled',
        'refunded', 'closed', 'paid', 'completed',
    ];

    private const TERMINAL_WITHDRAWAL_STATUSES = [
        'approved', 'rejected', 'failed', 'cancelled', 'canceled',
        'refunded', 'closed', 'paid', 'completed',
    ];

    private const TERMINAL_PROVIDER_STATUSES = [
        'approved', 'rejected', 'failed', 'cancelled', 'canceled',
        'refunded', 'closed', 'paid', 'completed',
    ];

    public function preview(User $user): array
    {
        $ownedRecords = [];
        foreach (self::USER_OWNED_RECORDS as $table => $label) {
            $ownedRecords[$label] = $this->countByUser($table, (int) $user->id);
        }

        return [
            'owned_records' => $ownedRecords,
            'access_tokens' => $this->countMorphRecords(
                'personal_access_tokens',
                'tokenable_type',
                'tokenable_id',
                $user
            ),
            'password_reset_records' => $this->countPasswordResetRecords((string) $user->email),
            'notifications' => $this->countMorphRecords(
                'notifications',
                'notifiable_type',
                'notifiable_id',
                $user
            ),
            'referral_links' => filled($user->ref_id)
                ? DB::table('users')
                    ->where('ref_by', (string) $user->ref_id)
                    ->where('id', '<>', $user->id)
                    ->count()
                : 0,
            'ledger_source_references' => $this->countLedgerSourceReferences((int) $user->id),
            'pending_deposits' => $this->countUnsettledOperations(
                'deposits',
                (int) $user->id,
                self::TERMINAL_DEPOSIT_STATUSES
            ),
            'pending_withdrawals' => $this->countUnsettledOperations(
                'withdrawals',
                (int) $user->id,
                self::TERMINAL_WITHDRAWAL_STATUSES
            ),
        ];
    }

    public function auditReference(int|string $userId): string
    {
        return hash_hmac(
            'sha256',
            'deleted-user:' . (string) $userId,
            (string) config('app.key')
        );
    }

    public function auditDetails(array $preview): array
    {
        return [
            'owned_records' => $preview['owned_records'] ?? [],
            'access_tokens' => (int) ($preview['access_tokens'] ?? 0),
            'password_reset_records' => (int) ($preview['password_reset_records'] ?? 0),
            'notifications' => (int) ($preview['notifications'] ?? 0),
            'referral_links' => (int) ($preview['referral_links'] ?? 0),
            'ledger_source_references' => (int) ($preview['ledger_source_references'] ?? 0),
            'pending_deposits' => (int) ($preview['pending_deposits'] ?? 0),
            'pending_withdrawals' => (int) ($preview['pending_withdrawals'] ?? 0),
        ];
    }

    public function delete(User $user, Request $request): array
    {
        return DB::transaction(function () use ($user, $request): array {
            if (!Schema::hasTable('admin_audit_logs')) {
                throw new DomainException('La suppression est bloquée car le journal de sécurité n’est pas installé.');
            }

            $account = User::query()->lockForUpdate()->findOrFail($user->id);
            $preview = $this->preview($account);
            $request->attributes->set('admin_audit_deleted_records', $this->auditDetails($preview));

            if ($preview['pending_deposits'] > 0 || $preview['pending_withdrawals'] > 0) {
                throw new DomainException(
                    'Suppression bloquée : traitez d’abord les dépôts et retraits en attente.'
                );
            }

            $deletedRecords = [];
            foreach (self::USER_OWNED_RECORDS as $table => $label) {
                $deletedRecords[$label] = $this->deleteByUser($table, (int) $account->id);
            }

            $accessTokens = $this->deleteMorphRecords(
                'personal_access_tokens',
                'tokenable_type',
                'tokenable_id',
                $account
            );
            $passwordResetRecords = $this->deletePasswordResetRecords((string) $account->email);
            $notifications = $this->deleteMorphRecords(
                'notifications',
                'notifiable_type',
                'notifiable_id',
                $account
            );

            $referralLinksNeutralized = 0;
            if (filled($account->ref_id)) {
                $referralLinksNeutralized = DB::table('users')
                    ->where('ref_by', (string) $account->ref_id)
                    ->where('id', '<>', $account->id)
                    ->update(['ref_by' => '']);
            }

            $ledgerSourceReferencesDetached = 0;
            if (
                Schema::hasTable('user_ledgers')
                && Schema::hasColumn('user_ledgers', 'get_balance_from_user_id')
            ) {
                $ledgerSourceReferencesDetached = DB::table('user_ledgers')
                    ->where('user_id', '<>', $account->id)
                    ->where('get_balance_from_user_id', $account->id)
                    ->update(['get_balance_from_user_id' => null]);
            }

            if (!$account->delete()) {
                throw new DomainException('Le compte n’a pas pu être supprimé. Aucune suppression n’a été validée.');
            }

            $auditDetails = [
                'owned_records' => $deletedRecords,
                'access_tokens' => $accessTokens,
                'password_reset_records' => $passwordResetRecords,
                'notifications' => $notifications,
                'referral_links_neutralized' => $referralLinksNeutralized,
                'ledger_source_references_detached' => $ledgerSourceReferencesDetached,
            ];
            $request->attributes->set('admin_audit_deleted_records', $auditDetails);

            return $auditDetails;
        }, 3);
    }

    private function countByUser(string $table, int $userId): int
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'user_id')) {
            return 0;
        }

        return (int) DB::table($table)->where('user_id', $userId)->count();
    }

    private function deleteByUser(string $table, int $userId): int
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'user_id')) {
            return 0;
        }

        return DB::table($table)->where('user_id', $userId)->delete();
    }

    private function countMorphRecords(string $table, string $typeColumn, string $idColumn, User $user): int
    {
        if (!$this->hasMorphColumns($table, $typeColumn, $idColumn)) {
            return 0;
        }

        return (int) DB::table($table)
            ->where($typeColumn, $user->getMorphClass())
            ->where($idColumn, $user->getKey())
            ->count();
    }

    private function deleteMorphRecords(string $table, string $typeColumn, string $idColumn, User $user): int
    {
        if (!$this->hasMorphColumns($table, $typeColumn, $idColumn)) {
            return 0;
        }

        return DB::table($table)
            ->where($typeColumn, $user->getMorphClass())
            ->where($idColumn, $user->getKey())
            ->delete();
    }

    private function hasMorphColumns(string $table, string $typeColumn, string $idColumn): bool
    {
        return Schema::hasTable($table)
            && Schema::hasColumn($table, $typeColumn)
            && Schema::hasColumn($table, $idColumn);
    }

    private function countPasswordResetRecords(string $email): int
    {
        $count = 0;
        foreach (['password_reset_tokens', 'password_resets'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'email')) {
                $count += (int) DB::table($table)->where('email', $email)->count();
            }
        }

        return $count;
    }

    private function deletePasswordResetRecords(string $email): int
    {
        $deleted = 0;
        foreach (['password_reset_tokens', 'password_resets'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'email')) {
                $deleted += DB::table($table)->where('email', $email)->delete();
            }
        }

        return $deleted;
    }

    private function countLedgerSourceReferences(int $userId): int
    {
        if (
            !Schema::hasTable('user_ledgers')
            || !Schema::hasColumn('user_ledgers', 'get_balance_from_user_id')
        ) {
            return 0;
        }

        return (int) DB::table('user_ledgers')
            ->where('user_id', '<>', $userId)
            ->where('get_balance_from_user_id', $userId)
            ->count();
    }

    private function countUnsettledOperations(string $table, int $userId, array $terminalStatuses): int
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'user_id') || !Schema::hasColumn($table, 'status')) {
            return 0;
        }

        return (int) DB::table($table)
            ->where('user_id', $userId)
            ->where(function (Builder $query) use ($table, $terminalStatuses): void {
                $query->whereNotIn(DB::raw("LOWER(COALESCE(status, ''))"), $terminalStatuses);

                if (Schema::hasColumn($table, 'provider_status')) {
                    $query->orWhere(function (Builder $providerQuery): void {
                        $providerQuery
                            ->whereNotNull('provider_status')
                            ->where('provider_status', '<>', '')
                            ->whereNotIn(
                                DB::raw('LOWER(provider_status)'),
                                self::TERMINAL_PROVIDER_STATUSES
                            );
                    });
                }
            })
            ->count();
    }
}
