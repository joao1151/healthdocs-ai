<?php

return [

    /*
    | Which AI provider answers questions and creates embeddings.
    | "gemini" uses Google's Gemini API (free tier available).
    | "fake" is deterministic and offline: used by the test suite.
    */
    'provider' => env('RAG_PROVIDER', 'gemini'),

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'chat_model' => env('GEMINI_CHAT_MODEL', 'gemini-3.5-flash-lite'),
        'embedding_model' => env('GEMINI_EMBEDDING_MODEL', 'gemini-embedding-001'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 60),
        // Free-tier friendly pacing for document embeddings (tokens-per-minute limits).
        'embedding_batch_size' => (int) env('GEMINI_EMBEDDING_BATCH_SIZE', 16),
        'embedding_batch_pause_ms' => (int) env('GEMINI_EMBEDDING_BATCH_PAUSE_MS', 12000),
    ],

    // Must match the vector(N) column created by the chunks migration.
    'dimensions' => (int) env('RAG_EMBEDDING_DIMENSIONS', 768),

    // "auto" picks pgvector on PostgreSQL and a portable PHP implementation elsewhere.
    'vector_store' => env('RAG_VECTOR_STORE', 'auto'),

    'chunking' => [
        'size' => (int) env('RAG_CHUNK_SIZE', 1200),
        'overlap' => (int) env('RAG_CHUNK_OVERLAP', 200),
    ],

    'retrieval' => [
        'top_k' => (int) env('RAG_TOP_K', 6),
        'min_score' => (float) env('RAG_MIN_SCORE', 0.35),
    ],

    'limits' => [
        'max_upload_kb' => (int) env('RAG_MAX_UPLOAD_KB', 10240),
        'max_pages' => (int) env('RAG_MAX_PAGES', 300),
        'max_documents' => (int) env('RAG_MAX_DOCUMENTS', 30),
        'questions_per_minute' => (int) env('RAG_QUESTIONS_PER_MINUTE', 8),
        'uploads_per_hour' => (int) env('RAG_UPLOADS_PER_HOUR', 5),
    ],

    // Public documents imported by `php artisan rag:import-samples`.
    // Each sample lists mirror URLs that are tried in order.
    'samples' => [
        [
            'title' => 'Dengue: diagnóstico e manejo clínico – adulto e criança (Ministério da Saúde, 6ª ed., 2024)',
            'urls' => [
                'https://bvsms.saude.gov.br/bvs/publicacoes/dengue_diagnostico_manejo_clinico_6ed.pdf',
                'https://goias.gov.br/saude/wp-content/uploads/sites/34/gabinete-arboviroses/diagnostico-manejo-clinico/manual-dengue-diagnostico.pdf',
                'https://portaldeboaspraticas.iff.fiocruz.br/wp-content/uploads/2024/02/dengue-manejo-clinico.pdf',
            ],
        ],
        [
            'title' => 'Dengue – Manual de Enfermagem (Ministério da Saúde, 3ª ed. rev., 2026)',
            'urls' => [
                'https://bvsms.saude.gov.br/bvs/publicacoes/dengue_manual_enfermagem_3ed_rev.pdf',
                'https://mosquito.saude.es.gov.br/Media/dengue/manuais-do-ms/dengue_manual_enfermagem_3ed_rev.pdf',
            ],
        ],
        [
            'title' => 'Manejo clínico das arboviroses urbanas (SES-SP/CVE, 2025)',
            'urls' => [
                'https://saude.sp.gov.br/resources/cve-centro-de-vigilancia-epidemiologica/areas-de-vigilancia/doencas-de-transmissao-por-vetores-e-zoonoses/manejo-clinico-arboviroses/20250331_manejo_clinico_arboviroses_urbanas.pdf',
            ],
        ],
    ],

];
