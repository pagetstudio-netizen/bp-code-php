<?php

namespace App\Http\Controllers\user;

use App\Http\Controllers\Controller;
use App\Models\Checkin;
use App\Models\Commission;
use App\Models\Deposit;
use App\Models\Improvment;
use App\Models\LuckyLedger;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserLedger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TeamController extends Controller
{
    //
    public function team(){
        $user = Auth::user();

        $first_level_users = User::where('ref_by', $user->ref_id)->get();
        $second_level_users = User::whereIn('ref_by', $first_level_users->pluck('ref_id'))->get();
        $third_level_users = User::whereIn('ref_by', $second_level_users->pluck('ref_id'))->get();
        $team_size = $first_level_users->count() + $second_level_users->count() + $third_level_users->count();

        $commissionTotals = UserLedger::where('user_id', $user->id)
            ->where('reason', 'commission')
            ->whereIn('step', ['first', 'second', 'third'])
            ->selectRaw('step, COALESCE(SUM(CAST(amount AS DECIMAL(20, 2))), 0) AS commission_total')
            ->groupBy('step')
            ->pluck('commission_total', 'step');
        $levelTotalCommission1 = (float) $commissionTotals->get('first', 0);
        $levelTotalCommission2 = (float) $commissionTotals->get('second', 0);
        $levelTotalCommission3 = (float) $commissionTotals->get('third', 0);
        $teamTotalCommission = $levelTotalCommission1 + $levelTotalCommission2 + $levelTotalCommission3;

        $levels = [
            [
                'number' => 1,
                'rate' => 30,
                'count' => $first_level_users->count(),
                'commission' => $levelTotalCommission1,
            ],
            [
                'number' => 2,
                'rate' => 3,
                'count' => $second_level_users->count(),
                'commission' => $levelTotalCommission2,
            ],
            [
                'number' => 3,
                'rate' => 2,
                'count' => $third_level_users->count(),
                'commission' => $levelTotalCommission3,
            ],
        ];

        return view('app.main.team.index', compact('team_size', 'teamTotalCommission', 'levels'));
    }

    public function share()
    {
        $user = Auth::user();
        $firstLevelUsers = User::where('ref_by', $user->ref_id)->get(['id', 'ref_id']);
        $secondLevelUsers = User::whereIn('ref_by', $firstLevelUsers->pluck('ref_id'))->get(['id', 'ref_id']);
        $thirdLevelCount = User::whereIn('ref_by', $secondLevelUsers->pluck('ref_id'))->count();
        $teamSize = $firstLevelUsers->count() + $secondLevelUsers->count() + $thirdLevelCount;

        $totalCommission = UserLedger::where('user_id', $user->id)
            ->where('reason', 'commission')
            ->whereIn('step', ['first', 'second', 'third'])
            ->sum('amount');
        $invitationLink = url('/register') . '?shareCode=' . urlencode((string) $user->ref_id);

        return view('app.main.team.share', compact('teamSize', 'totalCommission', 'invitationLink'));
    }

    public function income()
    {
        return  view('app.main.income');
    }
    public function level($level = null)
    {
        abort_unless(in_array((int) $level, [1, 2, 3], true), 404);

        $owner = Auth::user();
        $firstLevelUsers = User::where('ref_by', $owner->ref_id)->get();
        $secondLevelUsers = User::whereIn('ref_by', $firstLevelUsers->pluck('ref_id'))->get();
        $thirdLevelUsers = User::whereIn('ref_by', $secondLevelUsers->pluck('ref_id'))->get();

        $users = match ((int) $level) {
            1 => $firstLevelUsers,
            2 => $secondLevelUsers,
            3 => $thirdLevelUsers,
        };
        $commissionRate = match ((int) $level) {
            1 => 30,
            2 => 3,
            3 => 2,
        };

        $userIds = $users->pluck('id');
        $todayStats = Deposit::whereIn('user_id', $userIds)
            ->where('status', 'approved')
            ->whereDate('created_at', Carbon::today())
            ->selectRaw('COUNT(*) AS recharge_count, COALESCE(SUM(CAST(amount AS DECIMAL(20, 2))), 0) AS recharge_total')
            ->first();

        $depositStats = Deposit::whereIn('user_id', $userIds)
            ->where('status', 'approved')
            ->selectRaw('user_id, COALESCE(SUM(CAST(amount AS DECIMAL(20, 2))), 0) AS recharge_total')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $directTeamCounts = User::whereIn('ref_by', $users->pluck('ref_id'))
            ->selectRaw('ref_by, COUNT(*) AS member_count')
            ->groupBy('ref_by')
            ->pluck('member_count', 'ref_by');

        $users = $users->map(function ($member) use ($depositStats, $directTeamCounts) {
            $phoneCode = preg_replace('/\D+/', '', (string) $member->phone_code);
            $phoneNumber = preg_replace('/\D+/', '', (string) $member->phone);

            if ($phoneNumber !== '') {
                $prefix = $phoneCode !== '' ? $phoneCode : substr($phoneNumber, 0, min(2, strlen($phoneNumber)));
                $remainingNumber = $phoneCode !== '' ? $phoneNumber : substr($phoneNumber, strlen($prefix));
                $visibleEnding = strlen($remainingNumber) > 2 ? substr($remainingNumber, -2) : $remainingNumber;
                $member->masked_phone = '+' . $prefix . str_repeat('*', max(3, strlen($remainingNumber) - strlen($visibleEnding))) . $visibleEnding;
            } else {
                $member->masked_phone = $member->username ?: ($member->name ?: 'Membre');
            }

            $memberDeposits = $depositStats->get($member->id);
            $member->direct_team_size = (int) $directTeamCounts->get($member->ref_id, 0);
            $member->recharge_total = (float) ($memberDeposits->recharge_total ?? 0);

            return $member;
        });

        $todayRechargeTotal = (float) ($todayStats->recharge_total ?? 0);
        $todayRechargeCount = (int) ($todayStats->recharge_count ?? 0);

        return view('app.main.team.level', compact(
            'users',
            'level',
            'commissionRate',
            'todayRechargeTotal',
            'todayRechargeCount'
        ));
    }
}