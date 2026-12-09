<?php

namespace Tests\Unit;

use App\Contracts\ChatModel;
use App\Contracts\EmbeddingProvider;
use App\Contracts\VectorStore;
use App\DataObjects\RetrievedChunk;
use App\Models\Document;
use App\Services\Rag\AnswerService;
use App\Services\Rag\PromptBuilder;
use PHPUnit\Framework\TestCase;

class AnswerServiceTest extends TestCase
{
    public function test_it_does_not_call_the_model_when_nothing_relevant_is_found(): void
    {
        $model = $this->spyModel('unused');
        $service = $this->service([new RetrievedChunk(1, 1, 'Guia', 2, 'texto', 0.10)], $model, minScore: 0.5);

        $answer = $service->ask('Qual é o tratamento?');

        $this->assertSame([], $answer->sources);
        $this->assertStringContainsString('Não encontrei', $answer->text);
        $this->assertSame(0, $model->calls);
    }

    public function test_it_returns_only_the_sources_cited_in_the_answer(): void
    {
        $chunks = [
            new RetrievedChunk(10, 1, 'Guia A', 4, 'Hidratação oral.', 0.9),
            new RetrievedChunk(11, 2, 'Guia B', 7, 'Sinais de alarme.', 0.8),
            new RetrievedChunk(12, 2, 'Guia B', 8, 'Outro trecho.', 0.7),
        ];
        $service = $this->service($chunks, $this->spyModel('Ofereça líquidos [1] e observe sinais de alarme [2].'));

        $answer = $service->ask('How to treat?');

        $this->assertSame([1, 2], array_column($answer->sources, 'index'));
        $this->assertSame([4, 7], array_column($answer->sources, 'page'));
    }

    public function test_the_prompt_numbers_each_passage_with_its_title_and_page(): void
    {
        $prompt = (new PromptBuilder)->userPrompt('Pergunta?', [new RetrievedChunk(1, 1, 'Manual', 12, 'Conteúdo', 0.9)]);

        $this->assertStringContainsString('[1] Source: "Manual", page 12', $prompt);
        $this->assertStringEndsWith('Question: Pergunta?', $prompt);
    }

    /** @param list<RetrievedChunk> $results */
    private function service(array $results, ChatModel $model, float $minScore = 0.3): AnswerService
    {
        $embeddings = new class implements EmbeddingProvider
        {
            public function embed(array $texts, string $task = self::TASK_DOCUMENT): array
            {
                return array_map(fn () => [1.0, 0.0], $texts);
            }
        };

        $store = new class($results) implements VectorStore
        {
            public function __construct(private array $results) {}

            public function store(Document $document, array $chunks, array $embeddings): void {}

            public function search(array $queryVector, int $limit, array $documentIds = []): array
            {
                return $this->results;
            }
        };

        return new AnswerService($embeddings, $store, $model, new PromptBuilder, 6, $minScore);
    }

    private function spyModel(string $reply): ChatModel
    {
        return new class($reply) implements ChatModel
        {
            public int $calls = 0;

            public function __construct(private string $reply) {}

            public function generate(string $systemInstruction, string $prompt): string
            {
                $this->calls++;

                return $this->reply;
            }
        };
    }
}
