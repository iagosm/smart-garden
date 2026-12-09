<?php

namespace Tests\Unit;

use App\Data\AnalysisResult;
use App\Data\EnvironmentConditions;
use App\Enums\ConditionStatus;
use App\Enums\Direction;
use App\Enums\Luminosity;
use App\Enums\Parameter;
use App\Enums\Severity;
use App\Models\Plant;
use App\Services\ConditionAnalyzer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ConditionAnalyzerTest extends TestCase
{
    public function test_conditions_within_range_have_no_violations(): void
    {
        $result = $this->analyze(temperature: 22, humidity: 65, luminosity: Luminosity::INDIRECT);

        $this->assertSame([], $result->violations);
        $this->assertSame(ConditionStatus::OK, $result->status());
    }

    public function test_values_exactly_on_the_limits_are_within_range(): void
    {
        $this->assertSame([], $this->analyze(18, 50, Luminosity::INDIRECT)->violations);
        $this->assertSame([], $this->analyze(28, 80, Luminosity::INDIRECT)->violations);
    }

    public function test_it_detects_every_violation_from_the_case_example(): void
    {
        $result = $this->analyze(temperature: 32, humidity: 35, luminosity: Luminosity::DIRECT);

        $this->assertSame(ConditionStatus::ATTENTION, $result->status());
        $this->assertCount(3, $result->violations);

        [$temperature, $humidity, $luminosity] = $result->violations;

        $this->assertSame(Parameter::TEMPERATURE, $temperature->parameter);
        $this->assertSame(Direction::ABOVE, $temperature->direction);
        $this->assertSame(4.0, $temperature->deviation);
        $this->assertSame(Severity::HIGH, $temperature->severity);

        $this->assertSame(Parameter::HUMIDITY, $humidity->parameter);
        $this->assertSame(Direction::BELOW, $humidity->direction);
        $this->assertSame(15.0, $humidity->deviation);
        $this->assertSame(Severity::MEDIUM, $humidity->severity);

        $this->assertSame(Parameter::LUMINOSITY, $luminosity->parameter);
        $this->assertSame(Direction::ABOVE, $luminosity->direction);
        $this->assertSame(Severity::MEDIUM, $luminosity->severity);
    }

    public function test_temperature_below_minimum_points_down(): void
    {
        $violation = $this->analyze(15, 65, Luminosity::INDIRECT)->violations[0];

        $this->assertSame(Direction::BELOW, $violation->direction);
        $this->assertSame(3.0, $violation->deviation);
    }

    public function test_humidity_above_maximum_points_up(): void
    {
        $violation = $this->analyze(22, 90, Luminosity::INDIRECT)->violations[0];

        $this->assertSame(Parameter::HUMIDITY, $violation->parameter);
        $this->assertSame(Direction::ABOVE, $violation->direction);
        $this->assertSame(10.0, $violation->deviation);
    }

    public function test_less_light_than_needed_points_down(): void
    {
        $violation = $this->analyze(22, 65, Luminosity::LOW)->violations[0];

        $this->assertSame(Parameter::LUMINOSITY, $violation->parameter);
        $this->assertSame(Direction::BELOW, $violation->direction);
        $this->assertSame(Severity::MEDIUM, $violation->severity);
    }

    #[DataProvider('temperatureSeverities')]
    public function test_temperature_severity_thresholds(float $temperature, Severity $expected): void
    {
        $violation = $this->analyze($temperature, 65, Luminosity::INDIRECT)->violations[0];

        $this->assertSame($expected, $violation->severity);
    }

    public static function temperatureSeverities(): array
    {
        return [
            '1 °C acima do máximo' => [29.0, Severity::LOW],
            '2 °C acima do máximo' => [30.0, Severity::MEDIUM],
            '4 °C acima do máximo' => [32.0, Severity::HIGH],
            '2 °C abaixo do mínimo' => [16.0, Severity::MEDIUM],
        ];
    }

    #[DataProvider('humiditySeverities')]
    public function test_humidity_severity_thresholds(float $humidity, Severity $expected): void
    {
        $violation = $this->analyze(22, $humidity, Luminosity::INDIRECT)->violations[0];

        $this->assertSame($expected, $violation->severity);
    }

    public static function humiditySeverities(): array
    {
        return [
            '5 pp abaixo do mínimo' => [45.0, Severity::LOW],
            '10 pp abaixo do mínimo' => [40.0, Severity::MEDIUM],
            '20 pp abaixo do mínimo' => [30.0, Severity::HIGH],
        ];
    }

    public function test_luminosity_two_levels_away_is_high(): void
    {
        $result = $this->analyze(22, 65, Luminosity::DIRECT, plantLuminosity: Luminosity::LOW);

        $this->assertSame(Severity::HIGH, $result->violations[0]->severity);
    }

    private function analyze(
        float $temperature,
        float $humidity,
        Luminosity $luminosity,
        Luminosity $plantLuminosity = Luminosity::INDIRECT,
    ): AnalysisResult {
        $plant = new Plant([
            'name' => 'Samambaia',
            'species' => 'Nephrolepis exaltata',
            'temperature_min' => 18,
            'temperature_max' => 28,
            'humidity_min' => 50,
            'humidity_max' => 80,
            'luminosity' => $plantLuminosity,
        ]);

        return (new ConditionAnalyzer)->analyze(
            $plant,
            new EnvironmentConditions($temperature, $humidity, $luminosity),
        );
    }
}