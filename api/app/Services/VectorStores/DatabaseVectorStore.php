<?php

namespace App\Services\VectorStores;

use App\Contracts\VectorStore;
use App\DataObjects\RetrievedChunk;
use App\Models\Document;
use Illuminate\Support\Facades\DB;

/**
 * Portable vector store for databases without pgvector (SQLite in tests and local dev).
 * Vectors are kept as JSON and ranked in PHP: fine for small libraries, not for production scale.
 */
class DatabaseVectorStore implements VectorStore
{
    use BuildsChunkRows;

    public function store(Document $document, array $chunks, array $embeddings): void
    {
        $rows = array_map(
            fn (array $row) => [...$row, 'embedding' => json_encode($row['embedding'])],
            $this->rows($document, $chunks, $embeddings),
        );

        DB::transaction(function () use ($rows) {
            foreach (array_chunk($rows, 200) as $batch) {
                DB::table('chunks')->insert($batch);
            }
        });
    }

    public function search(array $queryVector, int $limit, array $documentIds = []): array
    {
        $results = [];

        DB::table('chunks')
            ->join('documents', 'documents.id', '=', 'chunks.document_id')
            ->where('documents.status', Document::STATUS_READY)
            ->when($documentIds !== [], fn ($q) => $q->whereIn('chunks.document_id', $documentIds))
            ->select('chunks.id', 'chunks.document_id', 'chunks.page', 'chunks.content', 'chunks.embedding', 'documents.title')
            ->orderBy('chunks.id')
            ->chunk(500, function ($rows) use ($queryVector, &$results) {
                foreach ($rows as $row) {
                    $results[] = new RetrievedChunk(
                        chunkId: (int) $row->id,
                        documentId: (int) $row->document_id,
                        documentTitle: $row->title,
                        page: (int) $row->page,
                        content: $row->content,
                        score: round($this->cosine($queryVector, json_decode($row->embedding, true)), 4),
                    );
                }
            });

        usort($results, fn (RetrievedChunk $a, RetrievedChunk $b) => $b->score <=> $a->score);

        return array_slice($results, 0, $limit);
    }

    /**
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    private function cosine(array $a, array $b): float
    {
        $dot = $normA = $normB = 0.0;

        foreach ($a as $i => $value) {
            $other = $b[$i] ?? 0.0;
            $dot += $value * $other;
            $normA += $value * $value;
            $normB += $other * $other;
        }

        return ($normA > 0 && $normB > 0) ? $dot / (sqrt($normA) * sqrt($normB)) : 0.0;
    }
}
