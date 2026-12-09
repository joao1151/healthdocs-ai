<?php

namespace App\Services\Documents;

use App\DataObjects\ChunkDraft;
use InvalidArgumentException;

/**
 * Splits page texts into overlapping chunks that never cross a page boundary,
 * so every chunk can be cited with a single page number.
 */
class TextChunker
{
    public function __construct(
        private readonly int $size = 1200,
        private readonly int $overlap = 200,
    ) {
        if ($overlap >= $size) {
            throw new InvalidArgumentException('Chunk overlap must be smaller than the chunk size.');
        }
    }

    /**
     * @param  array<int, string>  $pages  page number => text
     * @return list<ChunkDraft>
     */
    public function chunk(array $pages): array
    {
        $chunks = [];
        $position = 0;

        foreach ($pages as $pageNumber => $text) {
            foreach ($this->splitPage($this->clean($text)) as $piece) {
                $chunks[] = new ChunkDraft($pageNumber, $position++, $piece);
            }
        }

        return $chunks;
    }

    private function clean(string $text): string
    {
        $text = str_replace("\u{00AD}", '', $text);              // soft hyphens
        $text = preg_replace('/(\p{L})-\n(\p{L})/u', '$1$2', $text); // words broken across lines
        $text = preg_replace('/[ \t\x{00A0}]+/u', ' ', $text);
        $text = preg_replace('/\s*\n\s*/u', "\n", $text);

        return trim($text);
    }

    /** @return list<string> */
    private function splitPage(string $text): array
    {
        if (mb_strlen($text) < 40) {
            return []; // blank pages, page numbers, running headers
        }

        if (mb_strlen($text) <= $this->size) {
            return [$text];
        }

        $pieces = [];
        $start = 0;
        $length = mb_strlen($text);

        while ($start < $length) {
            $end = min($start + $this->size, $length);

            if ($end < $length) {
                $end = $this->bestBreak($text, $start, $end);
            }

            $pieces[] = trim(mb_substr($text, $start, $end - $start));

            if ($end >= $length) {
                break;
            }

            $start = max($end - $this->overlap, $start + 1);
        }

        return array_values(array_filter($pieces, fn ($p) => mb_strlen($p) >= 40));
    }

    /** Prefer to end a chunk at a paragraph, then a sentence, then a word. */
    private function bestBreak(string $text, int $start, int $end): int
    {
        $window = mb_substr($text, $start, $end - $start);
        $minimum = (int) ($this->size * 0.5);

        foreach (["\n", '. ', '; ', ' '] as $separator) {
            $pos = mb_strrpos($window, $separator);
            if ($pos !== false && $pos >= $minimum) {
                return $start + $pos + mb_strlen($separator);
            }
        }

        return $end;
    }
}
