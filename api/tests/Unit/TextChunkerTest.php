<?php

namespace Tests\Unit;

use App\Services\Documents\TextChunker;
use PHPUnit\Framework\TestCase;

class TextChunkerTest extends TestCase
{
    public function test_short_pages_become_one_chunk_each_and_keep_their_page_number(): void
    {
        $chunks = (new TextChunker(500, 100))->chunk([
            1 => 'Primeira página com texto suficiente para virar um trecho.',
            2 => 'Segunda página também com texto suficiente para virar um trecho.',
        ]);

        $this->assertCount(2, $chunks);
        $this->assertSame([1, 2], array_map(fn ($c) => $c->page, $chunks));
        $this->assertSame([0, 1], array_map(fn ($c) => $c->position, $chunks));
    }

    public function test_long_pages_are_split_with_overlap_and_never_exceed_the_size(): void
    {
        $text = implode(' ', array_fill(0, 120, 'A hidratação deve ser feita conforme o peso.'));

        $chunks = (new TextChunker(400, 80))->chunk([3 => $text]);

        $this->assertGreaterThan(1, count($chunks));
        foreach ($chunks as $chunk) {
            $this->assertSame(3, $chunk->page);
            $this->assertLessThanOrEqual(400, mb_strlen($chunk->content));
        }

        // consecutive chunks share text, so a sentence cut at a border is not lost
        $tail = mb_substr($chunks[0]->content, -30);
        $this->assertStringContainsString(trim($tail), $chunks[1]->content);
    }

    public function test_blank_pages_and_page_numbers_are_ignored(): void
    {
        $chunks = (new TextChunker)->chunk([1 => '   ', 2 => '12', 3 => str_repeat('conteúdo útil ', 10)]);

        $this->assertCount(1, $chunks);
        $this->assertSame(3, $chunks[0]->page);
    }

    public function test_words_hyphenated_across_lines_are_joined(): void
    {
        $chunks = (new TextChunker)->chunk([1 => "O paciente apresenta hepato-\nmegalia e dor abdominal intensa e contínua."]);

        $this->assertStringContainsString('hepatomegalia', $chunks[0]->content);
    }
}
