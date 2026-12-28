<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $name = env('ADMIN_NAME');
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (!$name || !$email || !$password) {
            throw new RuntimeException(
                'ADMIN_NAME, ADMIN_EMAIL and ADMIN_PASSWORD must be configured.'
            );
        }

        if (strlen($password) < 12) {
            throw new RuntimeException(
                'Administrator password must contain at least 12 characters.'
            );
        }

        $user = User::firstOrNew([
            'email' => $email,
        ]);

        if (!$user->exists) {
            $user->name = $name;
            $user->password = Hash::make($password);
        }

        $user->role = 'admin';
        $user->save();
    }
}