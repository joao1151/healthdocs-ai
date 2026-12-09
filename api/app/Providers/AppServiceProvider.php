<?php

namespace App\Providers;

use App\Contracts\ChatModel;
use App\Contracts\EmbeddingProvider;
use App\Contracts\PdfTextExtractor;
use App\Contracts\VectorStore;
use App\Services\Ai\FakeAiClient;
use App\Services\Ai\GeminiClient;
use App\Services\Documents\SmalotPdfTextExtractor;
use App\Services\Documents\TextChunker;
use App\Services\Rag\AnswerService;
use App\Services\Rag\PromptBuilder;
use App\Services\VectorStores\DatabaseVectorStore;
use App\Services\VectorStores\PgVectorStore;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Every collaborator is bound to an interface, so providers and storage
     * can be swapped through configuration without touching the services.
     */
    public function register(): void
    {
        $this->app->singleton('rag.ai', function (Application $app) {
            $config = $app['config']['rag'];

            return match ($config['provider']) {
                'fake' => new FakeAiClient($config['dimensions']),
                default => new GeminiClient(
                    apiKey: $config['gemini']['api_key'],
                    baseUrl: $config['gemini']['base_url'],
                    chatModel: $config['gemini']['chat_model'],
                    embeddingModel: $config['gemini']['embedding_model'],
                    dimensions: $config['dimensions'],
                    timeout: $config['gemini']['timeout'],
                    batchSize: $config['gemini']['embedding_batch_size'],
                    batchPauseMs: $config['gemini']['embedding_batch_pause_ms'],
                ),
            };
        });

        $this->app->bind(EmbeddingProvider::class, fn ($app) => $app->make('rag.ai'));
        $this->app->bind(ChatModel::class, fn ($app) => $app->make('rag.ai'));

        $this->app->singleton(VectorStore::class, function (Application $app) {
            $choice = $app['config']['rag.vector_store'];

            if ($choice === 'auto') {
                $choice = DB::connection()->getDriverName() === 'pgsql' ? 'pgvector' : 'database';
            }

            return $choice === 'pgvector' ? new PgVectorStore : new DatabaseVectorStore;
        });

        $this->app->bind(PdfTextExtractor::class, fn ($app) => new SmalotPdfTextExtractor(
            $app['config']['rag.limits.max_pages'],
        ));

        $this->app->bind(TextChunker::class, fn ($app) => new TextChunker(
            $app['config']['rag.chunking.size'],
            $app['config']['rag.chunking.overlap'],
        ));

        $this->app->bind(AnswerService::class, fn ($app) => new AnswerService(
            $app->make(EmbeddingProvider::class),
            $app->make(VectorStore::class),
            $app->make(ChatModel::class),
            $app->make(PromptBuilder::class),
            $app['config']['rag.retrieval.top_k'],
            $app['config']['rag.retrieval.min_score'],
        ));
    }

    public function boot(): void
    {
        // The demo is public and runs on a free AI quota, so protect it per IP.
        RateLimiter::for('questions', fn (Request $request) => Limit::perMinute(config('rag.limits.questions_per_minute'))
            ->by($request->ip())
            ->response(fn () => response()->json(['message' => 'Too many questions. Please wait a minute.'], 429)));

        RateLimiter::for('uploads', fn (Request $request) => Limit::perHour(config('rag.limits.uploads_per_hour'))
            ->by($request->ip())
            ->response(fn () => response()->json(['message' => 'Upload limit reached. Please try again later.'], 429)));
    }
}
