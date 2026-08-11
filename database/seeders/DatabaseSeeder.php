<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@dx3ars.test'],
            [
                'name' => 'Net Control Admin',
                'callsign' => 'DY3EOR',
                'location' => 'MEYCAUAYAN, BULACAN',
                'group_affiliation' => 'DX3ARS',
                'password' => 'password',
            ]
        )->forceFill(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_APPROVED])->save();
    }
}
