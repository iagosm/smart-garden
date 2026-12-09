<?php

namespace App\Services;

use App\Data\AnalysisResult;
use App\Data\EnvironmentConditions;
use App\Data\Violation;
use App\Enums\Direction;
use App\Enums\Luminosity;
use App\Enums\Severity;
use App\Models\Plant;

class ConditionAnalyzer
{
    /**
     * Desvio a partir do qual a violação vira MEDIUM ou HIGH.
     * Abaixo de "medium" é LOW. Temperatura em °C, umidade em pontos percentuais.
     */
    private const THRESHOLDS = [
        'temperature' => ['medium' => 2.0, 'high' => 4.0],
        'humidity' => ['medium' => 10.0, 'high' => 20.0],
    ];

    public function analyze(Plant $plant, EnvironmentConditions $conditions): AnalysisResult
    {
        $violations = array_filter([
            $this->checkRange('temperature', $conditions->temperature, $plant->temperature_min, $plant->temperature_max),
            $this->checkRange('humidity', $conditions->humidity, $plant->humidity_min, $plant->humidity_max),
            $this->checkLuminosity($conditions->luminosity, $plant->luminosity),
        ]);

        return new AnalysisResult(array_values($violations));
    }

    private function checkRange(string $parameter, float $actual, float $min, float $max): ?Violation
    {
        if ($actual >= $min && $actual <= $max) {
            return null;
        }

        $direction = $actual > $max ? Direction::ABOVE : Direction::BELOW;
        $deviation = round($direction === Direction::ABOVE ? $actual - $max : $min - $actual, 1);

        return new Violation(
            parameter: $parameter,
            actual: $actual,
            direction: $direction,
            deviation: $deviation,
            severity: $this->rangeSeverity($parameter, $deviation),
            expectedMin: $min,
            expectedMax: $max,
        );
    }

    private function rangeSeverity(string $parameter, float $deviation): Severity
    {
        $limits = self::THRESHOLDS[$parameter];

        return match (true) {
            $deviation >= $limits['high'] => Severity::HIGH,
            $deviation >= $limits['medium'] => Severity::MEDIUM,
            default => Severity::LOW,
        };
    }

    private function checkLuminosity(Luminosity $actual, Luminosity $expected): ?Violation
    {
        if ($actual === $expected) {
            return null;
        }

        $levels = $actual->level() - $expected->level();

        return new Violation(
            parameter: 'luminosity',
            actual: $actual->value,
            direction: $levels > 0 ? Direction::ABOVE : Direction::BELOW,
            deviation: abs($levels),
            severity: abs($levels) >= 2 ? Severity::HIGH : Severity::MEDIUM,
            expected: $expected->value,
        );
    }
}