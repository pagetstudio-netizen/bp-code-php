<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Rebate;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RebateController extends Controller
{
    public $route = 'admin.rebate';
    public function index()
    {
        $data = Rebate::query()->first();
        if (!$data) {
            $data = new Rebate();
            $data->team_commission1 = 30;
            $data->team_commission2 = 3;
            $data->team_commission3 = 2;
            $data->interest_commission1 = 0;
            $data->interest_commission2 = 0;
            $data->interest_commission3 = 0;
        }

        return view('admin.pages.rebate', compact('data'));
    }

    public function insert_or_update(Request $request)
    {
        $data = $request->validate([
            'team_commission1' => ['required', 'numeric', 'min:0', 'max:100'],
            'team_commission2' => ['required', 'numeric', 'min:0', 'max:100'],
            'team_commission3' => ['required', 'numeric', 'min:0', 'max:100'],
            'interest_commission1' => ['required', 'numeric', 'min:0', 'max:100'],
            'interest_commission2' => ['required', 'numeric', 'min:0', 'max:100'],
            'interest_commission3' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
        if (
            (float) $data['team_commission1'] + (float) $data['team_commission2'] + (float) $data['team_commission3'] > 100
            || (float) $data['interest_commission1'] + (float) $data['interest_commission2'] + (float) $data['interest_commission3'] > 100
        ) {
            return back()->withErrors(['team_commission1' => 'Le total des taux par catégorie ne peut pas dépasser 100 %.'])->withInput();
        }

        $model = Rebate::query()->first() ?? new Rebate();
        $model->team_commission1 = $data['team_commission1'];
        $model->team_commission2 = $data['team_commission2'];
        $model->team_commission3 = $data['team_commission3'];
        $model->interest_commission1 = $data['interest_commission1'];
        $model->interest_commission2 = $data['interest_commission2'];
        $model->interest_commission3 = $data['interest_commission3'];

        $model->save();
        return redirect()->route($this->route.'.index')->with('success', 'Rebate Updated Successfully.');
    }
}
