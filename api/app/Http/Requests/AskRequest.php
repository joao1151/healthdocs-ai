<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AskRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'min:3', 'max:500'],
            'document_ids' => ['sometimes', 'array', 'max:50'],
            'document_ids.*' => ['integer', 'distinct', 'exists:documents,id'],
        ];
    }

    /** @return list<int> */
    public function documentIds(): array
    {
        return array_map('intval', $this->validated('document_ids', []));
    }
}
