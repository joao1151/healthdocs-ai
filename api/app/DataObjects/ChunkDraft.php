<?php

namespace App\DataObjects;

/** A piece of document text that has not been stored yet. */
final readonly class ChunkDraft
{
    public function __construct(
        public int $page,
        public int $position,
        public string $content,
    ) {}
}
