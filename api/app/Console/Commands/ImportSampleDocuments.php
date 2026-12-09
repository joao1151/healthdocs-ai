<?php

namespace App\Console\Commands;

use App\Jobs\ProcessDocument;
use App\Models\Document;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ImportSampleDocuments extends Command
{
    protected $signature = 'rag:import-samples {--fresh : Re-import samples that already exist}';

    protected $description = 'Download and index the public health sample documents listed in config/rag.php';

    public function handle(): int
    {
        foreach (config('rag.samples') as $sample) {
            $existing = Document::where('is_sample', true)->where('title', $sample['title'])->first();

            if ($existing && $existing->isReady() && ! $this->option('fresh')) {
                $this->line("✓ Already imported: {$sample['title']}");

                continue;
            }

            $existing?->delete();

            [$path, $url] = $this->download($sample['urls']) ?? [null, null];

            if (! $path) {
                $this->error("✗ Could not download: {$sample['title']}");

                continue;
            }

            $document = Document::create([
                'title' => $sample['title'],
                'filename' => basename(parse_url($url, PHP_URL_PATH)),
                'path' => $path,
                'status' => Document::STATUS_PROCESSING,
                'is_sample' => true,
                'source_url' => $url,
            ]);

            $this->info("↻ Processing: {$sample['title']}");

            try {
                ProcessDocument::dispatchSync($document);
                $document->refresh();
                $this->info("✓ Ready ({$document->pages} pages, {$document->chunks_count} chunks)");
            } catch (Throwable $e) {
                (new ProcessDocument($document))->failed($e);
                $this->error('✗ '.$e->getMessage());
            }
        }

        return self::SUCCESS;
    }

    /**
     * Try each mirror until one returns a PDF.
     *
     * @param  list<string>  $urls
     * @return array{0:string, 1:string}|null stored path and the URL that worked
     */
    private function download(array $urls): ?array
    {
        foreach ($urls as $url) {
            try {
                $response = Http::timeout(120)
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; HealthDocsAI/1.0)'])
                    ->get($url);

                if ($response->successful() && str_starts_with($response->body(), '%PDF')) {
                    $path = 'documents/'.Str::uuid().'.pdf';
                    Storage::disk('local')->put($path, $response->body());

                    return [$path, $url];
                }

                $this->warn("  mirror failed ({$response->status()}): {$url}");
            } catch (Throwable $e) {
                $this->warn("  mirror failed: {$url} ({$e->getMessage()})");
            }
        }

        return null;
    }
}
