<?php

namespace Database\Factories;

use App\Models\NetcallSession;
use Illuminate\Database\Eloquent\Factories\Factory;

class NetcallSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => NetcallSession::DEFAULT_NAME,
            'frequency' => NetcallSession::DEFAULT_FREQUENCY,
            'controller_callsign' => 'DY3EOR',
            'controller_name' => 'EXIE',
            'notes' => null,
        ];
    }
}
