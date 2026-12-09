<?php

namespace Tests\Unit;

use App\Exceptions\AiProviderException;
use App\Services\Ai\GeminiClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiClientTest extends TestCase
{
    public function test_embeddings_are_requested_in_batch_with_the_task_and_dimensions_and_normalized(): void
    {
        Http::fake(['*:batchEmbedContents' => Http::response(['embeddings' => [['values' => [3, 4]], ['values' => [0, 2]]]])]);

        $vectors = $this->client()->embed(['a', 'b'], GeminiClient::TASK_QUERY);

        $this->assertEqualsWithDelta([[0.6, 0.8], [0.0, 1.0]], $vectors, 0.0001);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'models/gemini-embedding-001:batchEmbedContents')
            && $r->hasHeader('x-goog-api-key', 'test-key')
            && $r['requests'][0]['taskType'] === 'RETRIEVAL_QUERY'
            && $r['requests'][0]['outputDimensionality'] === 2);
    }

    public function test_generate_sends_the_system_instruction_and_joins_the_text_parts(): void
    {
        Http::fake(['*:generateContent' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Hello '], ['text' => 'world [1]']]]]],
        ])]);

        $this->assertSame('Hello world [1]', $this->client()->generate('Be careful.', 'Question?'));
        Http::assertSent(fn (Request $r) => $r['systemInstruction']['parts'][0]['text'] === 'Be careful.');
    }

    public function test_a_missing_api_key_fails_with_a_clear_message(): void
    {
        $this->expectException(AiProviderException::class);
        $this->expectExceptionMessage('GEMINI_API_KEY is not configured');

        (new GeminiClient(null, 'https://example.test', 'chat', 'embed', 2))->generate('s', 'p');
    }

    public function test_rate_limits_become_a_friendly_error(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'quota']], 429)]);
        $this->expectExceptionMessage('rate limit');

        (new GeminiClient('k', 'https://example.test', 'chat', 'embed', 2, 5, rateLimitBackoffSeconds: [0]))->embed(['x']);
    }

    public function test_a_rate_limited_request_is_retried_before_failing(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push(['error' => ['message' => 'quota']], 429)
            ->push(['embeddings' => [['values' => [1, 0]]]])]);

        $client = new GeminiClient('k', 'https://example.test', 'chat', 'embed', 2, 5, rateLimitBackoffSeconds: [0]);

        $this->assertSame([[1.0, 0.0]], $client->embed(['x']));
        Http::assertSentCount(2);
    }

    public function test_large_documents_are_embedded_in_small_batches(): void
    {
        Http::fake(['*' => fn (Request $r) => Http::response([
            'embeddings' => array_fill(0, count($r['requests']), ['values' => [1, 0]]),
        ])]);

        $client = new GeminiClient('k', 'https://example.test', 'chat', 'embed', 2, 5, batchSize: 3, batchPauseMs: 0);

        $this->assertCount(7, $client->embed(array_fill(0, 7, 'text')));
        Http::assertSentCount(3);
    }

    private function client(): GeminiClient
    {
        return new GeminiClient('test-key', 'https://generativelanguage.googleapis.com/v1beta', 'gemini-3.5-flash-lite', 'gemini-embedding-001', 2);
    }
}
