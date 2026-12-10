<?php

namespace App\Data;

use App\Enums\Luminosity;

final readonly class EnvironmentConditions
{
    public function __construct(
        public float $temperature,
        public float $humidity,
        public Luminosity $luminosity,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            temperature: (float) $data['temperature'],
            humidity: (float) $data['humidity'],
            luminosity: Luminosity::from($data['luminosity']),
        );
    }

    public function toArray(): array
    {
        return [
            'temperature' => $this->temperature,
            'humidity' => $this->humidity,
            'luminosity' => $this->luminosity->value,
        ];
    }
}
