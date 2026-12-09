<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf', 'max:'.config('rag.limits.max_upload_kb')],
            'title' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes' => 'Only PDF files are supported.',
            'file.max' => 'The PDF must be at most '.round(config('rag.limits.max_upload_kb') / 1024).' MB.',
        ];
    }
}
