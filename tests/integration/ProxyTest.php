<?php

declare(strict_types=1);

namespace LiteLlm\Integration\Tests;

use LiteLlm\Client\Chat\ChatRequest;
use LiteLlm\Client\Chat\Message;
use LiteLlm\Client\Embeddings\EmbeddingRequest;
use LiteLlm\Client\Exception\AuthenticationException;
use LiteLlm\Client\LiteLlmClient;
use PHPUnit\Framework\TestCase;

final class ProxyTest extends TestCase
{
    private function client(string $key = 'sk-integration-only-not-a-secret'): LiteLlmClient
    {
        return new LiteLlmClient(getenv('LITELLM_TEST_BASE_URI') ?: 'http://127.0.0.1:14000/v1', $key, defaultModel: 'assistant', timeout: 15, maxDuration: 30);
    }

    public function testModelsAndChatThroughRealProxy(): void
    {
        $client = $this->client();
        $ids = array_map(static fn ($model) => $model->id, $client->models()->list()->data);
        self::assertContains('assistant', $ids);
        self::assertContains('embeddings', $ids);
        $response = $client->chat()->create(new ChatRequest([Message::user('Hi')], n: 2));
        self::assertCount(2, $response->choices);
        self::assertSame('Hello from fixture', $response->firstChoice()->message->text());
        self::assertSame(4, $response->usage->totalTokens());
    }

    public function testStreamingThroughRealProxy(): void
    {
        $stream = $this->client()->chat()->stream(new ChatRequest([Message::user('Hi')]));
        $text = '';
        $usage = null;
        try {
            foreach ($stream as $chunk) {
                foreach ($chunk->choices as $choice) {
                    $text .= $choice->text ?? '';
                }
                $usage = $chunk->usage ?? $usage;
            }
        } finally {
            $stream->close();
        }
        self::assertSame('Hello 🌍', $text);
        self::assertNotNull($usage);
        self::assertSame(4, $usage->totalTokens());
        self::assertTrue($stream->isClosed());
    }

    public function testToolsThroughRealProxy(): void
    {
        $response = $this->client()->chat()->create(new ChatRequest(
            [Message::user('Weather?')],
            tools: [['type' => 'function', 'function' => ['name' => 'weather', 'parameters' => ['type' => 'object', 'properties' => ['city' => ['type' => 'string']]]]]],
            toolChoice: 'auto',
        ));
        self::assertNull($response->firstChoice()->message->text());
        self::assertSame('weather', $response->firstChoice()->message->toolCalls[0]->name);
        self::assertSame(['city' => 'Paris'], json_decode($response->firstChoice()->message->toolCalls[0]->arguments, true));
    }

    public function testStructuredOutputThroughRealProxy(): void
    {
        $response = $this->client()->chat()->create(new ChatRequest(
            [Message::user('Return a name as JSON.')],
            responseFormat: ['type' => 'json_schema', 'json_schema' => ['name' => 'person', 'strict' => true, 'schema' => [
                'type' => 'object', 'properties' => ['name' => ['type' => 'string']], 'required' => ['name'], 'additionalProperties' => false,
            ]]],
        ));
        self::assertSame(['name' => 'Ada'], json_decode($response->firstChoice()->message->text(), true));
    }

    public function testEmbeddingsThroughRealProxy(): void
    {
        $response = $this->client()->embeddings()->create(new EmbeddingRequest(['one', 'two'], 'embeddings'));
        self::assertCount(2, $response->data);
        self::assertSame([0.1, 0.2, 0.3], $response->data[0]->vector);
    }

    public function testInvalidKeyThroughRealProxy(): void
    {
        $this->expectException(AuthenticationException::class);
        $this->client('invalid-key')->models()->list();
    }
}
