<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class NetcallSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'DX3ARS NET',
            'frequency' => '145.620',
            'notes' => null,
        ];
    }
}
