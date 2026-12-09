<?php

namespace App\Data;

final readonly class LlmResponse
{
    public function __construct(
        public string $content,
        public string $model,
        public int $latencyMs,
    ) {}
}