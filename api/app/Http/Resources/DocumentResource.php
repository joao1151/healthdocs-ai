<?php

namespace App\Http\Resources;

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Document */
class DocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'filename' => $this->filename,
            'pages' => $this->pages,
            'chunks_count' => $this->chunks_count,
            'status' => $this->status,
            'error' => $this->error,
            'is_sample' => $this->is_sample,
            'source_url' => $this->source_url,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
