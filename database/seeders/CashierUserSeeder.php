<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CashierUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'cashier@test.com'],
            [
                'name' => 'Cashier One',
                'email' => 'cashier@test.com',
                'password' => Hash::make('password'),
                'role' => 'cashier',
            ]
        );
    }
}
