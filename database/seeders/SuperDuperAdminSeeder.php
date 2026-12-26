<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class SuperDuperAdminSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $password = env('SUPER_ADMIN_PASSWORD');

        if (blank($password)) {
            throw new RuntimeException('SUPER_ADMIN_PASSWORD is not set.');
        }

        User::create([
            'name' => 'SuperDuperAdmin',
            'email' => 'super-duper-admin@admin.com',
            'password' => Hash::make($password),
        ])
        ->roles()
        ->create([
            'name' => 'super-duper-admin',
        ])
        ->permissions()
        ->create([
            'name' => 'default',
            'comment' => 'Default permission',
        ]);
    }
}