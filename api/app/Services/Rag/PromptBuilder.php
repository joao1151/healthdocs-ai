<?php

namespace App\Services\Rag;

use App\DataObjects\RetrievedChunk;

class PromptBuilder
{
    public function systemInstruction(): string
    {
        return <<<'TXT'
        You are a careful assistant that answers questions about public health documents.

        Rules:
        - Use ONLY the numbered context passages provided. Do not use outside knowledge.
        - Cite every factual statement with the passage number in square brackets, e.g. [2]. Use several when needed: [1][3].
        - If the passages do not contain the answer, say so clearly and do not guess.
        - Answer in the same language as the question (Portuguese or English).
        - Be concise and practical. Use short paragraphs or "- " bullet lines. Do not use Markdown headings or bold.
        - This is informational content from official documents, not individual medical advice. For clinical decisions, mention that a health professional should be consulted when relevant.
        TXT;
    }

    /** @param list<RetrievedChunk> $chunks */
    public function userPrompt(string $question, array $chunks): string
    {
        $context = [];

        foreach ($chunks as $i => $chunk) {
            $n = $i + 1;
            $context[] = "[{$n}] Source: \"{$chunk->documentTitle}\", page {$chunk->page}\n{$chunk->content}";
        }

        return "Context passages:\n\n".implode("\n\n---\n\n", $context)."\n\nQuestion: {$question}";
    }
}
