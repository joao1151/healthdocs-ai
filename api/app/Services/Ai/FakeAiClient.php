<?php

namespace App\Services\Ai;

use App\Contracts\ChatModel;
use App\Contracts\EmbeddingProvider;

/**
 * Offline, deterministic stand-in for a real AI provider.
 *
 * Embeddings are "bag of words" vectors hashed into N dimensions, so texts that share
 * words are similar. That is enough to test retrieval end to end without network calls.
 */
class FakeAiClient implements ChatModel, EmbeddingProvider
{
    /** @var list<array{system:string, prompt:string}> */
    public array $prompts = [];

    public function __construct(private readonly int $dimensions = 768) {}

    public function embed(array $texts, string $task = self::TASK_DOCUMENT): array
    {
        return array_map(fn (string $text) => $this->vectorFor($text), $texts);
    }

    public function generate(string $systemInstruction, string $prompt): string
    {
        $this->prompts[] = ['system' => $systemInstruction, 'prompt' => $prompt];

        return 'According to the documents, this is the answer [1].';
    }

    /** @return list<float> */
    private function vectorFor(string $text): array
    {
        $vector = array_fill(0, $this->dimensions, 0.0);
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($words as $word) {
            if (mb_strlen($word) < 3) {
                continue;
            }
            $vector[crc32($word) % $this->dimensions] += 1.0;
        }

        $norm = sqrt(array_sum(array_map(fn ($v) => $v * $v, $vector)));

        return $norm > 0 ? array_map(fn ($v) => $v / $norm, $vector) : $vector;
    }
}
