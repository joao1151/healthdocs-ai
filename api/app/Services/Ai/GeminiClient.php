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
    private const MAX_BATCH = 100;

    public function __construct(
        private readonly ?string $apiKey,
        private readonly string $baseUrl,
        private readonly string $chatModel,
        private readonly string $embeddingModel,
        private readonly int $dimensions,
        private readonly int $timeout = 60,
    ) {}

    public function embed(array $texts, string $task = self::TASK_DOCUMENT): array
    {
        $vectors = [];

        foreach (array_chunk($texts, self::MAX_BATCH) as $batch) {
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
        ]);

        $parts = $response->json('candidates.0.content.parts', []);
        $text = trim(implode('', array_column($parts, 'text')));

        if ($text === '') {
            $reason = $response->json('candidates.0.finishReason') ?? $response->json('promptFeedback.blockReason') ?? 'unknown';
            throw new AiProviderException("The model returned an empty answer (reason: {$reason}).");
        }

        return $text;
    }

    private function post(string $path, array $payload): Response
    {
        if (blank($this->apiKey)) {
            throw new AiProviderException('GEMINI_API_KEY is not configured on the server.');
        }

        try {
            return $this->http()->post($path, $payload)->throw();
        } catch (RequestException $e) {
            $status = $e->response->status();
            $detail = $e->response->json('error.message') ?? 'request failed';

            throw new AiProviderException(
                $status === 429
                    ? 'The AI provider rate limit was reached. Please wait a minute and try again.'
                    : "AI provider error ({$status}): {$detail}",
                $status,
                $e,
            );
        } catch (ConnectionException $e) {
            throw new AiProviderException('Could not reach the AI provider.', 0, $e);
        }
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(rtrim($this->baseUrl, '/'))
            ->withHeaders(['x-goog-api-key' => (string) $this->apiKey])
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout)
            // Retry transient failures and free-tier rate limits with a growing pause.
            ->retry(3, fn (int $attempt) => $attempt * 2000, function (\Throwable $e) {
                return $e instanceof ConnectionException
                    || ($e instanceof RequestException && in_array($e->response->status(), [429, 500, 502, 503, 504], true));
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
