<?php

namespace App\Contracts;

use App\DataObjects\ChunkDraft;
use App\DataObjects\RetrievedChunk;
use App\Models\Document;

interface VectorStore
{
    /**
     * Persist the chunks of a document together with their embeddings.
     *
     * @param  list<ChunkDraft>  $chunks
     * @param  list<list<float>>  $embeddings  same order as $chunks
     */
    public function store(Document $document, array $chunks, array $embeddings): void;

    /**
     * Return the chunks most similar to the query vector, best first.
     *
     * @param  list<float>  $queryVector
     * @param  list<int>  $documentIds  empty = search every ready document
     * @return list<RetrievedChunk>
     */
    public function search(array $queryVector, int $limit, array $documentIds = []): array;
}
