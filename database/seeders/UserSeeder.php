<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Admin',
                'email' => 'admin@yomika.test',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'bio' => 'YOMIKA platform administrator.',
                'is_suspended' => false,
                'notification_preferences' => [
                    'completions' => true,
                    'reports' => true,
                    'account' => true,
                    'announcements' => true,
                ],
            ]
        );

        User::query()->updateOrCreate(
            ['username' => 'selwatch'],
            [
                'name' => 'Selwatch',
                'email' => 'selwatch@gmail.com',
                'email_verified_at' => now(),
                'password' => Hash::make('1234'),
                'role' => UserRole::User,
                'bio' => 'Every story, part of my collection — logging anime, manga, favorites, and painful regrets.',
                'is_suspended' => false,
                'notification_preferences' => [
                    'completions' => true,
                    'reports' => true,
                    'account' => true,
                    'announcements' => true,
                ],
            ]
        );
    }
}
