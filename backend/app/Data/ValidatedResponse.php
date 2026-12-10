<?php

namespace App\Data;

final readonly class ValidatedResponse
{
    /**
     * @param  Recommendation[]  $recommendations
     * @param  array<int, array{description: string, reason: string}>  $discarded
     */
    public function __construct(
        public string $diagnosis,
        public array $recommendations,
        public array $discarded,
    ) {}
}
