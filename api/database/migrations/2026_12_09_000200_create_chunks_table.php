<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $pgsql = DB::connection()->getDriverName() === 'pgsql';

        if ($pgsql) {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
        }

        Schema::create('chunks', function (Blueprint $table) use ($pgsql) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('page');
            $table->unsignedInteger('position');
            $table->text('content');

            // On PostgreSQL the real vector column is added below; elsewhere vectors are stored as JSON.
            if (! $pgsql) {
                $table->longText('embedding');
            }

            $table->index(['document_id', 'position']);
        });

        if ($pgsql) {
            $dimensions = (int) config('rag.dimensions', 768);
            DB::statement("ALTER TABLE chunks ADD COLUMN embedding vector({$dimensions}) NOT NULL");
            // HNSW keeps nearest-neighbour search fast as the library grows.
            DB::statement('CREATE INDEX chunks_embedding_hnsw ON chunks USING hnsw (embedding vector_cosine_ops)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chunks');
    }
};
