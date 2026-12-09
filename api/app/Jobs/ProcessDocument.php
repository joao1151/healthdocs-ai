<?php

namespace App\Jobs;

use App\Exceptions\AiProviderException;
use App\Exceptions\DocumentProcessingException;
use App\Models\Document;
use App\Services\Documents\DocumentIngestor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessDocument implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public readonly Document $document) {}

    public function handle(DocumentIngestor $ingestor): void
    {
        try {
            $ingestor->ingest($this->document);
        } catch (DocumentProcessingException|AiProviderException $e) {
            // Expected problems (bad PDF, provider down): record them for the user, don't crash the worker.
            $this->failed($e);
        }
    }

    public function failed(Throwable $e): void
    {
        $message = ($e instanceof DocumentProcessingException || $e instanceof AiProviderException)
            ? $e->getMessage()
            : 'Unexpected error while processing the document.';

        Log::warning('Document processing failed', ['document' => $this->document->id, 'error' => $e->getMessage()]);

        $this->document->markFailed($message);
    }
}
