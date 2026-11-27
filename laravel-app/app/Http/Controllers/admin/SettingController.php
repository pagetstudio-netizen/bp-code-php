<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Rebate;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    public $route = 'admin.setting';
    public function index()
    {
        $data = Setting::query()->first();
        $rebate = Rebate::query()->first();
        if (!$rebate) {
            $rebate = new Rebate();
            $rebate->team_commission1 = 30;
            $rebate->team_commission2 = 3;
            $rebate->team_commission3 = 2;
            $rebate->interest_commission1 = 0;
            $rebate->interest_commission2 = 0;
            $rebate->interest_commission3 = 0;
        }

        return view('admin.pages.setting.index', compact('data', 'rebate'));
    }

    public function insert_or_update(Request $request)
    {
        $existingSetting = Setting::query()->first();
        $data = $request->validate([
            'logo' => [$existingSetting ? 'nullable' : 'required', 'image', 'max:5120'],
            'withdraw_charge' => ['required', 'numeric', 'min:0', 'max:100'],
            'minimum_withdraw' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'maximum_withdraw' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'w_time_status' => ['required', 'in:active,inactive'],
            'withdrawal_start_time' => ['required', 'date_format:H:i'],
            'withdrawal_end_time' => ['required', 'date_format:H:i'],
            'withdrawal_daily_limit' => ['required', 'integer', 'min:1', 'max:100'],
            'checkin' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'registration_bonus' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'team_commission1' => ['required', 'numeric', 'min:0', 'max:100'],
            'team_commission2' => ['required', 'numeric', 'min:0', 'max:100'],
            'team_commission3' => ['required', 'numeric', 'min:0', 'max:100'],
            'total_member_register_reword_amount' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'total_member_register_reword' => ['required', 'integer', 'min:0', 'max:1000000'],
            'minimum_recharge' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'maximum_recharge' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'channel' => ['nullable', 'string', 'max:255'],
            'telegram' => ['nullable', 'url', 'max:255'],
        ]);
        if (
            (float) $data['maximum_withdraw'] > 0
            && (float) $data['maximum_withdraw'] < (float) $data['minimum_withdraw']
        ) {
            return back()->withErrors(['maximum_withdraw' => 'Le maximum de retrait doit être supérieur au minimum.'])->withInput();
        }
        if ($data['withdrawal_start_time'] >= $data['withdrawal_end_time']) {
            return back()->withErrors([
                'withdrawal_end_time' => 'L’heure de fin doit être après l’heure de début.',
            ])->withInput();
        }
        if (
            (float) $data['maximum_recharge'] > 0
            && (float) $data['maximum_recharge'] < (float) $data['minimum_recharge']
        ) {
            return back()->withErrors(['maximum_recharge' => 'Le maximum de dépôt doit être supérieur au minimum.'])->withInput();
        }
        if (
            (float) $data['team_commission1']
            + (float) $data['team_commission2']
            + (float) $data['team_commission3'] > 100
        ) {
            return back()->withErrors([
                'team_commission1' => 'Le total des commissions de parrainage ne peut pas dépasser 100 %.',
            ])->withInput();
        }

        $model = $existingSetting ?? new Setting();

        $path = uploadImage(false ,$request, 'logo', 'upload/logo/', 200, 200 ,$model->logo);
        $model->logo = $path ?? $model->logo;
        if (!$model->exists) {
            $model->favicon = $model->logo;
            $model->site_name = 'BCB Farms';
            $model->site_title = 'BCB Farms';
        }

        $model->withdraw_charge = $data['withdraw_charge'];
        $model->minimum_withdraw = fcfa_to_usd((float) $data['minimum_withdraw']);
        $model->maximum_withdraw = fcfa_to_usd((float) $data['maximum_withdraw']);
        $model->w_time_status = $data['w_time_status'];
        $model->withdrawal_start_time = $data['withdrawal_start_time'];
        $model->withdrawal_end_time = $data['withdrawal_end_time'];
        $model->withdrawal_daily_limit = $data['withdrawal_daily_limit'];
        $model->checkin = fcfa_to_usd((float) $data['checkin']);
        $model->registration_bonus = round(fcfa_to_usd((float) $data['registration_bonus']), 4);
        $model->total_member_register_reword_amount = fcfa_to_usd((float) $data['total_member_register_reword_amount']);
        $model->total_member_register_reword = $data['total_member_register_reword'];
        $model->minimum_recharge = fcfa_to_usd((float) $data['minimum_recharge']);
        $model->maximum_recharge = fcfa_to_usd((float) $data['maximum_recharge']);

        $model->channel = $data['channel'] ?? null;
        $model->telegram = $data['telegram'] ?? null;

        DB::transaction(function () use ($model, $data) {
            $model->save();

            $rebate = Rebate::query()->first() ?? new Rebate();
            $rebate->team_commission1 = $data['team_commission1'];
            $rebate->team_commission2 = $data['team_commission2'];
            $rebate->team_commission3 = $data['team_commission3'];
            $rebate->interest_commission1 ??= 0;
            $rebate->interest_commission2 ??= 0;
            $rebate->interest_commission3 ??= 0;
            $rebate->save();
        }, 3);

        return redirect()->route($this->route.'.index')->with('success', 'Settings Updated Successfully.');
    }
}
