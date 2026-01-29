<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@tomcall.local');
        $phone = env('ADMIN_PHONE', '09000000000');
        $password = env('ADMIN_PASSWORD', 'admin12345');
        $username = env('ADMIN_USERNAME', 'admin');

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Admin',
                'username' => $username,
                'phone' => $phone,
                'password' => $password,
                'is_admin' => true,
                'is_disabled' => false,
            ]
        );
    }
}

