<?php

namespace App\Services\VectorStores;

use App\Contracts\VectorStore;
use App\DataObjects\RetrievedChunk;
use App\Models\Document;
use Illuminate\Support\Facades\DB;

/**
 * Stores embeddings in a pgvector column and lets PostgreSQL rank them
 * by cosine distance (the `<=>` operator), using the HNSW index.
 */
class PgVectorStore implements VectorStore
{
    use BuildsChunkRows;

    public function store(Document $document, array $chunks, array $embeddings): void
    {
        DB::transaction(function () use ($document, $chunks, $embeddings) {
            foreach (array_chunk($this->rows($document, $chunks, $embeddings), 200) as $batch) {
                $values = [];
                $bindings = [];

                foreach ($batch as $row) {
                    $values[] = '(?, ?, ?, ?, ?::vector)';
                    array_push($bindings, $row['document_id'], $row['page'], $row['position'], $row['content'], $this->literal($row['embedding']));
                }

                DB::insert(
                    'INSERT INTO chunks (document_id, page, position, content, embedding) VALUES '.implode(', ', $values),
                    $bindings,
                );
            }
        });
    }

    public function search(array $queryVector, int $limit, array $documentIds = []): array
    {
        $vector = $this->literal($queryVector);

        $query = DB::table('chunks')
            ->join('documents', 'documents.id', '=', 'chunks.document_id')
            ->where('documents.status', Document::STATUS_READY)
            ->when($documentIds !== [], fn ($q) => $q->whereIn('chunks.document_id', $documentIds))
            ->select('chunks.id', 'chunks.document_id', 'chunks.page', 'chunks.content', 'documents.title')
            ->selectRaw('1 - (chunks.embedding <=> ?::vector) AS score', [$vector])
            ->orderByRaw('chunks.embedding <=> ?::vector', [$vector])
            ->limit($limit);

        return $query->get()->map(fn ($row) => new RetrievedChunk(
            chunkId: (int) $row->id,
            documentId: (int) $row->document_id,
            documentTitle: $row->title,
            page: (int) $row->page,
            content: $row->content,
            score: round((float) $row->score, 4),
        ))->all();
    }

    /** @param list<float> $vector */
    private function literal(array $vector): string
    {
        return '['.implode(',', array_map(fn ($v) => sprintf('%.7F', $v), $vector)).']';
    }
}
