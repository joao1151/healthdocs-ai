<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\AiProviderException;
use App\Http\Controllers\Controller;
use App\Http\Requests\AskRequest;
use App\Services\Rag\AnswerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
    public function __invoke(AskRequest $request, AnswerService $answers): JsonResponse
    {
        try {
            $answer = $answers->ask($request->validated('question'), $request->documentIds());
        } catch (AiProviderException $e) {
            Log::warning('AI provider error', ['error' => $e->getMessage()]);

            return response()->json(['message' => $e->getMessage()], $e->getCode() === 429 ? 429 : 503);
        }

        return response()->json($answer->toArray());
    }
}
