<?php

namespace Database\Seeders;

use App\Features\Auth\DemoPersona;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Platform panel accounts: a public read-only demo admin, and a private admin only when the server .env sets one. */
class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        $demo = new User(['name' => 'Platforma (demo, tylko odczyt)', 'email' => DemoPersona::PLATFORM_EMAIL, 'password' => config('lumi.demo_password')]);
        $demo->forceFill(['is_platform_admin' => true, 'is_demo' => true])->save();

        $email = config('lumi.admin_email');
        $password = config('lumi.admin_password');
        if (is_string($email) && $email !== '' && is_string($password) && strlen($password) >= 16) {
            $admin = new User(['name' => 'Administrator platformy', 'email' => $email, 'password' => $password]);
            $admin->forceFill(['is_platform_admin' => true])->save();
        }
    }
}
