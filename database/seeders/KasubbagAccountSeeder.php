<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class KasubbagAccountSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'kasubbag@pandubhp.go.id'],
            [
                'name' => 'Moh. Novie Jibril S. B.',
                'password' => bcrypt('password'),
                'role' => 'kasubbag',
                'pekerjaan' => 'Kepala Subbagian Umum',
                'status_akun' => 'kasubbag',
                'status_verifikasi' => 'terverifikasi',
                'email_verified_at' => now(),
            ]
        );
    }
}
