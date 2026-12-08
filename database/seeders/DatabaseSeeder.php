<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Membuat 1 akun admin default untuk pemilik Toko Istianah.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@tokoanah.com'],
            [
                'name'              => 'Admin Toko Istianah',
                'email'             => 'admin@tokoanah.com',
                'password'          => Hash::make('password123'),  // ← GANTI setelah deploy!
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('✅ Admin seeder berhasil. Email: admin@tokoanah.com | Password: password123');
        $this->command->warn('⚠️  Segera ganti password setelah login pertama!');
    }
}
