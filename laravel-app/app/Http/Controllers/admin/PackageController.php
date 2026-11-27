<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Purchase;
use App\Support\ProductEarnings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PackageController extends Controller
{
    public $route = 'admin.package';

    // List all packages
    public function index()
    {
        $packages = Package::get();
        return view('admin.pages.package.index', compact('packages'));
    }

    // Create or edit a package
    public function create($id = null)
    {
        $data = null;
        if ($id) {
            $data = Package::find($id);
        }
        return view('admin.pages.package.insert', compact('data'));
    }

    // View a specific package
    public function view($id = null)
    {
        $data = Package::find($id);
        return view('admin.pages.package.view', compact('data'));
    }

    // Insert or update package
    public function insert_or_update(Request $request)
    {
        $this->validate($request, [
            'name'                    => 'required',
            'title'                   => 'required',
            'price'                   => 'required|numeric',
            'validity'                => 'required|numeric',
            'commission_with_avg_amount' => 'required|numeric',
        ]);

        $existingId = $request->filled('id') ? (int) $request->id : null;
        $price = fcfa_to_usd((float) $request->price);
        if ($this->hasDuplicateDisplayedPrice($price, $existingId)) {
            return back()->withErrors([
                'price' => 'Un autre produit affiche déjà ce prix en FCFA.',
            ])->withInput();
        }

        // If updating an existing package
        if ($request->id) {
            $model = Package::findOrFail($request->id);
            $model->status = $request->status;
        } else {
            // If creating a new package
            $model = new Package();
        }

        // Handle the image upload for the package photo
        $path = uploadImage(false, $request, 'photo', 'upload/package/', 200, 200, null);
        $model->photo = $path ?? $model->photo;

        // Set package attributes
        $model->name = $request->name;
        $model->title = $request->title;
        $model->price = $price;
        $model->desc = $request->desc;
        $model->validity = $request->validity;
        $model->commission_with_avg_amount = ProductEarnings::storedTotalFromFcfa((float) $request->commission_with_avg_amount);
        $model->category = 'product';

        // Save the package (either updating or creating)
        $model->save();

        // Return success response
        return redirect()->route($this->route . '.index')->with('success', $request->id ? 'Package Updated Successfully.' : 'Package Created Successfully.');
    }

    // Delete a package
    public function delete(Request $request, int $id)
    {
        $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        $deleted = DB::transaction(function () use ($id) {
            $model = Package::query()->lockForUpdate()->findOrFail($id);
            $hasPurchases = Purchase::query()->where('package_id', $model->id)->exists();
            $hasMiningHistory = Schema::hasTable('minings')
                && DB::table('minings')->where('package_id', $model->id)->exists();

            if ($hasPurchases || $hasMiningHistory) {
                $model->status = 'inactive';
                $model->save();

                return false;
            }

            $model->delete();

            return true;
        }, 3);

        $message = $deleted
            ? 'Le produit a été supprimé.'
            : 'Le produit a été désactivé; les achats et leur historique sont conservés.';

        return redirect()->route($this->route . '.index')->with('success', $message);
    }

    private function hasDuplicateDisplayedPrice(float $price, ?int $exceptId = null): bool
    {
        $displayPrice = (int) round(usd_to_fcfa($price));

        return Package::query()
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->get(['price'])
            ->contains(fn ($package) => (int) round(usd_to_fcfa((float) $package->price)) === $displayPrice);
    }
}