<?php

namespace App\Data;

final readonly class LlmResponse
{
    /**
     * @param  array{prompt: int, completion: int, total: int}|null  $tokens  null quando o provedor não informa o uso
     */
    public function __construct(
        public string $content,
        public string $model,
        public int $latencyMs,
        public ?array $tokens = null,
    ) {}

    public function totalTokens(): int
    {
        return $this->tokens['total'] ?? 0;
    }
}
