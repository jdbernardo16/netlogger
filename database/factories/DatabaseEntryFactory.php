<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class DatabaseEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'callsign' => strtoupper(fake()->unique()->bothify('D?#???')),
            'name' => fake()->firstName(),
            'location' => fake()->city() . ', ' . fake()->state(),
            'group_affiliation' => 'DX3ARS',
        ];
    }
}
