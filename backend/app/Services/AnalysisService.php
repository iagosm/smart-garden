<?php

namespace App\Services;

use App\Data\AnalysisResult;
use App\Data\EnvironmentConditions;
use App\Data\LlmResponse;
use App\Data\Recommendation;
use App\Enums\ProcessingStatus;
use App\Exceptions\InvalidLlmResponseException;
use App\Exceptions\LlmUnavailableException;
use App\Models\Analysis;
use App\Models\Plant;
use App\Services\Llm\AnalysisPrompt;
use App\Services\Llm\LlmClient;
use App\Services\Llm\LlmResponseCache;
use App\Services\Llm\LlmResponseValidator;
use App\Services\Llm\LlmUsageLimiter;
use Illuminate\Support\Facades\Log;

class AnalysisService
{
    public function __construct(
        private ConditionAnalyzer $analyzer,
        private LlmClient $llm,
        private AnalysisPrompt $prompt,
        private LlmResponseValidator $validator,
        private FallbackRecommendations $fallback,
        private LlmUsageLimiter $usage,
        private LlmResponseCache $cache,
    ) {}

    public function analyze(Plant $plant, EnvironmentConditions $conditions): Analysis
    {
        $result = $this->analyzer->analyze($plant, $conditions);

        return $plant->analyses()->create([
            'plant_snapshot' => $plant->toSnapshot(),
            'environment' => $conditions->toArray(),
            'status' => $result->status(),
            'violations' => $result->violationsToArray(),
            ...$this->advise($plant, $conditions, $result),
        ]);
    }

    private function advise(Plant $plant, EnvironmentConditions $conditions, AnalysisResult $result): array
    {
        if (! $result->hasViolations()) {
            return $this->outcome(ProcessingStatus::NOT_REQUIRED);
        }

        if (! $this->llm->isEnabled()) {
            return $this->outcome(ProcessingStatus::FALLBACK_LLM_DISABLED, $this->fallback->complete($result));
        }

        $system = $this->prompt->system();
        $user = $this->prompt->user($plant, $conditions, $result);

        $response = $this->cache->get($system, $user);
        $fromCache = $response !== null;

        if (! $fromCache) {
            if (! $this->usage->allows()) {
                Log::warning('Limite de uso da IA atingido, usando as recomendações padrão.', ['plant_id' => $plant->id]);

                return $this->outcome(ProcessingStatus::FALLBACK_LLM_RATE_LIMITED, $this->fallback->complete($result));
            }

            try {
                $response = $this->llm->chat($system, $user);
            } catch (LlmUnavailableException $exception) {
                Log::warning('IA indisponível, usando as recomendações padrão.', ['plant_id' => $plant->id, 'error' => $exception->getMessage()]);

                return $this->outcome(ProcessingStatus::FALLBACK_LLM_UNAVAILABLE, $this->fallback->complete($result));
            }

            $this->usage->record($response);
        }

        $llm = $this->metrics($response, $fromCache);

        try {
            $validated = $this->validator->validate($response->content, $result);
        } catch (InvalidLlmResponseException $exception) {
            Log::warning('Resposta inválida da IA, usando as recomendações padrão.', ['plant_id' => $plant->id, 'content' => $response->content]);

            return $this->outcome(ProcessingStatus::FALLBACK_INVALID_RESPONSE, $this->fallback->complete($result), llm: $llm);
        }

        $llm['discarded'] = $validated->discarded;

        if ($validated->recommendations === []) {
            return $this->outcome(ProcessingStatus::FALLBACK_INVALID_RESPONSE, $this->fallback->complete($result), llm: $llm);
        }

        if (! $fromCache) {
            $this->cache->put($system, $user, $response);
        }

        return $this->outcome(
            ProcessingStatus::COMPLETED,
            $this->fallback->complete($result, $validated->recommendations),
            $validated->diagnosis,
            $llm,
        );
    }

    // Resposta do cache não gasta tokens nem tempo de IA.
    private function metrics(LlmResponse $response, bool $fromCache): array
    {
        return [
            'model' => $response->model,
            'promptVersion' => AnalysisPrompt::VERSION,
            'latencyMs' => $fromCache ? null : $response->latencyMs,
            'tokens' => $fromCache ? null : $response->tokens,
            'cached' => $fromCache,
            'discarded' => [],
        ];
    }

    /**
     * @param  Recommendation[]  $recommendations
     */
    private function outcome(ProcessingStatus $status, array $recommendations = [], ?string $diagnosis = null, ?array $llm = null): array
    {
        return [
            'processing_status' => $status,
            'diagnosis' => $diagnosis,
            'recommendations' => array_map(fn (Recommendation $recommendation) => $recommendation->toArray(), $recommendations),
            'llm_meta' => $llm,
        ];
    }
}
