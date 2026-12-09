<?php

namespace Database\Factories;

use App\Enums\Luminosity;
use Illuminate\Database\Eloquent\Factories\Factory;

class PlantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Samambaia',
            'species' => 'Nephrolepis exaltata',
            'temperature_min' => 18,
            'temperature_max' => 28,
            'humidity_min' => 50,
            'humidity_max' => 80,
            'luminosity' => Luminosity::INDIRECT,
        ];
    }
}
