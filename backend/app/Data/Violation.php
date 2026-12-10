<?php

namespace App\Data;

use App\Enums\Direction;
use App\Enums\Parameter;
use App\Enums\Severity;

final readonly class Violation
{
    public function __construct(
        public Parameter $parameter,
        public float|string $actual,
        public Direction $direction,
        public float $deviation,
        public Severity $severity,
        public ?float $expectedMin = null,
        public ?float $expectedMax = null,
        public ?string $expected = null,
    ) {}

    public function toArray(): array
    {
        return array_filter([
            'parameter' => $this->parameter->value,
            'expectedMin' => $this->expectedMin,
            'expectedMax' => $this->expectedMax,
            'expected' => $this->expected,
            'actual' => $this->actual,
            'direction' => $this->direction->value,
            'deviation' => $this->deviation,
            'severity' => $this->severity->value,
        ], fn ($value) => $value !== null);
    }
}
