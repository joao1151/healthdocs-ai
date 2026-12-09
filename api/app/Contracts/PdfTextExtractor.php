<?php

namespace App\Contracts;

use App\Exceptions\DocumentProcessingException;

interface PdfTextExtractor
{
    /**
     * Extract the text of each page.
     *
     * @return array<int, string> page number (1-based) => text
     *
     * @throws DocumentProcessingException when the file cannot be read
     */
    public function extract(string $absolutePath): array;
}
