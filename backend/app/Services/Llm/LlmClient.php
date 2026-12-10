<?php

namespace App\Services\Llm;

use App\Data\LlmResponse;
use App\Exceptions\LlmUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class LlmClient
{
    public function isEnabled(): bool
    {
        return filled(config('services.llm.base_url')) && filled(config('services.llm.model'));
    }

    public function chat(string $system, string $user): LlmResponse
    {
        $apiKey = config('services.llm.api_key');
        $temperature = config('services.llm.temperature');

        $payload = [
            'model' => config('services.llm.model'),
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
        ];

        if (filled($temperature)) {
            $payload['temperature'] = (float) $temperature;
        }

        $startedAt = hrtime(true);

        try {
            $response = Http::acceptJson()
                ->when(filled($apiKey), fn (PendingRequest $http) => $http->withToken($apiKey))
                ->connectTimeout(5)
                ->timeout(config('services.llm.timeout'))
                ->retry(2, 500, fn ($exception) => $exception instanceof RequestException
                    && ($exception->response->serverError() || $exception->response->status() === 429))
                ->post(rtrim(config('services.llm.base_url'), '/').'/chat/completions', $payload);
        } catch (ConnectionException|RequestException $exception) {
            throw new LlmUnavailableException($exception->getMessage(), previous: $exception);
        }

        return new LlmResponse(
            content: (string) $response->json('choices.0.message.content'),
            model: $response->json('model') ?? config('services.llm.model'),
            latencyMs: (int) ((hrtime(true) - $startedAt) / 1_000_000),
            tokens: $this->tokens($response->json('usage')),
        );
    }

    // Consumo informado pelo provedor no padrão da OpenAI (campo "usage").
    private function tokens(mixed $usage): ?array
    {
        if (! is_array($usage) || ! isset($usage['total_tokens'])) {
            return null;
        }

        return [
            'prompt' => (int) ($usage['prompt_tokens'] ?? 0),
            'completion' => (int) ($usage['completion_tokens'] ?? 0),
            'total' => (int) $usage['total_tokens'],
        ];
    }
}
