<?php

namespace App\Services\Documents;

use App\Contracts\EmbeddingProvider;
use App\Contracts\PdfTextExtractor;
use App\Contracts\VectorStore;
use App\Exceptions\DocumentProcessingException;
use App\Models\Document;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Turns an uploaded PDF into searchable chunks:
 * extract text -> split into chunks -> embed -> store vectors.
 */
class DocumentIngestor
{
    public function __construct(
        private readonly PdfTextExtractor $extractor,
        private readonly TextChunker $chunker,
        private readonly EmbeddingProvider $embeddings,
        private readonly VectorStore $vectors,
    ) {}

    public function ingest(Document $document): void
    {
        $disk = Storage::disk('local');

        if (! $document->path || ! $disk->exists($document->path)) {
            throw new DocumentProcessingException('The uploaded file is no longer available. Please upload it again.');
        }

        $pages = $this->extractor->extract($disk->path($document->path));
        $chunks = $this->chunker->chunk($pages);

        if ($chunks === []) {
            throw new DocumentProcessingException('No text was found in this PDF. Scanned documents (images) are not supported yet.');
        }

        $vectors = $this->embeddings->embed(array_map(fn ($c) => $c->content, $chunks));

        DB::transaction(function () use ($document, $chunks, $vectors, $pages) {
            $document->chunks()->delete(); // makes re-processing idempotent
            $this->vectors->store($document, $chunks, $vectors);

            $document->update([
                'status' => Document::STATUS_READY,
                'error' => null,
                'pages' => count($pages),
                'chunks_count' => count($chunks),
            ]);
        });

        $disk->delete($document->path);
        $document->update(['path' => null]);
    }
}
