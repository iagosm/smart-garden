<?php

namespace Tests\Unit;

use App\Data\AnalysisResult;
use App\Data\EnvironmentConditions;
use App\Data\ValidatedResponse;
use App\Enums\Action;
use App\Enums\Luminosity;
use App\Enums\Parameter;
use App\Enums\RecommendationSource;
use App\Exceptions\InvalidLlmResponseException;
use App\Models\Plant;
use App\Services\ConditionAnalyzer;
use App\Services\Llm\LlmResponseValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LlmResponseValidatorTest extends TestCase
{
    public function test_it_accepts_a_coherent_response(): void
    {
        $response = $this->validate(32, 35, Luminosity::DIRECT, [
            $this->recommendation('temperature', 'DECREASE', 'HIGH'),
            $this->recommendation('humidity', 'INCREASE', 'HIGH'),
            $this->recommendation('luminosity', 'DECREASE', 'MEDIUM'),
        ]);

        $this->assertCount(3, $response->recommendations);
        $this->assertSame([], $response->discarded);
        $this->assertSame(Parameter::TEMPERATURE, $response->recommendations[0]->parameter);
        $this->assertSame(Action::DECREASE, $response->recommendations[0]->action);
        $this->assertSame(RecommendationSource::LLM, $response->recommendations[0]->source);
    }

    public function test_it_discards_lowering_the_temperature_when_it_is_below_the_minimum(): void
    {
        $response = $this->validate(15, 65, Luminosity::INDIRECT, [
            $this->recommendation('temperature', 'DECREASE', 'MEDIUM', 'Reduza a temperatura do ambiente.'),
        ]);

        $this->assertSame([], $response->recommendations);
        $this->assertSame('Reduza a temperatura do ambiente.', $response->discarded[0]['description']);
        $this->assertStringContainsString('abaixo do ideal', $response->discarded[0]['reason']);
    }

    public function test_it_keeps_the_coherent_recommendations_when_another_is_discarded(): void
    {
        $response = $this->validate(15, 35, Luminosity::INDIRECT, [
            $this->recommendation('temperature', 'DECREASE', 'MEDIUM'),
            $this->recommendation('humidity', 'INCREASE', 'MEDIUM'),
        ]);

        $this->assertCount(1, $response->recommendations);
        $this->assertSame(Parameter::HUMIDITY, $response->recommendations[0]->parameter);
        $this->assertCount(1, $response->discarded);
    }

    public function test_it_discards_recommendations_for_parameters_without_violation(): void
    {
        $response = $this->validate(15, 65, Luminosity::INDIRECT, [
            $this->recommendation('temperature', 'INCREASE', 'MEDIUM'),
            $this->recommendation('humidity', 'INCREASE', 'LOW'),
        ]);

        $this->assertCount(1, $response->recommendations);
        $this->assertStringContainsString('Não há violação', $response->discarded[0]['reason']);
    }

    #[DataProvider('malformedRecommendations')]
    public function test_it_discards_malformed_recommendations(array $changes): void
    {
        $response = $this->validate(15, 65, Luminosity::INDIRECT, [
            array_merge($this->recommendation('temperature', 'INCREASE', 'MEDIUM'), $changes),
        ]);

        $this->assertSame([], $response->recommendations);
        $this->assertCount(1, $response->discarded);
    }

    public static function malformedRecommendations(): array
    {
        return [
            'ação desconhecida' => [['action' => 'REDUCE']],
            'prioridade desconhecida' => [['priority' => 'URGENT']],
            'parâmetro desconhecido' => [['parameter' => 'soil']],
            'justificativa vazia' => [['justification' => ' ']],
            'descrição que não é texto' => [['description' => ['Aqueça o ambiente']]],
        ];
    }

    #[DataProvider('unexpectedStructures')]
    public function test_it_rejects_responses_with_an_unexpected_structure(string $content): void
    {
        $this->expectException(InvalidLlmResponseException::class);

        (new LlmResponseValidator)->validate($content, $this->analyze(15, 65, Luminosity::INDIRECT));
    }

    public static function unexpectedStructures(): array
    {
        return [
            'resposta vazia' => [''],
            'texto em vez de JSON' => ['Aumente a temperatura do ambiente.'],
            'JSON sem diagnóstico' => ['{"recommendations": []}'],
            'recomendações fora de uma lista' => ['{"diagnosis": "Frio demais.", "recommendations": "aquecer"}'],
        ];
    }

    public function test_it_accepts_json_wrapped_in_a_code_block(): void
    {
        $content = "```json\n".json_encode([
            'diagnosis' => 'Frio demais.',
            'recommendations' => [$this->recommendation('temperature', 'INCREASE', 'MEDIUM')],
        ])."\n```";

        $response = (new LlmResponseValidator)->validate($content, $this->analyze(15, 65, Luminosity::INDIRECT));

        $this->assertCount(1, $response->recommendations);
    }

    private function validate(float $temperature, float $humidity, Luminosity $luminosity, array $recommendations): ValidatedResponse
    {
        $content = json_encode(['diagnosis' => 'Diagnóstico de teste.', 'recommendations' => $recommendations]);

        return (new LlmResponseValidator)->validate($content, $this->analyze($temperature, $humidity, $luminosity));
    }

    private function recommendation(string $parameter, string $action, string $priority, string $description = 'Ajuste o ambiente.'): array
    {
        return [
            'parameter' => $parameter,
            'action' => $action,
            'priority' => $priority,
            'description' => $description,
            'justification' => 'Justificativa de teste.',
        ];
    }

    private function analyze(float $temperature, float $humidity, Luminosity $luminosity): AnalysisResult
    {
        $plant = new Plant([
            'name' => 'Samambaia',
            'species' => 'Nephrolepis exaltata',
            'temperature_min' => 18,
            'temperature_max' => 28,
            'humidity_min' => 50,
            'humidity_max' => 80,
            'luminosity' => Luminosity::INDIRECT,
        ]);

        return (new ConditionAnalyzer)->analyze($plant, new EnvironmentConditions($temperature, $humidity, $luminosity));
    }
}