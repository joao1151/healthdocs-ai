<?php

namespace App\DataObjects;

final readonly class Answer
{
    /**
     * @param  list<array{index:int, document_id:int, document_title:string, page:int, excerpt:string, score:float}>  $sources
     */
    public function __construct(
        public string $text,
        public array $sources,
    ) {}

    public function toArray(): array
    {
        return ['answer' => $this->text, 'sources' => $this->sources];
    }
}
