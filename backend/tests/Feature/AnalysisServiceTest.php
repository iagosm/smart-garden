<?php

namespace Tests\Feature;

use App\Data\EnvironmentConditions;
use App\Enums\ConditionStatus;
use App\Enums\Luminosity;
use App\Enums\ProcessingStatus;
use App\Models\Analysis;
use App\Models\Plant;
use App\Services\AnalysisService;
use App\Services\Llm\LlmUsageLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AnalysisServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.llm.base_url' => 'https://llm.test/v1',
            'services.llm.api_key' => 'test-key',
            'services.llm.model' => 'test-model',
            'services.llm.temperature' => null,
        ]);

        Http::preventStrayRequests();
    }

    public function test_conditions_within_range_do_not_call_the_llm(): void
    {
        Http::fake();

        $analysis = $this->analyze(22, 65, Luminosity::INDIRECT);

        $this->assertSame(ConditionStatus::OK, $analysis->status);
        $this->assertSame(ProcessingStatus::NOT_REQUIRED, $analysis->processing_status);
        $this->assertSame([], $analysis->recommendations);
        Http::assertNothingSent();
    }

    public function test_it_uses_the_fallback_when_the_llm_is_disabled(): void
    {
        config(['services.llm.base_url' => null]);

        $analysis = $this->analyze(32, 35, Luminosity::DIRECT);

        $this->assertSame(ProcessingStatus::FALLBACK_LLM_DISABLED, $analysis->processing_status);
        $this->assertCount(3, $analysis->recommendations);
        $this->assertSame(['FALLBACK'], array_unique(array_column($analysis->recommendations, 'source')));
    }

    public function test_it_uses_the_fallback_when_the_llm_is_unavailable(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $analysis = $this->analyze(32, 35, Luminosity::DIRECT);

        $this->assertSame(ProcessingStatus::FALLBACK_LLM_UNAVAILABLE, $analysis->processing_status);
        $this->assertCount(3, $analysis->recommendations);
        $this->assertNull($analysis->llm_meta);
        $this->assertDatabaseCount('analyses', 1);
    }

    public function test_it_uses_the_fallback_when_the_llm_response_is_invalid(): void
    {
        $this->fakeLlm('Desculpe, não consegui analisar.');

        $analysis = $this->analyze(32, 35, Luminosity::DIRECT);

        $this->assertSame(ProcessingStatus::FALLBACK_INVALID_RESPONSE, $analysis->processing_status);
        $this->assertSame('FALLBACK', $analysis->recommendations[0]['source']);
        $this->assertSame('test-model', $analysis->llm_meta['model']);
    }

    public function test_it_completes_with_the_llm_recommendations(): void
    {
        $this->fakeLlm(json_encode([
            'diagnosis' => 'Calor, ar seco e luz demais.',
            'recommendations' => [
                $this->recommendation('temperature', 'DECREASE'),
                $this->recommendation('humidity', 'INCREASE'),
                $this->recommendation('luminosity', 'DECREASE'),
            ],
        ]));

        $analysis = $this->analyze(32, 35, Luminosity::DIRECT);

        $this->assertSame(ProcessingStatus::COMPLETED, $analysis->processing_status);
        $this->assertSame('Calor, ar seco e luz demais.', $analysis->diagnosis);
        $this->assertSame(['LLM'], array_unique(array_column($analysis->recommendations, 'source')));
        $this->assertSame('v1', $analysis->llm_meta['promptVersion']);
    }

    public function test_a_contradictory_recommendation_is_replaced_by_the_fallback(): void
    {
        $this->fakeLlm(json_encode([
            'diagnosis' => 'Frio e ar seco.',
            'recommendations' => [
                $this->recommendation('temperature', 'DECREASE'),
                $this->recommendation('humidity', 'INCREASE'),
            ],
        ]));

        $analysis = $this->analyze(15, 35, Luminosity::INDIRECT);

        $this->assertSame(ProcessingStatus::COMPLETED, $analysis->processing_status);
        $this->assertSame(['FALLBACK', 'INCREASE'], [$analysis->recommendations[0]['source'], $analysis->recommendations[0]['action']]);
        $this->assertSame('LLM', $analysis->recommendations[1]['source']);
        $this->assertCount(1, $analysis->llm_meta['discarded']);
    }

    public function test_it_falls_back_when_every_recommendation_is_discarded(): void
    {
        $this->fakeLlm(json_encode([
            'diagnosis' => 'Calor demais.',
            'recommendations' => [$this->recommendation('temperature', 'DECREASE', 'Reduza a temperatura do ambiente.')],
        ]));

        $analysis = $this->analyze(15, 65, Luminosity::INDIRECT);

        $this->assertSame(ProcessingStatus::FALLBACK_INVALID_RESPONSE, $analysis->processing_status);
        $this->assertSame('INCREASE', $analysis->recommendations[0]['action']);
        $this->assertSame('Reduza a temperatura do ambiente.', $analysis->llm_meta['discarded'][0]['description']);
        $this->assertNull($analysis->diagnosis);
    }

    public function test_it_uses_the_fallback_when_the_llm_call_limit_is_reached(): void
    {
        config(['services.llm.max_calls_per_minute' => 2, 'services.llm.cache_ttl' => 0]);
        $this->fakeLlm(json_encode([
            'diagnosis' => 'Frio.',
            'recommendations' => [$this->recommendation('temperature', 'INCREASE')],
        ]));

        $first = $this->analyze(15, 65, Luminosity::INDIRECT);
        $second = $this->analyze(15, 65, Luminosity::INDIRECT);
        $third = $this->analyze(15, 65, Luminosity::INDIRECT);

        $this->assertSame(ProcessingStatus::COMPLETED, $first->processing_status);
        $this->assertSame(ProcessingStatus::COMPLETED, $second->processing_status);
        $this->assertSame(ProcessingStatus::FALLBACK_LLM_RATE_LIMITED, $third->processing_status);
        $this->assertSame('INCREASE', $third->recommendations[0]['action']);
        Http::assertSentCount(2);
    }

    public function test_analyses_without_violations_do_not_use_the_llm_call_limit(): void
    {
        config(['services.llm.max_calls_per_minute' => 1]);
        $this->fakeLlm(json_encode([
            'diagnosis' => 'Frio.',
            'recommendations' => [$this->recommendation('temperature', 'INCREASE')],
        ]));

        $this->analyze(22, 65, Luminosity::INDIRECT);
        $this->analyze(22, 65, Luminosity::INDIRECT);

        $this->assertSame(ProcessingStatus::COMPLETED, $this->analyze(15, 65, Luminosity::INDIRECT)->processing_status);
        Http::assertSentCount(1);
    }

    public function test_it_records_the_tokens_used_by_the_llm(): void
    {
        $this->fakeLlm($this->validResponse(), totalTokens: 812);

        $analysis = $this->analyze(15, 65, Luminosity::INDIRECT);

        $this->assertSame(['prompt' => 600, 'completion' => 212, 'total' => 812], $analysis->llm_meta['tokens']);
        $this->assertFalse($analysis->llm_meta['cached']);
        $this->assertSame(812, app(LlmUsageLimiter::class)->tokensUsedToday());
    }

    public function test_it_uses_the_fallback_when_the_daily_token_budget_is_spent(): void
    {
        config(['services.llm.max_tokens_per_day' => 1000, 'services.llm.cache_ttl' => 0]);
        $this->fakeLlm($this->validResponse(), totalTokens: 1200);

        $first = $this->analyze(15, 65, Luminosity::INDIRECT);
        $second = $this->analyze(15, 65, Luminosity::INDIRECT);

        $this->assertSame(ProcessingStatus::COMPLETED, $first->processing_status);
        $this->assertSame(ProcessingStatus::FALLBACK_LLM_RATE_LIMITED, $second->processing_status);
        Http::assertSentCount(1);
    }

    public function test_an_identical_analysis_reuses_the_cached_llm_response(): void
    {
        $this->fakeLlm($this->validResponse(), totalTokens: 812);

        $first = $this->analyze(15, 65, Luminosity::INDIRECT);
        $second = $this->analyze(15, 65, Luminosity::INDIRECT);

        Http::assertSentCount(1);
        $this->assertSame(ProcessingStatus::COMPLETED, $second->processing_status);
        $this->assertSame($first->recommendations, $second->recommendations);
        $this->assertTrue($second->llm_meta['cached']);
        $this->assertNull($second->llm_meta['tokens']);
        $this->assertSame(812, app(LlmUsageLimiter::class)->tokensUsedToday());
    }

    public function test_different_conditions_do_not_use_the_cache(): void
    {
        $this->fakeLlm($this->validResponse());

        $this->analyze(15, 65, Luminosity::INDIRECT);
        $this->analyze(14, 65, Luminosity::INDIRECT);

        Http::assertSentCount(2);
    }

    public function test_an_invalid_response_is_not_cached(): void
    {
        $this->fakeLlm('Desculpe, não consegui analisar.');

        $this->analyze(15, 65, Luminosity::INDIRECT);
        $second = $this->analyze(15, 65, Luminosity::INDIRECT);

        Http::assertSentCount(2);
        $this->assertSame(ProcessingStatus::FALLBACK_INVALID_RESPONSE, $second->processing_status);
    }

    private function analyze(float $temperature, float $humidity, Luminosity $luminosity): Analysis
    {
        return app(AnalysisService::class)->analyze(
            Plant::factory()->create(),
            new EnvironmentConditions($temperature, $humidity, $luminosity),
        );
    }

    private function validResponse(): string
    {
        return json_encode([
            'diagnosis' => 'Frio.',
            'recommendations' => [$this->recommendation('temperature', 'INCREASE')],
        ]);
    }

    private function fakeLlm(string $content, ?int $totalTokens = null): void
    {
        Http::fake(['*' => Http::response(array_filter([
            'model' => 'test-model',
            'choices' => [['message' => ['content' => $content]]],
            'usage' => $totalTokens ? ['prompt_tokens' => 600, 'completion_tokens' => $totalTokens - 600, 'total_tokens' => $totalTokens] : null,
        ]))]);
    }

    private function recommendation(string $parameter, string $action, string $description = 'Ajuste o ambiente.'): array
    {
        return [
            'parameter' => $parameter,
            'action' => $action,
            'priority' => 'MEDIUM',
            'description' => $description,
            'justification' => 'Justificativa de teste.',
        ];
    }
}