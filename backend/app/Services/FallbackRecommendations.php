<?php

namespace App\Services;

use App\Data\AnalysisResult;
use App\Data\Recommendation;
use App\Data\Violation;
use App\Enums\Direction;
use App\Enums\Luminosity;
use App\Enums\Parameter;
use App\Enums\RecommendationSource;

class FallbackRecommendations
{
    private const DESCRIPTIONS = [
        'temperature' => [
            'ABOVE' => 'Leve a planta para um local mais fresco, longe do sol direto e de aparelhos que esquentam.',
            'BELOW' => 'Leve a planta para um local mais quente, longe de janelas frias e de correntes de ar.',
        ],
        'humidity' => [
            'ABOVE' => 'Melhore a ventilação do ambiente e espace as regas.',
            'BELOW' => 'Aumente a umidade do ar: borrife água nas folhas ou use um umidificador.',
        ],
        'luminosity' => [
            'ABOVE' => 'Afaste a planta da janela ou filtre a luz com uma cortina.',
            'BELOW' => 'Aproxime a planta de uma janela ou de uma fonte de luz mais forte.',
        ],
    ];

    /**
     * @param  Recommendation[]  $accepted
     * @return Recommendation[]
     */
    public function complete(AnalysisResult $result, array $accepted = []): array
    {
        $byParameter = [];

        foreach ($accepted as $recommendation) {
            $byParameter[$recommendation->parameter->value] = $recommendation;
        }

        return array_map(
            fn (Violation $violation) => $byParameter[$violation->parameter->value] ?? $this->for($violation),
            $result->violations,
        );
    }

    public function for(Violation $violation): Recommendation
    {
        return new Recommendation(
            parameter: $violation->parameter,
            action: $violation->direction->correctiveAction(),
            priority: $violation->severity,
            description: self::DESCRIPTIONS[$violation->parameter->value][$violation->direction->value],
            justification: $this->justification($violation),
            source: RecommendationSource::FALLBACK,
        );
    }

    private function justification(Violation $violation): string
    {
        $above = $violation->direction === Direction::ABOVE;
        $side = $above ? 'acima do máximo' : 'abaixo do mínimo';
        $limit = $above ? $violation->expectedMax : $violation->expectedMin;

        return match ($violation->parameter) {
            Parameter::TEMPERATURE => "A temperatura está {$this->number($violation->deviation)} °C {$side} recomendado ({$this->number($limit)} °C).",
            Parameter::HUMIDITY => "A umidade está {$this->number($violation->deviation)} pontos percentuais {$side} recomendado ({$this->number($limit)} %).",
            Parameter::LUMINOSITY => 'A planta está em '.Luminosity::from($violation->actual)->label().', mas o ideal é '.Luminosity::from($violation->expected)->label().'.',
        };
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', ''), '0'), ',');
    }
}
