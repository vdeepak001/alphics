<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Seed the default Super Admin account for login and role management.
     */
    public function run(): void
    {
        $email = 'admin@alphics.test';

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Super Admin',
                'role' => 'super_admin',
                'password' => 'password',
                'email_verified_at' => now(),
            ]
        );

        AdminUser::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Super Admin',
                'phone_no' => '+10000000000',
                'password' => 'password',
                'role' => 'super_admin',
                'type' => 'full_time',
                'teaching_courses' => [],
                'active_status' => true,
            ]
        );
    }
}
