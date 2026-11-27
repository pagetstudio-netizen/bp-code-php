<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class PrimaryAdminSeeder extends Seeder
{
    public function run(): void
    {
        $settings = config('admin.primary_login', []);
        if (!is_array($settings) || !($settings['enabled'] ?? false)) {
            return;
        }

        $email = strtolower(trim((string) ($settings['email'] ?? '')));
        $phone = trim((string) ($settings['phone'] ?? ''));
        $pin = (string) ($settings['pin'] ?? '');
        $password = (string) ($settings['password'] ?? '');

        if (
            $email === ''
            || strlen($email) > 255
            || $phone === ''
            || $pin === ''
            || $password === ''
        ) {
            throw new RuntimeException('The primary admin Secrets are incomplete or exceed supported lengths.');
        }

        $admin = Admin::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (!$admin) {
            Admin::create([
                'name' => 'Administrateur principal',
                'email' => $email,
                'password' => Hash::make($password),
                'type' => 'admin',
                'is_active' => true,
                'access_level' => 'super_admin',
            ]);

            return;
        }

        if (
            !in_array($admin->type, ['admin', 'super_admin'], true)
            || !($admin->is_active ?? true)
        ) {
            throw new RuntimeException('The configured primary admin account is not active.');
        }

        if ($admin->access_level !== 'super_admin') {
            $admin->access_level = 'super_admin';
            $admin->save();
        }
    }
}
