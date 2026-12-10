<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiDocsTest extends TestCase
{
    public function test_the_openapi_document_lists_every_route(): void
    {
        $response = $this->getJson('/docs/api.json')->assertOk();

        $this->assertSame('SmartGarden API', $response->json('info.title'));
        $this->assertEqualsCanonicalizing(
            ['/plants', '/plants/{plant}', '/analyses', '/health'],
            array_keys($response->json('paths')),
        );
    }

    public function test_the_analysis_example_is_the_case_scenario(): void
    {
        $example = $this->getJson('/docs/api.json')
            ->assertOk()
            ->json('paths./analyses.post.requestBody.content.application/json.example');

        $this->assertSame(
            ['plantId' => 1, 'environment' => ['temperature' => 32, 'humidity' => 35, 'luminosity' => 'DIRECT']],
            $example,
        );
    }

    public function test_the_documentation_page_is_public(): void
    {
        // Sessão em banco, como no Docker: a página não pode depender dela.
        config(['session.driver' => 'database']);

        $this->get('/docs/api')->assertOk()->assertSee('SmartGarden API');
    }
}
