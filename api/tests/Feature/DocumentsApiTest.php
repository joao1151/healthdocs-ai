<?php

namespace Tests\Feature;

use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_uploading_a_pdf_indexes_it_into_chunks(): void
    {
        $response = $this->postJson('/api/documents', ['file' => $this->samplePdf()]);

        $response->assertCreated()->assertJsonPath('data.title', 'dengue sample');

        $document = Document::firstOrFail();
        $this->assertSame(Document::STATUS_READY, $document->status);
        $this->assertSame(2, $document->pages);
        $this->assertGreaterThan(0, $document->chunks_count);
        $this->assertSame($document->chunks_count, $document->chunks()->count());
        $this->assertNull($document->path, 'the PDF is deleted after indexing');
    }

    public function test_only_pdf_files_are_accepted(): void
    {
        $this->postJson('/api/documents', ['file' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain')])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');
    }

    public function test_a_pdf_without_text_is_marked_as_failed_with_a_clear_message(): void
    {
        $this->postJson('/api/documents', ['file' => UploadedFile::fake()->create('scan.pdf', 5, 'application/pdf')])
            ->assertCreated();

        $document = Document::firstOrFail();
        $this->assertSame(Document::STATUS_FAILED, $document->status);
        $this->assertNotEmpty($document->error);
    }

    public function test_the_library_size_is_limited(): void
    {
        config(['rag.limits.max_documents' => 1]);
        Document::factory()->create();

        $this->postJson('/api/documents', ['file' => $this->samplePdf()])->assertUnprocessable();
    }

    public function test_documents_are_listed_with_samples_first(): void
    {
        Document::factory()->create(['title' => 'Mine']);
        Document::factory()->sample()->create(['title' => 'Sample']);

        $this->getJson('/api/documents')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Sample')
            ->assertJsonPath('data.1.title', 'Mine')
            ->assertJsonMissingPath('data.0.path');
    }

    public function test_a_document_can_be_deleted_but_samples_cannot(): void
    {
        $mine = Document::factory()->create();
        $sample = Document::factory()->sample()->create();

        $this->deleteJson("/api/documents/{$mine->id}")->assertNoContent();
        $this->deleteJson("/api/documents/{$sample->id}")->assertForbidden();

        $this->assertModelMissing($mine);
        $this->assertModelExists($sample);
    }

    private function samplePdf(): UploadedFile
    {
        return new UploadedFile(base_path('tests/fixtures/dengue-sample.pdf'), 'dengue_sample.pdf', 'application/pdf', null, true);
    }
}
