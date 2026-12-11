<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $email = config('app.bootstrap_superuser.email');
        $password = config('app.bootstrap_superuser.password');

        if (! $email && ! $password) {
            return;
        }
        if (! $email || ! $password || mb_strlen($password) < 12) {
            throw new RuntimeException('Set BOOTSTRAP_SUPERUSER_EMAIL and a BOOTSTRAP_SUPERUSER_PASSWORD of at least 12 characters.');
        }

        User::firstOrCreate(
            ['email' => $email],
            [
                'name' => config('app.bootstrap_superuser.name'),
                'password' => Hash::make($password),
                'role' => 'super_user',
                'department_id' => null,
            ]
        );
    }
}
