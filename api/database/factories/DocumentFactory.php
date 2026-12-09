<?php

namespace Database\Factories;

use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Document> */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'filename' => fake()->slug().'.pdf',
            'status' => Document::STATUS_READY,
            'pages' => 10,
            'chunks_count' => 0,
            'is_sample' => false,
        ];
    }

    public function processing(): static
    {
        return $this->state(['status' => Document::STATUS_PROCESSING]);
    }

    public function sample(): static
    {
        return $this->state(['is_sample' => true]);
    }
}
