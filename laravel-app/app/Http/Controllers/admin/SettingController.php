<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    public $route = 'admin.setting';
    public function index()
    {
        $data = Setting::query()->first();
        return view('admin.pages.setting.index', compact('data'));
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
            'checkin' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'registration_bonus' => ['required', 'numeric', 'min:0', 'max:1000000000'],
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
        if (
            (float) $data['maximum_recharge'] > 0
            && (float) $data['maximum_recharge'] < (float) $data['minimum_recharge']
        ) {
            return back()->withErrors(['maximum_recharge' => 'Le maximum de dépôt doit être supérieur au minimum.'])->withInput();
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
        $model->checkin = fcfa_to_usd((float) $data['checkin']);
        $model->registration_bonus = fcfa_to_usd((float) $data['registration_bonus']);
        $model->total_member_register_reword_amount = fcfa_to_usd((float) $data['total_member_register_reword_amount']);
        $model->total_member_register_reword = $data['total_member_register_reword'];
        $model->minimum_recharge = fcfa_to_usd((float) $data['minimum_recharge']);
        $model->maximum_recharge = fcfa_to_usd((float) $data['maximum_recharge']);

        $model->channel = $data['channel'] ?? null;
        $model->telegram = $data['telegram'] ?? null;

        $model->save();
        return redirect()->route($this->route.'.index')->with('success', 'Settings Updated Successfully.');
    }
}
