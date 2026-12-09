<?php

namespace App\DataObjects;

/** A stored chunk returned by a similarity search. */
final readonly class RetrievedChunk
{
    public function __construct(
        public int $chunkId,
        public int $documentId,
        public string $documentTitle,
        public int $page,
        public string $content,
        public float $score,
    ) {}
}
