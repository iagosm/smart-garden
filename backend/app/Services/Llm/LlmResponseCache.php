<?php

namespace App\Services\Llm;

use App\Data\LlmResponse;
use Illuminate\Support\Facades\Cache;

// Chave: modelo + versão do prompt + prompts. Qualquer diferença nos dados gera uma nova chamada.
class LlmResponseCache
{
    public function get(string $system, string $user): ?LlmResponse
    {
        if (! $this->enabled()) {
            return null;
        }

        $cached = Cache::get($this->key($system, $user));

        return is_array($cached) ? new LlmResponse($cached['content'], $cached['model'], $cached['latencyMs']) : null;
    }

    // Só guarda respostas que passaram na validação: uma resposta ruim não pode ser repetida.
    public function put(string $system, string $user, LlmResponse $response): void
    {
        if (! $this->enabled()) {
            return;
        }

        Cache::put($this->key($system, $user), [
            'content' => $response->content,
            'model' => $response->model,
            'latencyMs' => $response->latencyMs,
        ], now()->addMinutes(config('services.llm.cache_ttl')));
    }

    private function enabled(): bool
    {
        return config('services.llm.cache_ttl') > 0;
    }

    private function key(string $system, string $user): string
    {
        return 'llm-response:'.hash('sha256', implode('|', [
            config('services.llm.model'),
            AnalysisPrompt::VERSION,
            $system,
            $user,
        ]));
    }
}
