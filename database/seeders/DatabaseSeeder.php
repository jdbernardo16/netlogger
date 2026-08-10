<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Net Control Admin',
            'callsign' => 'DY3EOR',
            'location' => 'MEYCAUAYAN, BULACAN',
            'group_affiliation' => 'DX3ARS',
            'email' => 'admin@dx3ars.test',
            'password' => 'password',
        ]);

        $admin->forceFill([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_APPROVED,
        ])->save();
    }
}
