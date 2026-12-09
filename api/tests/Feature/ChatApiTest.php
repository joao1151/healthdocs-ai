<?php

namespace Tests\Feature;

use App\Contracts\ChatModel;
use App\Exceptions\AiProviderException;
use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_it_answers_with_the_cited_page_of_the_most_relevant_passage(): void
    {
        $this->upload();

        $response = $this->postJson('/api/chat', ['question' => 'Quais são os sinais de alarme da dengue?']);

        $response->assertOk()
            ->assertJsonPath('answer', 'According to the documents, this is the answer [1].')
            ->assertJsonPath('sources.0.index', 1)
            ->assertJsonPath('sources.0.page', 1)
            ->assertJsonPath('sources.0.document_title', 'dengue sample');
    }

    public function test_the_search_can_be_limited_to_selected_documents(): void
    {
        $this->upload();
        $other = Document::factory()->create();

        $this->postJson('/api/chat', ['question' => 'sinais de alarme da dengue', 'document_ids' => [$other->id]])
            ->assertOk()
            ->assertJsonPath('sources', []);
    }

    public function test_the_question_is_validated(): void
    {
        $this->postJson('/api/chat', ['question' => ''])->assertUnprocessable()->assertJsonValidationErrors('question');
        $this->postJson('/api/chat', ['question' => 'ok?', 'document_ids' => [999]])->assertJsonValidationErrors('document_ids.0');
    }

    public function test_provider_failures_become_a_friendly_error(): void
    {
        $this->upload();
        $this->app->bind(ChatModel::class, fn () => new class implements ChatModel
        {
            public function generate(string $systemInstruction, string $prompt): string
            {
                throw new AiProviderException('The AI provider rate limit was reached.', 429);
            }
        });

        $this->postJson('/api/chat', ['question' => 'sinais de alarme da dengue'])
            ->assertStatus(429)
            ->assertJsonPath('message', 'The AI provider rate limit was reached.');
    }

    public function test_questions_are_rate_limited_per_ip(): void
    {
        config(['rag.limits.questions_per_minute' => 2]);

        $this->postJson('/api/chat', ['question' => 'primeira'])->assertOk();
        $this->postJson('/api/chat', ['question' => 'segunda'])->assertOk();
        $this->postJson('/api/chat', ['question' => 'terceira'])->assertTooManyRequests();
    }

    private function upload(): void
    {
        $file = new UploadedFile(base_path('tests/fixtures/dengue-sample.pdf'), 'dengue_sample.pdf', 'application/pdf', null, true);
        $this->postJson('/api/documents', ['file' => $file])->assertCreated();
    }
}
