<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminSeeder extends Seeder
{
    public function run()
    {
        User::create([
            'name'     => 'Super Admin',
            'email'    => 'admin@ecoledon.tn',
            'password' => Hash::make('Admin@1234'),
            'role'     => 'super_admin',
            'status'   => 'approved',
            'phone'    => '00000000',
        ]);
    }
}