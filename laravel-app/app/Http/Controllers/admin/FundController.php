<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\AdminPpayprosPayout;
use App\Models\Fund;
use App\Models\Package;
use App\Services\Ppaypros\PpayprosClient;
use App\Services\WithdrawalOperatorCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class FundController extends Controller
{
    public $route = 'admin.fund';
    public function index(PpayprosClient $client, WithdrawalOperatorCatalog $operatorCatalog)
    {
        $funds = Fund::get();
        $countries = collect(config('ppaypros.countries', []))
            ->map(function (array $country, string $countryCode) use ($client, $operatorCatalog) {
                $country['country_code'] = $countryCode;
                $country['configured'] = $client->isConfigured($countryCode);
                $country['payout_operators'] = collect($operatorCatalog->forCountryCode($countryCode))
                    ->mapWithKeys(fn (array $operator) => [$operator['code'] => $operator['name']])
                    ->all();

                return $country;
            });
        $payoutHistoryAvailable = Schema::hasTable('admin_ppaypros_payouts');
        $payouts = $payoutHistoryAvailable
            ? AdminPpayprosPayout::query()->latest('id')->limit(30)->get()
            : collect();
        $requestToken = (string) Str::uuid();
        $canSendPayouts = $payoutHistoryAvailable && auth('admin')->user()?->access_level === 'super_admin';
        $balanceResult = session('ppaypros_balance_result');

        return view('admin.pages.fund.index', compact(
            'funds',
            'countries',
            'payouts',
            'payoutHistoryAvailable',
            'requestToken',
            'canSendPayouts',
            'balanceResult'
        ));
    }
    public function create($id=null)
    {
        $data = null;
        if ($id){
            $data = Fund::find($id);
        }
        return view('admin.pages.fund.insert', compact('data'));
    }

    public function view($id=null)
    {
        $data = Fund::find($id);
        return view('admin.pages.fund.view', compact('data'));
    }

    public function insert_or_update(Request $request)
    {
        $this->validate($request,[
            'name'=> 'required',
            'title'=> 'required',
            'commission'=> 'required',
            'validity'=> 'required',
            'minimum_invest'=> 'required|numeric',
        ]);
        if ($request->id){
            $model = Fund::findOrFail($request->id);
            $model->status = $request->status;
        }else{
            $model = new Fund();
        }

        $path = uploadImage(false ,$request, 'photo', 'upload/fund/', 200, 200 ,$model->photo);
        $model->photo = $path ?? $model->photo;

        $model->name = $request->name;
        $model->title = $request->title;
        $model->minimum_invest = $request->minimum_invest;
        $model->commission = $request->commission;
        $model->validity = $request->validity;
        $model->save();
        return redirect()->route($this->route.'.index')->with('success', $request->id ? 'Fund Updated Successful.' : 'Package Created Successful.');
    }

    public function delete($id)
    {
        $model = Fund::find($id);
        $model->delete();
        return redirect()->route($this->route.'.index')->with('success','Item Deleted Successful.');
    }
}
