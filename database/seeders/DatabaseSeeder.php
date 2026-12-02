<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Development-only demo accounts (replace credentials before production)
        User::updateOrCreate(
            ['email' => 'admin@motordiag.local'],
            [
                'name' => 'Admin MotorDiag',
                'password' => Hash::make('Admin123!'),
                'phone' => '081100000001',
                'role' => User::ROLE_ADMIN,
            ]
        );

        User::updateOrCreate(
            ['email' => 'pakar@motordiag.local'],
            [
                'name' => 'Pakar Mekanik',
                'password' => Hash::make('Pakar123!'),
                'phone' => '081100000002',
                'role' => User::ROLE_EXPERT,
            ]
        );

        User::updateOrCreate(
            ['email' => 'user@motordiag.local'],
            [
                'name' => 'Pengguna Demo',
                'password' => Hash::make('User123!'),
                'phone' => '081100000003',
                'role' => User::ROLE_USER,
            ]
        );

        $this->call([
            SimulationKnowledgeBaseSeeder::class,
        ]);
    }
}
