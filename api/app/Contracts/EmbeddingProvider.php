<?php

namespace App\Contracts;

interface EmbeddingProvider
{
    public const TASK_DOCUMENT = 'RETRIEVAL_DOCUMENT';

    public const TASK_QUERY = 'RETRIEVAL_QUERY';

    /**
     * Turn each text into a vector of config('rag.dimensions') floats.
     *
     * @param  list<string>  $texts
     * @return list<list<float>> one vector per text, in the same order
     */
    public function embed(array $texts, string $task = self::TASK_DOCUMENT): array;
}
