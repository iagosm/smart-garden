<?php

namespace Tests\Feature;

use App\Models\Plant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalysisApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_analysis(): void
    {
        $plant = Plant::factory()->create(['name' => 'Samambaia']);

        $this->postJson('/api/analyses', $this->payload($plant->id))
            ->assertCreated()
            ->assertJsonPath('data.plantId', $plant->id)
            ->assertJsonPath('data.plant.name', 'Samambaia')
            ->assertJsonPath('data.environment.temperature', 32)
            ->assertJsonPath('data.status', 'ATTENTION')
            ->assertJsonPath('data.violations.0.parameter', 'temperature')
            ->assertJsonPath('data.processingStatus', 'FALLBACK_LLM_DISABLED')
            ->assertJsonCount(3, 'data.recommendations')
            ->assertJsonPath('data.recommendations.0.source', 'FALLBACK');

        $this->assertDatabaseCount('analyses', 1);
    }

    public function test_it_rejects_invalid_input(): void
    {
        $this->postJson('/api/analyses', [
            'plantId' => 999,
            'environment' => ['temperature' => 'quente', 'luminosity' => 'SUNNY'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['plantId', 'environment.temperature', 'environment.humidity', 'environment.luminosity']);

        $this->assertDatabaseCount('analyses', 0);
    }

    public function test_it_lists_the_history_newest_first(): void
    {
        $plant = Plant::factory()->create();
        $this->postJson('/api/analyses', $this->payload($plant->id, temperature: 22));
        $this->postJson('/api/analyses', $this->payload($plant->id, temperature: 32));

        $this->getJson('/api/analyses')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.environment.temperature', 32)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 15);
    }

    public function test_it_filters_the_history_by_plant_and_processing(): void
    {
        [$fern, $cactus] = Plant::factory()->count(2)->create();
        $this->postJson('/api/analyses', $this->payload($fern->id, temperature: 22, humidity: 65, luminosity: 'INDIRECT'));
        $this->postJson('/api/analyses', $this->payload($fern->id));
        $this->postJson('/api/analyses', $this->payload($cactus->id));

        $this->getJson("/api/analyses?plantId={$fern->id}")->assertJsonCount(2, 'data');
        $this->getJson('/api/analyses?processing=fallback')->assertJsonCount(2, 'data');
        $this->getJson('/api/analyses?processing=not_required')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.processingStatus', 'NOT_REQUIRED');
    }

    public function test_it_rejects_an_unknown_processing_filter(): void
    {
        $this->getJson('/api/analyses?processing=whatever')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['processing']);
    }

    public function test_the_history_keeps_the_snapshot_after_the_plant_is_deleted(): void
    {
        $plant = Plant::factory()->create(['name' => 'Samambaia']);
        $this->postJson('/api/analyses', $this->payload($plant->id));

        $plant->delete();

        $this->getJson('/api/analyses')
            ->assertJsonPath('data.0.plantId', null)
            ->assertJsonPath('data.0.plant.name', 'Samambaia');
    }

    private function payload(int $plantId, float $temperature = 32, float $humidity = 35, string $luminosity = 'DIRECT'): array
    {
        return [
            'plantId' => $plantId,
            'environment' => compact('temperature', 'humidity', 'luminosity'),
        ];
    }
}