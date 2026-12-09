<?php

namespace App\Services\Ai;

use App\Contracts\ChatModel;
use App\Contracts\EmbeddingProvider;
use App\Exceptions\AiProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Google Gemini API client (REST) for embeddings and text generation.
 *
 * @see https://ai.google.dev/api/embeddings
 * @see https://ai.google.dev/api/generate-content
 */
class GeminiClient implements ChatModel, EmbeddingProvider
{
    public function __construct(
        private readonly ?string $apiKey,
        private readonly string $baseUrl,
        private readonly string $chatModel,
        private readonly string $embeddingModel,
        private readonly int $dimensions,
        private readonly int $timeout = 60,
        private readonly int $batchSize = 16,
        private readonly int $batchPauseMs = 12000,
        private readonly array $rateLimitBackoffSeconds = [20, 40, 65],
    ) {}

    public function embed(array $texts, string $task = self::TASK_DOCUMENT): array
    {
        $vectors = [];
        $batches = array_chunk($texts, max(1, min(100, $this->batchSize)));

        foreach ($batches as $i => $batch) {
            // The free tier limits tokens per minute: pace large documents instead of failing.
            if ($i > 0 && $this->batchPauseMs > 0) {
                usleep($this->batchPauseMs * 1000);
            }

            $requests = array_map(fn (string $text) => [
                'model' => "models/{$this->embeddingModel}",
                'content' => ['parts' => [['text' => $text]]],
                'taskType' => $task,
                'outputDimensionality' => $this->dimensions,
            ], $batch);

            $response = $this->post("models/{$this->embeddingModel}:batchEmbedContents", ['requests' => $requests]);

            foreach ($response->json('embeddings', []) as $embedding) {
                $vectors[] = $this->normalize($embedding['values'] ?? []);
            }
        }

        if (count($vectors) !== count($texts)) {
            throw new AiProviderException('The embedding service returned an unexpected number of vectors.');
        }

        return $vectors;
    }

    public function generate(string $systemInstruction, string $prompt): string
    {
        $response = $this->post("models/{$this->chatModel}:generateContent", [
            'systemInstruction' => ['parts' => [['text' => $systemInstruction]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 1200],
        ], backoff: [4]);

        $parts = $response->json('candidates.0.content.parts', []);
        $text = trim(implode('', array_column($parts, 'text')));

        if ($text === '') {
            $reason = $response->json('candidates.0.finishReason') ?? $response->json('promptFeedback.blockReason') ?? 'unknown';
            throw new AiProviderException("The model returned an empty answer (reason: {$reason}).");
        }

        return $text;
    }

    /** @param list<int>|null $backoff seconds to wait before each retry after a 429 */
    private function post(string $path, array $payload, ?array $backoff = null): Response
    {
        if (blank($this->apiKey)) {
            throw new AiProviderException('GEMINI_API_KEY is not configured on the server.');
        }

        foreach ([...($backoff ?? $this->rateLimitBackoffSeconds), null] as $wait) {
            try {
                return $this->http()->post($path, $payload)->throw();
            } catch (RequestException $e) {
                if ($e->response->status() !== 429 || $wait === null) {
                    $this->fail($e);
                }
                // Honour the server's retry hint when it sends one, e.g. "retryDelay": "31s".
                $hint = collect($e->response->json('error.details', []))->firstWhere('retryDelay')['retryDelay'] ?? null;
                sleep($hint ? min(90, max($wait, (int) ceil((float) $hint))) : $wait);
            } catch (ConnectionException $e) {
                throw new AiProviderException('Could not reach the AI provider.', 0, $e);
            }
        }

        throw new AiProviderException('The AI provider did not respond.');
    }

    private function fail(RequestException $e): never
    {
        $status = $e->response->status();
        $detail = $e->response->json('error.message') ?? 'request failed';

        throw new AiProviderException(
            $status === 429
                ? 'The AI provider rate limit was reached. Please wait a minute and try again.'
                : "AI provider error ({$status}): {$detail}",
            $status,
            $e,
        );
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(rtrim($this->baseUrl, '/'))
            ->withHeaders(['x-goog-api-key' => (string) $this->apiKey])
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout)
            // Retry brief network and server hiccups; rate limits are handled in post().
            ->retry(2, 1500, function (\Throwable $e) {
                return $e instanceof ConnectionException
                    || ($e instanceof RequestException && in_array($e->response->status(), [500, 502, 503, 504], true));
            }, throw: false);
    }

    /**
     * Gemini recommends normalizing vectors when a reduced dimensionality is requested.
     *
     * @param  list<float>  $vector
     * @return list<float>
     */
    private function normalize(array $vector): array
    {
        $norm = sqrt(array_sum(array_map(fn ($v) => $v * $v, $vector)));

        return $norm > 0 ? array_map(fn ($v) => $v / $norm, $vector) : $vector;
    }
}
