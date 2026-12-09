# HealthDocs AI

**Ask questions about public health documents and get answers with cited pages.**

HealthDocs AI is a Retrieval-Augmented Generation (RAG) app. Upload PDFs such as Brazilian Ministry of Health clinical guidelines, ask a question in Portuguese or English, and get an answer written **only** from those documents, with numbered citations that point to the exact page.

**Stack:** Laravel 13 (PHP 8.3) · PostgreSQL + pgvector · Google Gemini (embeddings + generation) · Vue 3 + TypeScript + Tailwind CSS · Docker · GitHub Actions

> **Live demo:** [healthdocs-ai.vercel.app](https://healthdocs-ai.vercel.app) · API: [healthdocs-api.onrender.com](https://healthdocs-api.onrender.com)
> The free API instance sleeps when idle, so the first request can take ~50 seconds.

---

## How it works

```mermaid
flowchart LR
    subgraph Ingestion["1 · Ingestion (queued job)"]
        PDF[PDF upload] --> Extract[Extract text per page]
        Extract --> Chunk[Split into overlapping chunks<br/>never crossing a page]
        Chunk --> Embed[Gemini embeddings<br/>768 dimensions]
        Embed --> Store[(PostgreSQL<br/>pgvector + HNSW)]
    end

    subgraph Answering["2 · Question answering"]
        Q[Question] --> QEmbed[Embed question]
        QEmbed --> Search[Cosine similarity search<br/>top-k chunks]
        Store --> Search
        Search --> Prompt[Prompt with numbered passages]
        Prompt --> LLM[Gemini generates answer<br/>with citations]
        LLM --> UI[Vue UI shows answer<br/>+ cited pages]
    end
```

1. **Ingestion.** An uploaded PDF is stored and a queued job extracts the text page by page, splits it into ~1,200-character chunks with 200 characters of overlap, embeds each chunk and stores the vectors in pgvector.
2. **Retrieval.** The question is embedded with the `RETRIEVAL_QUERY` task type and the closest chunks are found with cosine distance (`<=>`) on an HNSW index. Weak matches below a similarity threshold are discarded.
3. **Generation.** The model receives only the retrieved passages, numbered `[1]…[n]`, with instructions to cite every statement and to say so when the answer is not in the documents.
4. **Citations.** The API returns only the passages the answer actually cites, with document title, page and excerpt, so the UI can show where each statement came from.

## Design decisions

- **Every AI and storage dependency sits behind an interface** (`EmbeddingProvider`, `ChatModel`, `VectorStore`, `PdfTextExtractor`), bound in `AppServiceProvider`. Swapping Gemini for another provider, or pgvector for another store, is a new class plus one binding, with no change to the services that use them (Dependency Inversion, Open/Closed).
- **Two vector store implementations.** `PgVectorStore` lets PostgreSQL rank vectors with an HNSW index. `DatabaseVectorStore` ranks in PHP so the test suite runs on SQLite with no extra setup. The right one is chosen automatically from the database driver.
- **A deterministic fake AI client** (`FakeAiClient`) produces bag-of-words embeddings, so retrieval can be tested end to end without network calls or API costs.
- **Chunks never cross page boundaries**, so every citation maps to exactly one page.
- **No model call when nothing relevant is found.** The service answers "not found" directly, which saves quota and avoids made-up answers.
- **Public-demo protections:** per-IP rate limits on questions and uploads, a maximum library size, a 10 MB upload limit, and sample documents that cannot be deleted.
- **Expected failures are user-facing.** An unreadable PDF or a provider rate limit marks the document as failed with a clear message instead of crashing the worker.

## Project structure

```
api/                         Laravel API
  app/Contracts/             Interfaces: EmbeddingProvider, ChatModel, VectorStore, PdfTextExtractor
  app/Services/Ai/           GeminiClient, FakeAiClient
  app/Services/Documents/    PDF extraction, TextChunker, DocumentIngestor
  app/Services/VectorStores/ PgVectorStore, DatabaseVectorStore
  app/Services/Rag/          AnswerService, PromptBuilder
  app/Jobs/ProcessDocument   Queued ingestion
  tests/                     Unit + feature tests (SQLite and PostgreSQL)
web/                         Vue 3 + TypeScript frontend
  src/api/client.ts          Typed API client (fetch is injected for tests)
  src/composables/           useDocuments, useChat
  src/components/            DocumentSidebar, ChatPanel, ChatMessageItem
```

## Run locally

**With Docker** (PostgreSQL + pgvector, API and frontend):

```bash
GEMINI_API_KEY=your-key docker compose up --build
# Frontend: http://localhost:5173 · API: http://localhost:8080
```

Get a free Gemini key at [Google AI Studio](https://aistudio.google.com/app/apikey). Without a key, run with `RAG_PROVIDER=fake` to try the flow with placeholder answers.

**Without Docker:**

```bash
# API
cd api
composer setup            # install, create .env, generate key, migrate (SQLite)
# set GEMINI_API_KEY in .env
php artisan serve         # http://localhost:8000
php artisan queue:work    # in another terminal
php artisan rag:import-samples   # optional: index the public sample PDFs

# Frontend
cd web
cp .env.example .env      # VITE_API_URL=http://localhost:8000
npm install && npm run dev
```

## Tests

```bash
cd api && php artisan test     # PHPUnit: chunking, RAG service, Gemini client, API endpoints
cd web && npm test             # Vitest: API client, chat composable, citation rendering
```

CI runs the API suite twice, on SQLite and on PostgreSQL with pgvector, and type-checks, tests and builds the frontend.

## API

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/documents` | List documents and their processing status |
| `POST` | `/api/documents` | Upload a PDF (`multipart/form-data`, field `file`, optional `title`) |
| `DELETE` | `/api/documents/{id}` | Delete an uploaded document (sample documents are protected) |
| `POST` | `/api/chat` | `{ "question": "...", "document_ids": [1, 2] }` → `{ "answer": "... [1]", "sources": [{ "index": 1, "document_title": "...", "page": 12, "excerpt": "..." }] }` |
| `GET` | `/up` | Health check |

## Deployment (free tiers)

| Part | Service | Notes |
|---|---|---|
| Frontend | Vercel | Root directory `web`, env `VITE_API_URL` |
| API | Render (Docker) | `render.yaml` blueprint; env `DB_URL`, `GEMINI_API_KEY`, `FRONTEND_URL` |
| Database | Neon PostgreSQL | pgvector is enabled by the migration; use the **direct** (non-pooled) connection string |

## Roadmap

- [ ] Stream answers token by token (Server-Sent Events)
- [ ] Conversation memory for follow-up questions
- [ ] Hybrid search (full-text + vectors) and re-ranking
- [ ] OCR for scanned PDFs
- [ ] Answer-quality evaluation set (questions with expected pages)
- [ ] Cypress end-to-end tests
- [ ] Authentication and per-user libraries

## Disclaimer

Answers are generated from public documents for informational purposes and are not medical advice. Sample documents are public publications of the Brazilian Ministry of Health and state health departments.

## License

MIT
