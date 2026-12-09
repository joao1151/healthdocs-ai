<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Resources\DocumentResource;
use App\Jobs\ProcessDocument;
use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return DocumentResource::collection(
            Document::query()->orderByDesc('is_sample')->latest('id')->get(),
        );
    }

    public function store(StoreDocumentRequest $request): JsonResponse
    {
        if (Document::count() >= config('rag.limits.max_documents')) {
            return response()->json(['message' => 'The document library is full. Delete a document before uploading another.'], 422);
        }

        $file = $request->file('file');
        $original = $file->getClientOriginalName();

        $document = Document::create([
            'title' => $request->validated('title') ?: Str::of(pathinfo($original, PATHINFO_FILENAME))->replace(['_', '-'], ' ')->squish()->limit(200)->toString(),
            'filename' => Str::limit($original, 250, ''),
            'path' => $file->storeAs('documents', Str::uuid().'.pdf', 'local'),
            'status' => Document::STATUS_PROCESSING,
        ]);

        ProcessDocument::dispatch($document);

        return (new DocumentResource($document->refresh()))->response()->setStatusCode(201);
    }

    public function destroy(Document $document): Response|JsonResponse
    {
        if ($document->is_sample) {
            return response()->json(['message' => 'Sample documents cannot be deleted.'], 403);
        }

        if ($document->path) {
            Storage::disk('local')->delete($document->path);
        }

        $document->delete(); // chunks are removed by the foreign key cascade

        return response()->noContent();
    }
}
