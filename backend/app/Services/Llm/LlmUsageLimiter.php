<?php

namespace App\Services\Llm;

use App\Data\LlmResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

// Limite global (não por IP): a cota do provedor é uma só para a aplicação inteira.
class LlmUsageLimiter
{
    public function allows(): bool
    {
        return $this->withinDailyTokens() && $this->reserveCall();
    }

    public function record(LlmResponse $response): void
    {
        if ($response->totalTokens() === 0) {
            return;
        }

        Cache::add($this->dailyKey(), 0, now()->endOfDay());
        Cache::increment($this->dailyKey(), $response->totalTokens());
    }

    public function tokensUsedToday(): int
    {
        return (int) Cache::get($this->dailyKey(), 0);
    }

    private function withinDailyTokens(): bool
    {
        $max = config('services.llm.max_tokens_per_day');

        return $max <= 0 || $this->tokensUsedToday() < $max;
    }

    private function reserveCall(): bool
    {
        $max = config('services.llm.max_calls_per_minute');

        return $max <= 0 || RateLimiter::attempt('llm-calls', $max, fn () => true, 60);
    }

    private function dailyKey(): string
    {
        return 'llm-tokens:'.now()->toDateString();
    }
}
