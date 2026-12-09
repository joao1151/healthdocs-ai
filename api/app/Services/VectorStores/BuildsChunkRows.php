<?php

namespace App\Services\VectorStores;

use App\DataObjects\ChunkDraft;
use App\Models\Document;
use InvalidArgumentException;

trait BuildsChunkRows
{
    /**
     * @param  list<ChunkDraft>  $chunks
     * @param  list<list<float>>  $embeddings
     * @return list<array{document_id:int, page:int, position:int, content:string, embedding:list<float>}>
     */
    private function rows(Document $document, array $chunks, array $embeddings): array
    {
        if (count($chunks) !== count($embeddings)) {
            throw new InvalidArgumentException('Each chunk needs exactly one embedding.');
        }

        return array_map(fn (ChunkDraft $chunk, array $embedding) => [
            'document_id' => $document->id,
            'page' => $chunk->page,
            'position' => $chunk->position,
            'content' => $chunk->content,
            'embedding' => $embedding,
        ], $chunks, $embeddings);
    }
}
