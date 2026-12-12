<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demo administrator for the Filament panel (see config/steinmath.php).
        $admin = config('steinmath.admin');

        User::updateOrCreate(
            ['email' => $admin['email']],
            [
                'name'              => $admin['name'],
                'email'             => $admin['email'],
                'password'          => Hash::make($admin['password']),
                'email_verified_at' => now(),
            ]
        );

        $this->call([
            LevelSeeder::class,
            SiteSettingSeeder::class,
            PageSeoSeeder::class,
            LessonSeeder::class,
        ]);
    }
}
