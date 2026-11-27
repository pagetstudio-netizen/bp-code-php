<?php


use App\Models\Purchase;
use App\Models\User;
use Stichoza\GoogleTranslate\GoogleTranslate;

if (! function_exists('main_root')) {
    function main_root()
    {
        return "public";
    }
}

if (! function_exists('admin_file_root')) {
    function admin_file_root()
    {
        return "public/admin";
    }
}

if (! function_exists('frontend_file_root')) {
    function frontend_file_root()
    {
        return "public/frontend";
    }
}

if (! function_exists('admin')) {
    function admin()
    {
        return \Illuminate\Support\Facades\Auth::guard('admin');
    }
}

if (! function_exists('price')) {
    function price($price)
    {
        return format_fcfa(usd_to_fcfa($price));
    }
}


if (! function_exists('depositPrice')) {
    function depositPrice($amount){
        return price($amount);
    }
}

if (! function_exists('currency')) {
    function currency()
    {
        return config('currency.display_code', 'FCFA');
    }
}

if (! function_exists('currency_rate')) {
    function currency_rate()
    {
        return (float) config('currency.usd_to_fcfa', 600);
    }
}

if (! function_exists('usd_to_fcfa')) {
    function usd_to_fcfa($amount)
    {
        return (float) $amount * currency_rate();
    }
}

if (! function_exists('fcfa_to_usd')) {
    function fcfa_to_usd($amount)
    {
        return (float) $amount / currency_rate();
    }
}

if (! function_exists('format_fcfa')) {
    function format_fcfa($amount)
    {
        return number_format((float) $amount, 0, ',', ' ') . ' FCFA';
    }
}

if (! function_exists('fcfa_price')) {
    function fcfa_price($amount)
    {
        return format_fcfa($amount);
    }
}

if (! function_exists('user')) {
    function user()
    {
        return \Illuminate\Support\Facades\Auth::user();
    }
}

if (! function_exists('not_found_img')) {
    function not_found_img()
    {
        return '/public/common/img/404.png';
    }
}

if (! function_exists('success_redirect')) {
    function success_redirect($route, $type)
    {
        return redirect()->route($route)->with('success', "Item $type Successfully.");
    }
}

if (! function_exists('error_redirect')) {
    function error_redirect($route, $type, $message)
    {
        return redirect()->route($route)->with($type, $message);
    }
}


if (! function_exists('uploadImage')) {
    function uploadImage($true_II_false_normal ,$request ,$input, $dir, $w=null, $h=null, $oldInput=null)
    {
        $managedDirectory = rtrim(public_path(trim($dir, '/')), DIRECTORY_SEPARATOR);
        $path = null;
        $oldRelativePath = ltrim(str_replace('/public/', '', (string) $oldInput), '/');
        $oldAbsolutePath = realpath(public_path($oldRelativePath));
        $managedAbsolutePath = realpath($managedDirectory) ?: $managedDirectory;
        if (
            $oldAbsolutePath
            && str_starts_with($oldAbsolutePath, $managedAbsolutePath . DIRECTORY_SEPARATOR)
        ) {
            $path = $oldAbsolutePath;
        }

        if ($request->hasFile($input)) {
            if ($path && File::exists($path)){
                File::delete($path);
            }
        }

        if ($request->hasFile($input)) {
            $file = $request->file($input);
            $mimeExtensions = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp',
            ];
            $mimeType = $file->getMimeType();
            if (!$file->isValid() || !$mimeType || !isset($mimeExtensions[$mimeType]) || $file->getSize() > 5 * 1024 * 1024) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $input => 'Le fichier doit être une image JPEG, PNG, GIF ou WebP de 5 Mo maximum.',
                ]);
            }

            $file_name = Str::uuid()->toString() . '.' . $mimeExtensions[$mimeType];
            $destinationPath = public_path(trim($dir, '/'));
            if (!is_dir($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            if ($true_II_false_normal){
                $imgFile = Image::make($request->file($input)->getRealPath());
                $imgFile->resize($w, $h, function ($constraint) {
                    $constraint->aspectRatio();
                })->save($destinationPath.'/'.$file_name);
            }else{
                $request->file($input)->move($destinationPath, $file_name);
            }

            $path = '/public/'. $dir . $file_name;
            return $path;
        }
        return null;
    }
}

if (! function_exists('deleteImage')) {
    function deleteImage($oldInput)
    {
        $relativePath = ltrim(str_replace('/public/', '', (string) $oldInput), '/');
        $absolutePath = realpath(public_path($relativePath));
        $managedRoots = [
            realpath(public_path('upload')) ?: public_path('upload'),
            realpath(public_path('admin/assets/images/profile')) ?: public_path('admin/assets/images/profile'),
        ];

        foreach ($managedRoots as $root) {
            if (
                $absolutePath
                && str_starts_with($absolutePath, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
                && File::exists($absolutePath)
            ) {
                File::delete($absolutePath);
                break;
            }
        }
        return true;
    }
}

if (! function_exists('view_image')) {
    function view_image($imageName)
    {
        $mainUrl = env('IMAGE_VIEW_SET');
        if ($mainUrl == null){
            $mainUrl = url('');
        }
        return $mainUrl . $imageName;
    }
}


if (! function_exists('createSlug')){
    function createSlug($table_model, $title, $id = 0)
    {
        $slug = Str::slug($title);
        $allSlugs = getRelatedSlugs($table_model, $slug, $id);
        if (!$allSlugs->contains('slug', $slug)) {
            return $slug;
        }
        // Just append numbers like a savage until we find not used.
        for ($i = 1; $i <= 10; $i++) {
            $newSlug = $slug . '-' . $i;
            if (!$allSlugs->contains('slug', $newSlug)) {
                return $newSlug;
            }
        }
        throw new \Exception('Can not create a unique slug');
    }
}
//$object->slug = Helper::createSlug('\Category',$request->name);

if (! function_exists('getRelatedSlugs')){
    function getRelatedSlugs($table_model, $slug, $id = 0)
    {
        $model_name = "App\Models" . $table_model;


        $data = $model_name::where('slug', 'like', $slug . '%')
            ->where('id', '<>', $id)
            ->get();
        return $data;
    }
}


if(! function_exists('setting')){
    function setting($column)
    {
        $setting = \App\Models\Setting::select('id', "$column")->first();
        if ($setting){
            $column = $setting->{$column};
        }else{
            $column = "Data Is Empty";
        }
        return $column;
    }
}


if(! function_exists('my_vips')){
    function my_vips()
    {
        $purchaseVips = Purchase::where('user_id', \auth()->id())->orderByDesc('id')->get();
        $vids = [];
        foreach ($purchaseVips as $el)
        {
            array_push($vids, $el->package_id );
        }
        return $vids;
    }
}

if(! function_exists('my_active_vips')){
    function my_active_vips()
    {
        $purchaseVips = Purchase::where('user_id', \auth()->id())->where('status', 'active')->orderByDesc('id')->get();
        $vids = [];
        foreach ($purchaseVips as $el)
        {
            array_push($vids, $el->package_id );
        }
        return $vids;
    }
}

if(! function_exists('my_inactive_vips')){
    function my_inactive_vips()
    {
        $purchaseVips = Purchase::where('user_id', \auth()->id())->where('status', 'inactive')->orderByDesc('id')->get();
        $vids = [];
        foreach ($purchaseVips as $el)
        {
            array_push($vids, $el->package_id );
        }
        return $vids;
    }
}


if(! function_exists('translator')){
    function translator($text)
    {
        return $text;
        $text = GoogleTranslate::trans($text, app()->getLocale());
        return $text;
    }
}
if(! function_exists('registration_bonus')){
    function registration_bonus()
    {
        $amount = \App\Models\Setting::query()->value('registration_bonus');

        return is_numeric($amount) ? max(0, (float) $amount) : fcfa_to_usd(800);
    }
}
if(! function_exists('registration_reword')){
    function registration_reword()
    {
        return 15;
    }
}
?>
