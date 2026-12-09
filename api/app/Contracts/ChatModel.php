<?php

namespace App\Contracts;

interface ChatModel
{
    /**
     * Generate a single answer for the given instructions and prompt.
     */
    public function generate(string $systemInstruction, string $prompt): string;
}
