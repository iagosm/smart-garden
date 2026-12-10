<?php

namespace Tests\Unit;

use App\Exceptions\LlmUnavailableException;
use App\Services\Llm\LlmClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class LlmClientTest extends TestCase
{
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
        Sleep::fake();
    }

    public function test_it_returns_the_message_content(): void
    {
        Http::fake([
            'llm.test/v1/chat/completions' => Http::response([
                'model' => 'test-model',
                'choices' => [['message' => ['content' => '{"diagnosis":"ok"}']]],
            ]),
        ]);

        $response = app(LlmClient::class)->chat('system', 'user');

        $this->assertSame('{"diagnosis":"ok"}', $response->content);
        $this->assertSame('test-model', $response->model);
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer test-key')
            && $request['model'] === 'test-model');
    }

    public function test_it_reads_the_token_usage_reported_by_the_provider(): void
    {
        Http::fake(['*' => Http::response([
            'model' => 'test-model',
            'choices' => [['message' => ['content' => '{}']]],
            'usage' => ['prompt_tokens' => 600, 'completion_tokens' => 212, 'total_tokens' => 812],
        ])]);

        $response = app(LlmClient::class)->chat('system', 'user');

        $this->assertSame(['prompt' => 600, 'completion' => 212, 'total' => 812], $response->tokens);
        $this->assertSame(812, $response->totalTokens());
    }

    public function test_token_usage_is_null_when_the_provider_does_not_report_it(): void
    {
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => '{}']]]])]);

        $response = app(LlmClient::class)->chat('system', 'user');

        $this->assertNull($response->tokens);
        $this->assertSame(0, $response->totalTokens());
    }

    public function test_server_errors_are_retried_once_before_giving_up(): void
    {
        Http::fake(['*' => Http::response(null, 503)]);

        $this->assertThrows(fn () => app(LlmClient::class)->chat('system', 'user'), LlmUnavailableException::class);

        Http::assertSentCount(2);
    }

    public function test_connection_failures_are_not_retried(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->assertThrows(fn () => app(LlmClient::class)->chat('system', 'user'), LlmUnavailableException::class);

        Http::assertSentCount(1);
    }

    public function test_it_is_disabled_without_a_base_url(): void
    {
        config(['services.llm.base_url' => null]);

        $this->assertFalse(app(LlmClient::class)->isEnabled());
    }

    public function test_temperature_is_only_sent_when_configured(): void
    {
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => '{}']]]])]);

        app(LlmClient::class)->chat('system', 'user');
        config(['services.llm.temperature' => '0.3']);
        app(LlmClient::class)->chat('system', 'user');

        $requests = Http::recorded();
        $this->assertArrayNotHasKey('temperature', $requests[0][0]->data());
        $this->assertSame(0.3, $requests[1][0]->data()['temperature']);
    }
}