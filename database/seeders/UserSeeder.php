<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Demo accounts with published passwords: only for local development and tests, and never
     * overwritten, so re-seeding cannot reset a password that was changed.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        User::query()->firstOrCreate(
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

        User::query()->firstOrCreate(
            ['username' => 'selwatch'],
            [
                'name' => 'Selwatch',
                'email' => 'selwatch@yomika.test',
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
