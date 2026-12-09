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
            $attributes = Plant::attributesFromPayload($plant);
            Plant::updateOrCreate(['name' => $attributes['name']], $attributes);
        }
    }
}