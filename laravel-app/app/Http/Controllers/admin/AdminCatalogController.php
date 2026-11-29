<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Bonus;
use App\Models\BonusLedger;
use App\Models\Package;
use App\Models\PaymentCountry;
use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Support\ProductEarnings;
use App\Services\WithdrawalOperatorCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

class AdminCatalogController extends Controller
{
    public function products()
    {
        $packages = Package::orderByDesc('id')->paginate(25);
        $packages->getCollection()->each(function ($package) {
            $package->duration = $package->validity;
        });

        return view('admin.console.products.index', compact('packages'));
    }

    public function storeProduct(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration' => ['required', 'integer', 'min:1', 'max:3650'],
            'commission_with_avg_amount' => ['required', 'numeric', 'min:0'],
            'photo' => ['required', 'image', 'max:5120'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $price = round((float) $data['price'], 4);
        if ($this->hasDuplicateDisplayedPrice($price)) {
            return back()->withErrors([
                'price' => 'Un autre produit affiche déjà ce prix en FCFA.',
            ])->withInput();
        }
        $totalEarnings = ProductEarnings::storedTotalFromFcfa((float) $data['commission_with_avg_amount']);

        $package = new Package();
        $package->name = $data['name'];
        $package->title = $data['name'];
        $package->photo = uploadImage(false, $request, 'photo', 'upload/package/', 200, 200, null);
        if (!$package->photo) {
            return back()->withErrors(['photo' => 'La photo du produit n’a pas pu être enregistrée.'])->withInput();
        }
        $package->code = (string) Str::uuid();
        $package->price = $price;
        $package->validity = (string) $data['duration'];
        $package->package_commission = 0;
        $package->commission_with_avg_amount = $totalEarnings;
        $package->sponsor_income = 0;
        $package->first_ref = 0;
        $package->second_ref = 0;
        $package->third_ref = 0;
        $package->status = 'active';
        $package->is_default = '0';
        $package->category = 'product';
        $package->save();

        return redirect()->route('admin.console.products.index')
            ->with('success', 'Le produit a été créé. Configurez ses paramètres avant de le proposer aux utilisateurs.');
    }

    public function updateProduct(Request $request, int $package)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration' => ['required', 'integer', 'min:1', 'max:3650'],
            'commission_with_avg_amount' => ['required', 'numeric', 'min:0'],
            'photo' => ['nullable', 'image', 'max:5120'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $product = Package::findOrFail($package);
        $price = round((float) $data['price'], 4);
        if ($this->hasDuplicateDisplayedPrice($price, $product->id)) {
            return back()->withErrors([
                'price' => 'Un autre produit affiche déjà ce prix en FCFA.',
            ])->withInput();
        }
        $totalEarnings = ProductEarnings::storedTotalFromFcfa((float) $data['commission_with_avg_amount']);

        $product->name = $data['name'];
        $product->title = $data['name'];
        $product->price = $price;
        $product->validity = (string) $data['duration'];
        $product->commission_with_avg_amount = $totalEarnings;
        $product->category = 'product';
        if ($request->hasFile('photo')) {
            $path = uploadImage(false, $request, 'photo', 'upload/package/', 200, 200, null);
            if (!$path) {
                return back()->withErrors(['photo' => 'La nouvelle photo n’a pas pu être enregistrée.'])->withInput();
            }
            $product->photo = $path;
        }
        $product->save();

        return back()->with('success', 'Le produit a été mis à jour pour les nouvelles souscriptions.');
    }

    public function setProductAvailability(Request $request, int $package)
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,inactive'],
        ]);

        $status = DB::transaction(function () use ($package, $data) {
            $product = Package::query()->lockForUpdate()->findOrFail($package);
            $product->status = $data['status'];
            $product->save();

            return $product->status;
        }, 3);

        return back()->with(
            'success',
            $status === 'active'
                ? 'Le produit est ouvert aux achats.'
                : 'Le produit est fermé; il reste visible dans le catalogue.'
        );
    }

    public function deleteProduct(Request $request, int $package)
    {
        $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $deleted = DB::transaction(function () use ($package) {
            $product = Package::query()->lockForUpdate()->findOrFail($package);
            $hasPurchases = Purchase::query()->where('package_id', $product->id)->exists();
            $hasMiningHistory = Schema::hasTable('minings')
                && DB::table('minings')->where('package_id', $product->id)->exists();

            if ($hasPurchases || $hasMiningHistory) {
                $product->status = 'inactive';
                $product->save();

                return false;
            }

            $product->delete();

            return true;
        }, 3);

        return back()->with(
            'success',
            $deleted
                ? 'Le produit a été supprimé.'
                : 'Le produit a été désactivé; les achats et leur historique sont conservés.'
        );
    }

    private function hasDuplicateDisplayedPrice(float $price, ?int $exceptId = null): bool
    {
        $displayPrice = (int) round($price);

        return Package::query()
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->get(['price'])
            ->contains(fn ($package) => (int) round((float) $package->price) === $displayPrice);
    }

    public function paymentMethods()
    {
        $methods = PaymentMethod::orderByDesc('id')->paginate(25);
        $countries = $this->countryOptions();

        return view('admin.console.payments.index', compact('methods', 'countries'));
    }

    public function storePaymentMethod(Request $request)
    {
        $data = $this->validatedPaymentMethod($request);
        $method = new PaymentMethod();
        $this->setPaymentMethodFields($method, $data);
        $method->save();

        return redirect()->route('admin.console.payments.index')->with('success', 'Le moyen de paiement a été ajouté.');
    }

    public function updatePaymentMethod(Request $request, int $method)
    {
        $data = $this->validatedPaymentMethod($request);
        $record = PaymentMethod::findOrFail($method);
        $this->setPaymentMethodFields($record, $data);
        $record->save();

        return back()->with('success', 'Le moyen de paiement a été mis à jour.');
    }

    public function deactivatePaymentMethod(Request $request, int $method)
    {
        $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $record = PaymentMethod::findOrFail($method);
        $record->status = 'inactive';
        $record->save();

        return back()->with('success', 'Le moyen de paiement a été désactivé; son historique est conservé.');
    }

    public function countries()
    {
        $countries = $this->countryOptions();

        return view('admin.console.countries.index', compact('countries'));
    }

    public function updateCountry(Request $request, string $country)
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        if (!Schema::hasTable('payment_countries')) {
            return back()->withErrors(['country' => 'La migration des pays de paiement doit être appliquée avant cette modification.']);
        }

        $record = PaymentCountry::where('country_code', strtoupper($country))->firstOrFail();
        $record->is_active = (bool) $data['is_active'];
        $record->save();

        return back()->with('success', 'La disponibilité du pays a été mise à jour.');
    }

    public function updateCountryOperators(Request $request, string $country)
    {
        $data = $request->validate([
            'country_code' => ['required', 'string', 'size:2', Rule::in(['BJ', 'TG', 'CI', 'CM'])],
            'operators_present' => ['required', 'accepted'],
            'operators' => ['nullable', 'array', 'max:20'],
            'operators.*.code' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/', 'distinct'],
            'operators.*.name' => ['required', 'string', 'max:80'],
            'operators.*.provider_code' => ['required', 'string', 'max:64'],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
        ]);

        if (
            !Schema::hasTable('payment_countries')
            || !Schema::hasColumn('payment_countries', 'withdrawal_operators')
        ) {
            return back()->withErrors([
                'operators' => 'La migration des opérateurs de retrait doit être appliquée avant cette modification.',
            ])->withInput();
        }

        $countryCode = strtoupper($country);
        if ($countryCode !== strtoupper($data['country_code'])) {
            return back()->withErrors(['country_code' => 'Le pays du formulaire ne correspond pas à la page.'])->withInput();
        }

        $record = PaymentCountry::query()->where('country_code', $countryCode)->firstOrFail();
        $record->withdrawal_operators = collect($data['operators'] ?? [])
            ->map(fn (array $operator) => [
                'code' => trim($operator['code']),
                'name' => trim($operator['name']),
                'provider_code' => trim($operator['provider_code']),
            ])
            ->values()
            ->all();
        $record->save();

        return back()->with('success', 'Les opérateurs de retrait de ' . $record->name . ' ont été mis à jour.');
    }

    public function giftCodes()
    {
        $bonuses = Bonus::orderByDesc('id')->paginate(25);
        $uses = BonusLedger::with(['user', 'bonus'])
            ->whereNotNull('bonus_id')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return view('admin.console.gift-codes.index', compact('bonuses', 'uses'));
    }

    public function storeGiftCode(Request $request)
    {
        if (is_string($request->input('code'))) {
            $request->merge(['code' => trim($request->input('code'))]);
        }

        $validator = Validator::make($request->all(), [
            'bonus_name' => ['required', 'string', 'max:150'],
            'set_service_counter' => ['required', 'integer', 'min:1', 'max:1000000'],
            'code' => ['required', 'string', 'max:120', 'unique:bonuses,code'],
            'expiration_hours' => ['required', 'integer', 'min:0', 'max:8760'],
            'expiration_minutes' => ['required', 'integer', 'min:0', 'max:59'],
            'status' => ['nullable', 'in:active,inactive'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $validator->after(function ($validator) use ($request) {
            if ((int) $request->input('expiration_hours') === 0 && (int) $request->input('expiration_minutes') === 0) {
                $validator->errors()->add('expiration_minutes', 'La durée doit être supérieure à zéro.');
            }
        });
        $data = $validator->validate();
        $expiryDurationMinutes = ((int) $data['expiration_hours'] * 60) + (int) $data['expiration_minutes'];

        $bonus = new Bonus();
        $bonus->bonus_name = $data['bonus_name'];
        $bonus->counter = 0;
        $bonus->set_service_counter = $data['set_service_counter'];
        $bonus->code = $data['code'];
        $bonus->amount = 0;
        $bonus->status = $data['status'] ?? 'inactive';
        $bonus->expiry_duration_minutes = $expiryDurationMinutes;
        $bonus->expires_at = $bonus->status === 'active'
            ? now()->addMinutes($expiryDurationMinutes)
            : null;
        $bonus->save();

        return redirect()->route('admin.console.gifts.index')->with('success', 'Le code cadeau a été créé.');
    }

    public function toggleGiftCode(Request $request, int $bonus)
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,inactive'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $activationError = DB::transaction(function () use ($bonus, $data) {
            $record = Bonus::query()->lockForUpdate()->findOrFail($bonus);

            if ($data['status'] === 'active') {
                if ($record->expires_at && $record->expires_at->lte(now())) {
                    return 'Ce code cadeau a expiré et ne peut plus être activé.';
                }

                if (!$record->expires_at && $record->expiry_duration_minutes) {
                    $record->expires_at = now()->addMinutes($record->expiry_duration_minutes);
                }
            }

            $record->status = $data['status'];
            $record->save();

            return null;
        }, 3);

        if ($activationError) {
            return back()->withErrors(['status' => $activationError]);
        }

        return back()->with('success', 'Le statut du code cadeau a été mis à jour.');
    }

    private function validatedPaymentMethod(Request $request): array
    {
        $countryCodes = $this->countryOptions()->pluck('country_code')->all();
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:150'],
            'country_code' => ['required', 'string', Rule::in($countryCodes)],
            'type' => ['required', 'in:deposit,withdrawal,both'],
            'status' => ['required', 'in:active,inactive'],
            'number' => ['nullable', 'string', 'max:15'],
            'minimum_recharge' => ['nullable', 'numeric', 'min:0'],
            'maximum_recharge' => ['nullable', 'numeric', 'min:0'],
            'recharge_charge' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'minimum_withdraw' => ['nullable', 'numeric', 'min:0'],
            'maximum_withdraw' => ['nullable', 'numeric', 'min:0'],
            'withdraw_charge' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $validator->after(function ($validator) use ($request) {
            foreach ([
                ['minimum_recharge', 'maximum_recharge', 'Le dépôt maximum doit être supérieur ou égal au minimum.'],
                ['minimum_withdraw', 'maximum_withdraw', 'Le retrait maximum doit être supérieur ou égal au minimum.'],
            ] as [$minimum, $maximum, $message]) {
                if (
                    is_numeric($request->input($minimum))
                    && is_numeric($request->input($maximum))
                    && (float) $request->input($maximum) < (float) $request->input($minimum)
                ) {
                    $validator->errors()->add($maximum, $message);
                }
            }
        });

        return $validator->validate();
    }

    private function setPaymentMethodFields(PaymentMethod $method, array $data): void
    {
        $method->name = $data['name'];
        $method->country_code = $data['country_code'];
        $method->operation_type = $data['type'];
        $method->tag = Str::limit(Str::slug($data['name']) . '-' . strtolower($data['country_code']), 64, '');
        if (!filled($method->type ?? null)) {
            $method->type = Str::limit(Str::slug($data['name']), 64, '');
        }
        $method->status = $data['status'];
        $method->number = $data['number'] ?? '';
        $method->minimum_recharge = round((float) ($data['minimum_recharge'] ?? 0), 4);
        $method->maximum_recharge = round((float) ($data['maximum_recharge'] ?? 0), 4);
        $method->recharge_charge = $data['recharge_charge'] ?? 0;
        $method->minimum_withdraw = round((float) ($data['minimum_withdraw'] ?? 0), 4);
        $method->maximum_withdraw = round((float) ($data['maximum_withdraw'] ?? 0), 4);
        $method->withdraw_charge = $data['withdraw_charge'] ?? 0;
        $method->photo = $method->photo ?: '';
    }

    private function countryOptions()
    {
        $defaults = [
            ['country_code' => 'BJ', 'name' => 'Bénin', 'phone_code' => '+229', 'currency' => 'XOF', 'is_active' => true],
            ['country_code' => 'TG', 'name' => 'Togo', 'phone_code' => '+228', 'currency' => 'XOF', 'is_active' => true],
            ['country_code' => 'CI', 'name' => 'Côte d’Ivoire', 'phone_code' => '+225', 'currency' => 'XOF', 'is_active' => true],
            ['country_code' => 'CM', 'name' => 'Cameroun', 'phone_code' => '+237', 'currency' => 'XAF', 'is_active' => true],
        ];

        $saved = Schema::hasTable('payment_countries')
            ? PaymentCountry::all()->keyBy('country_code')
            : collect();

        $operatorCatalog = app(WithdrawalOperatorCatalog::class);

        return collect($defaults)->map(function (array $default) use ($saved, $operatorCatalog) {
            $record = $saved->get($default['country_code']);
            $active = $record ? (bool) $record->is_active : true;
            $phoneCode = $record->phone_code ?? $default['phone_code'];
            return (object) array_merge($default, [
                'id' => $default['country_code'],
                'code' => $default['country_code'],
                'name' => $record->name ?? $default['name'],
                'phone_code' => $phoneCode,
                'currency' => $record->currency ?? $default['currency'],
                'is_active' => $active,
                'status' => $active ? 'active' : 'inactive',
                'withdrawal_operators' => $operatorCatalog->forPhoneCode($phoneCode),
            ]);
        });
    }
}
