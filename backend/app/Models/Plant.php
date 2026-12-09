<?php

namespace App\Models;

use App\Enums\Luminosity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Plant extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'species',
        'temperature_min',
        'temperature_max',
        'humidity_min',
        'humidity_max',
        'luminosity',
    ];

    protected function casts(): array
    {
        return [
            'temperature_min' => 'float',
            'temperature_max' => 'float',
            'humidity_min' => 'float',
            'humidity_max' => 'float',
            'luminosity' => Luminosity::class,
        ];
    }

    public function analyses(): HasMany
    {
        return $this->hasMany(Analysis::class);
    }

    public static function attributesFromPayload(array $payload): array
    {
        $parameters = $payload['parameters'];
        return [
            'name' => $payload['name'],
            'species' => $payload['species'],
            'temperature_min' => $parameters['temperature']['min'],
            'temperature_max' => $parameters['temperature']['max'],
            'humidity_min' => $parameters['humidity']['min'],
            'humidity_max' => $parameters['humidity']['max'],
            'luminosity' => $parameters['luminosity'],
        ];
    }

    public function toSnapshot(): array
    {
        return [
            'name' => $this->name,
            'species' => $this->species,
            'parameters' => [
                'temperature' => ['min' => $this->temperature_min, 'max' => $this->temperature_max],
                'humidity' => ['min' => $this->humidity_min, 'max' => $this->humidity_max],
                'luminosity' => $this->luminosity->value,
            ],
        ];
    }
}
