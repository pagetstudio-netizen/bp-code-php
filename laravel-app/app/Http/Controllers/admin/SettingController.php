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
        $data = Setting::find(1);
        return view('admin.pages.setting.index', compact('data'));
    }

    public function insert_or_update(Request $request)
    {
        $data = $request->validate([
            'logo' => ['nullable', 'image', 'max:5120'],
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

        $model = Setting::findOrFail(1);

        $path = uploadImage(false ,$request, 'logo', 'upload/logo/', 200, 200 ,$model->logo);
        $model->logo = $path ?? $model->logo;

        $model->withdraw_charge = $data['withdraw_charge'];
        $model->minimum_withdraw = $data['minimum_withdraw'];
        $model->maximum_withdraw = $data['maximum_withdraw'];
        $model->w_time_status = $data['w_time_status'];
        $model->checkin = $data['checkin'];
        $model->registration_bonus = $data['registration_bonus'];
        $model->total_member_register_reword_amount = $data['total_member_register_reword_amount'];
        $model->total_member_register_reword = $data['total_member_register_reword'];
        $model->minimum_recharge = $data['minimum_recharge'];
        $model->maximum_recharge = $data['maximum_recharge'];

        $model->channel = $data['channel'] ?? null;
        $model->telegram = $data['telegram'] ?? null;

        $model->update();
        return redirect()->route($this->route.'.index')->with('success', 'Settings Updated Successfully.');
    }
}
