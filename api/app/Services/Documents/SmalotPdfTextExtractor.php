<?php

namespace App\Services\Documents;

use App\Contracts\PdfTextExtractor;
use App\Exceptions\DocumentProcessingException;
use Smalot\PdfParser\Parser;
use Throwable;

class SmalotPdfTextExtractor implements PdfTextExtractor
{
    public function __construct(private readonly int $maxPages = 300) {}

    public function extract(string $absolutePath): array
    {
        try {
            $pdf = (new Parser)->parseFile($absolutePath);
        } catch (Throwable $e) {
            throw new DocumentProcessingException('The PDF could not be read. It may be encrypted or corrupted.', 0, $e);
        }

        $pages = $pdf->getPages();

        if (count($pages) > $this->maxPages) {
            throw new DocumentProcessingException("The PDF has more than {$this->maxPages} pages.");
        }

        $texts = [];
        foreach ($pages as $i => $page) {
            try {
                $texts[$i + 1] = $page->getText();
            } catch (Throwable) {
                $texts[$i + 1] = ''; // one unreadable page should not discard the whole document
            }
        }

        return $texts;
    }
}
