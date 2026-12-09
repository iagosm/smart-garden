<?php

namespace Tests\Feature;

use App\Models\Plant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlantApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_plants(): void
    {
        Plant::factory()->create(['name' => 'Samambaia']);
        Plant::factory()->create(['name' => 'Cacto']);

        $this->getJson('/api/plants')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Cacto');
    }

    public function test_it_creates_a_plant(): void
    {
        $this->postJson('/api/plants', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('data.name', 'Samambaia')
            ->assertJsonPath('data.parameters.temperature.max', 28)
            ->assertJsonPath('data.parameters.luminosity', 'INDIRECT');

        $this->assertDatabaseHas('plants', ['name' => 'Samambaia', 'temperature_max' => 28]);
    }

    public function test_it_rejects_missing_fields(): void
    {
        $this->postJson('/api/plants', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name',
                'species',
                'parameters.temperature.min',
                'parameters.temperature.max',
                'parameters.humidity.min',
                'parameters.humidity.max',
                'parameters.luminosity',
            ]);
    }

    public function test_it_rejects_inconsistent_values(): void
    {
        $payload = $this->validPayload();
        $payload['parameters']['temperature'] = ['min' => 30, 'max' => 20];
        $payload['parameters']['humidity']['max'] = 150;
        $payload['parameters']['luminosity'] = 'MUITA_LUZ';

        $this->postJson('/api/plants', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'parameters.temperature.max',
                'parameters.humidity.max',
                'parameters.luminosity',
            ]);

        $this->assertDatabaseCount('plants', 0);
    }

    public function test_it_updates_a_plant(): void
    {
        $plant = Plant::factory()->create();
        $payload = $this->validPayload();
        $payload['name'] = 'Samambaia da sala';

        $this->putJson("/api/plants/{$plant->id}", $payload)
            ->assertOk()
            ->assertJsonPath('data.name', 'Samambaia da sala');
    }

    public function test_it_deletes_a_plant(): void
    {
        $plant = Plant::factory()->create();

        $this->deleteJson("/api/plants/{$plant->id}")->assertNoContent();

        $this->assertModelMissing($plant);
    }

    public function test_it_returns_404_for_unknown_plant(): void
    {
        $this->getJson('/api/plants/999')
            ->assertNotFound()
            ->assertJson(['message' => 'Recurso não encontrado.']);
    }

    private function validPayload(): array
    {
        return [
            'name' => 'Samambaia',
            'species' => 'Nephrolepis exaltata',
            'parameters' => [
                'temperature' => ['min' => 18, 'max' => 28],
                'humidity' => ['min' => 50, 'max' => 80],
                'luminosity' => 'INDIRECT',
            ],
        ];
    }
}