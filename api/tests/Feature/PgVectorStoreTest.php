<?php

namespace Tests\Feature;

use App\Contracts\VectorStore;
use App\DataObjects\ChunkDraft;
use App\Models\Document;
use App\Services\VectorStores\PgVectorStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Runs against a real PostgreSQL + pgvector database (see the CI workflow). */
class PgVectorStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requires PostgreSQL with pgvector (DB_CONNECTION=pgsql).');
        }
    }

    public function test_pgvector_is_selected_automatically_and_ranks_by_cosine_similarity(): void
    {
        $store = $this->app->make(VectorStore::class);
        $this->assertInstanceOf(PgVectorStore::class, $store);

        $dims = config('rag.dimensions');
        $axis = fn (int $i) => array_map(fn ($j) => $j === $i ? 1.0 : 0.0, range(0, $dims - 1));

        $ready = Document::factory()->create();
        $processing = Document::factory()->processing()->create();

        $store->store($ready, [new ChunkDraft(1, 0, 'alpha'), new ChunkDraft(2, 1, 'beta')], [$axis(0), $axis(1)]);
        $store->store($processing, [new ChunkDraft(1, 0, 'hidden')], [$axis(0)]);

        $results = $store->search($axis(1), 5);

        $this->assertSame(['beta', 'alpha'], array_map(fn ($r) => $r->content, $results), 'documents still processing are excluded');
        $this->assertEqualsWithDelta(1.0, $results[0]->score, 0.0001);
        $this->assertSame([], $store->search($axis(0), 5, [999]));
    }
}
