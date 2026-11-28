<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Bonus;
use App\Models\BonusLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BonusController extends Controller
{
    public $route = 'admin.bonus';
    public function index()
    {
        $datas = Bonus::get();
        return view('admin.pages.bonus.index', compact('datas'));
    }

    public function bonuslist()
    {
        $datas = BonusLedger::with(['user', 'bonus'])
            ->whereNotNull('bonus_id')
            ->orderByDesc('id')
            ->get();
        return view('admin.pages.bonus.bonuslist', compact('datas'));
    }

    public function status($id)
    {
        $activationError = DB::transaction(function () use ($id) {
            $data = Bonus::query()->lockForUpdate()->findOrFail($id);

            if ($data->expires_at && $data->expires_at->lte(now())) {
                return 'This gift code has expired and cannot be activated.';
            }

            if (!$data->expires_at && $data->expiry_duration_minutes) {
                $data->expires_at = now()->addMinutes($data->expiry_duration_minutes);
            }

            $data->status = 'active';
            $data->save();
        }, 3);

        if ($activationError) {
            return back()->withErrors(['status' => $activationError]);
        }

        return redirect()->route('admin.bonus.index')->with('success', 'Successfully Activate bonus');
    }
    public function create($id=null)
    {
        $data = null;
        if ($id){
            $data = Bonus::find($id);
        }
        return view('admin.pages.bonus.insert', compact('data'));
    }

    public function view($id=null)
    {
        $data = Bonus::find($id);
        return view('admin.pages.bonus.view', compact('data'));
    }

    public function insert_or_update(Request $request)
    {
        if (is_string($request->input('code'))) {
            $request->merge(['code' => trim($request->input('code'))]);
        }

        $data = $request->validate([
            'id' => ['nullable', 'integer', 'exists:bonuses,id'],
            'bonus_name' => ['required', 'string', 'max:150'],
            'set_service_counter' => ['required', 'integer', 'min:1', 'max:1000000'],
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('bonuses', 'code')->ignore($request->input('id')),
            ],
            'expiration_hours' => ['required', 'integer', 'min:0', 'max:8760'],
            'expiration_minutes' => ['required', 'integer', 'min:0', 'max:59'],
        ]);
        if ((int) $data['expiration_hours'] === 0 && (int) $data['expiration_minutes'] === 0) {
            return back()->withErrors(['expiration_minutes' => 'The expiration duration must be greater than zero.'])->withInput();
        }
        $expiryDurationMinutes = ((int) $data['expiration_hours'] * 60) + (int) $data['expiration_minutes'];

        if (!empty($data['id'])){
            $model = Bonus::findOrFail($data['id']);
        }else{
            $model = new Bonus();
            $model->counter = 0;
            $model->amount = 0;
            $model->status = 'inactive';
        }
        $model->bonus_name = $data['bonus_name'];
        $model->set_service_counter = $data['set_service_counter'];
        $model->code = $data['code'];
        $model->expiry_duration_minutes = $expiryDurationMinutes;
        $model->expires_at = $model->status === 'active'
            ? now()->addMinutes($expiryDurationMinutes)
            : null;
        $model->save();
        return redirect()->route($this->route.'.index')->with('success', !empty($data['id']) ? 'Bonus Updated Successful.' : 'Bonus Created Successful.');
    }

    public function delete($id)
    {
        $model = Bonus::findOrFail($id);
        $model->delete();
        return redirect()->route($this->route.'.index')->with('success','Item Deleted Successful.');
    }
}
