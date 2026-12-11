<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $name = env('ADMIN_NAME');
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (!$name || !$email || !$password) {
            throw new RuntimeException(
                'ADMIN_NAME, ADMIN_EMAIL, dan ADMIN_PASSWORD wajib diisi di file .env.'
            );
        }

        if (strlen($password) < 12) {
            throw new RuntimeException(
                'Password awal Admin minimal 12 karakter.'
            );
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => 'admin',
                'status' => 'aktif',
                'phone' => null,
                'address' => null,
                'posyandu_id' => null,
                'ibu_wali_id' => null,
                'must_change_password' => false,
                'hak_akses' => null,
            ]
        );
    }
}
