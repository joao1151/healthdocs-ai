<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    use HasFactory;

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_READY = 'ready';

    public const STATUS_FAILED = 'failed';

    protected $fillable = ['title', 'filename', 'path', 'status', 'error', 'pages', 'chunks_count', 'is_sample', 'source_url'];

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return [
            'is_sample' => 'boolean',
            'pages' => 'integer',
            'chunks_count' => 'integer',
        ];
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(Chunk::class);
    }

    public function isReady(): bool
    {
        return $this->status === self::STATUS_READY;
    }

    public function markFailed(string $message): void
    {
        $this->update(['status' => self::STATUS_FAILED, 'error' => $message]);
    }
}
