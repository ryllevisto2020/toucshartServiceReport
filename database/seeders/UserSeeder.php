<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin account
       User::create([
        'first_name' => 'Admin',
        'last_name' => 'User',
        'email' => 'admin@gmail.com',
        'phone' => '09123456789',
        'password' => Hash::make('password'),
        'role' => 'admin',
        'department' => 'Management',
        'position' => 'System Administrator',
        'status' => 'active',
        'login_enabled' => true,
        'viber_number' => '09123456789',
        'social_media' => '',
        'profile_picture' => null,
        'last_login_at' => null,
        'last_login_ip' => null,
        'session_id' => null,
        'failed_login_attempts' => 0,
        'lockout_until' => null,
    ]);
        // Employee account
        User::create([
            'first_name' => 'John',
            'last_name' => 'Smith',
            'email' => 'employee@gmail.com',
            'password' => Hash::make('password'),
            'role' => 'employee',
            'department' => 'Operations',
            'position' => 'Staff',
            'status' => 'active',
        ]);
    }
}
