<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AdminSecurityController extends Controller
{
    public function audit(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'outcome' => ['nullable', 'in:success,failure'],
            'action' => ['nullable', 'string', 'max:120'],
        ]);

        $query = AdminAuditLog::query()->orderByDesc('id');
        if (!empty($filters['outcome'])) {
            $query->where('outcome', $filters['outcome']);
        }
        if (!empty($filters['action'])) {
            $query->where('action', 'like', '%' . trim($filters['action']) . '%');
        }
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($builder) use ($search) {
                $builder->where('admin_email', 'like', '%' . $search . '%')
                    ->orWhere('action', 'like', '%' . $search . '%')
                    ->orWhere('target_type', 'like', '%' . $search . '%')
                    ->orWhere('target_id', 'like', '%' . $search . '%');
            });
        }

        $logs = $query->paginate(30)->withQueryString();

        return view('admin.console.audit.index', compact('logs', 'filters'));
    }

    public function admins()
    {
        $admins = Admin::orderBy('id')->get();
        $admins->each(function (Admin $admin) {
            $admin->status = ($admin->is_active ?? true) ? 'active' : 'inactive';
        });
        $canManageAdmins = (auth('admin')->user()->access_level ?? 'support') === 'super_admin';

        return view('admin.console.admins.index', compact('admins', 'canManageAdmins'));
    }

    public function storeAdmin(Request $request)
    {
        $this->ensureSuperAdmin();
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:admins,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'access_level' => ['required', Rule::in(['support', 'operations', 'super_admin'])],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $admin = new Admin();
        $admin->name = $data['name'];
        $admin->email = strtolower($data['email']);
        $admin->password = Hash::make($data['password']);
        $admin->type = 'admin';
        $admin->access_level = $data['access_level'];
        $admin->is_active = true;
        $admin->save();

        return back()->with('success', 'Le compte administrateur a été créé.');
    }

    public function updateAdmin(Request $request, int $admin)
    {
        $this->ensureSuperAdmin();
        $data = $request->validate([
            'access_level' => ['required', Rule::in(['support', 'operations', 'super_admin'])],
            'is_active' => ['nullable', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $record = Admin::findOrFail($admin);
        $active = array_key_exists('is_active', $data)
            ? (bool) $data['is_active']
            : (bool) ($record->is_active ?? true);
        $newLevel = $data['access_level'];

        if ($record->id === auth('admin')->id() && (!$active || $newLevel !== 'super_admin')) {
            return back()->withErrors(['admin' => 'Vous ne pouvez pas désactiver ou rétrograder votre propre compte.']);
        }

        $removesSuperAdmin = ($record->access_level ?? 'support') === 'super_admin'
            && (!$active || $newLevel !== 'super_admin');
        if ($removesSuperAdmin) {
            $otherActiveSuperAdmins = Admin::where('id', '!=', $record->id)
                ->where('access_level', 'super_admin')
                ->where('is_active', true)
                ->count();
            if ($otherActiveSuperAdmins < 1) {
                return back()->withErrors(['admin' => 'Au moins un administrateur principal actif doit être conservé.']);
            }
        }

        $record->access_level = $newLevel;
        $record->is_active = $active;
        $record->save();

        return back()->with('success', 'Les accès administrateur ont été mis à jour.');
    }

    private function ensureSuperAdmin(): void
    {
        abort_unless(
            (auth('admin')->user()->access_level ?? 'support') === 'super_admin',
            403,
            'Cette action est réservée à un administrateur principal.'
        );
    }
}
