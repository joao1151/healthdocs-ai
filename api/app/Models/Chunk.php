<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chunk extends Model
{
    public $timestamps = false;

    protected $fillable = ['document_id', 'page', 'position', 'content'];

    // Embeddings are written and read only through a VectorStore implementation.
    protected $hidden = ['embedding'];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
