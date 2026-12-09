<?php

namespace App\Services\Rag;

use App\Contracts\ChatModel;
use App\Contracts\EmbeddingProvider;
use App\Contracts\VectorStore;
use App\DataObjects\Answer;
use App\DataObjects\RetrievedChunk;
use Illuminate\Support\Str;

/**
 * Retrieval-Augmented Generation: find the passages closest to the question,
 * then ask the model to answer using only those passages, with citations.
 */
class AnswerService
{
    public function __construct(
        private readonly EmbeddingProvider $embeddings,
        private readonly VectorStore $vectors,
        private readonly ChatModel $model,
        private readonly PromptBuilder $prompts,
        private readonly int $topK = 6,
        private readonly float $minScore = 0.35,
    ) {}

    /** @param list<int> $documentIds */
    public function ask(string $question, array $documentIds = []): Answer
    {
        [$queryVector] = $this->embeddings->embed([$question], EmbeddingProvider::TASK_QUERY);

        $chunks = array_values(array_filter(
            $this->vectors->search($queryVector, $this->topK, $documentIds),
            fn (RetrievedChunk $c) => $c->score >= $this->minScore,
        ));

        // Nothing relevant: answer honestly without spending a model call.
        if ($chunks === []) {
            return new Answer($this->noContextMessage($question), []);
        }

        $text = $this->model->generate(
            $this->prompts->systemInstruction(),
            $this->prompts->userPrompt($question, $chunks),
        );

        return new Answer($text, $this->citedSources($text, $chunks));
    }

    /**
     * Keep only the passages the answer actually cites, preserving their numbers.
     *
     * @param  list<RetrievedChunk>  $chunks
     */
    private function citedSources(string $text, array $chunks): array
    {
        preg_match_all('/\[(\d{1,2})\]/', $text, $matches);
        $cited = array_unique(array_map('intval', $matches[1]));

        $sources = [];
        foreach ($chunks as $i => $chunk) {
            $index = $i + 1;
            if (in_array($index, $cited, true)) {
                $sources[] = [
                    'index' => $index,
                    'document_id' => $chunk->documentId,
                    'document_title' => $chunk->documentTitle,
                    'page' => $chunk->page,
                    'excerpt' => Str::limit(preg_replace('/\s+/', ' ', $chunk->content), 320),
                    'score' => $chunk->score,
                ];
            }
        }

        return $sources;
    }

    private function noContextMessage(string $question): string
    {
        $portuguese = (bool) preg_match('/[ãõçáéíóúâêô]|\b(qual|quais|como|quando|onde|por que|o que|é|são)\b/iu', $question);

        return $portuguese
            ? 'Não encontrei informações sobre isso nos documentos selecionados. Tente reformular a pergunta ou selecionar outros documentos.'
            : "I couldn't find information about this in the selected documents. Try rephrasing the question or selecting other documents.";
    }
}
