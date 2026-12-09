<?php

namespace Database\Seeders;

use App\Models\Plant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class PlantSeeder extends Seeder
{
    public function run(): void
    {
        $plants = json_decode(File::get(database_path('data/plants.json')), true);
        foreach ($plants as $plant) {
            $parameters = $plant['parameters'];
            Plant::updateOrCreate(
                ['name' => $plant['name']],
                [
                    'species' => $plant['species'],
                    'temperature_min' => $parameters['temperature']['min'],
                    'temperature_max' => $parameters['temperature']['max'],
                    'humidity_min' => $parameters['humidity']['min'],
                    'humidity_max' => $parameters['humidity']['max'],
                    'luminosity' => $parameters['luminosity'],
                ],
            );
        }
    }
}