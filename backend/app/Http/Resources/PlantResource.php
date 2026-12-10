<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'species' => $this->species,
            'parameters' => [
                'temperature' => ['min' => $this->temperature_min, 'max' => $this->temperature_max],
                'humidity' => ['min' => $this->humidity_min, 'max' => $this->humidity_max],
                'luminosity' => $this->luminosity,
            ],
            'createdAt' => $this->created_at,
            'updatedAt' => $this->updated_at,
        ];
    }
}
