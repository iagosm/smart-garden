<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_blocks_an_ip_that_exceeds_the_request_limit(): void
    {
        config(['app.api_rate_limit' => 3]);

        for ($i = 0; $i < 3; $i++) {
            $this->getJson('/api/plants')->assertOk();
        }

        $this->getJson('/api/plants')
            ->assertStatus(429)
            ->assertJson(['message' => 'Muitas requisições. Aguarde um minuto e tente de novo.'])
            ->assertHeader('Retry-After');
    }

    public function test_the_limit_is_counted_per_ip(): void
    {
        config(['app.api_rate_limit' => 1]);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->getJson('/api/plants')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->getJson('/api/plants')->assertStatus(429);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->getJson('/api/plants')->assertOk();
    }
}
