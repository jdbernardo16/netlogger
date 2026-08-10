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
            'notes' => null,
        ];
    }
}
