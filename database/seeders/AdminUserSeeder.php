<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@heresume.com');
        $password = env('ADMIN_PASSWORD', 'admin123456');

        $adminUser = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Administrator',
                'password' => Hash::make($password),
                'is_admin' => true,
                'is_pro' => true,
                'email_verified_at' => now(),
            ]
        );

        Admin::updateOrCreate(
            ['user_id' => $adminUser->id],
            [
                'role' => 'super_admin',
                'notes' => 'Primary platform super administrator seeded automatically.',
            ]
        );

        $this->command?->info("Admin user created/updated successfully:");
        $this->command?->info("Email: {$email}");
        $this->command?->info("Password: {$password}");
    }
}
