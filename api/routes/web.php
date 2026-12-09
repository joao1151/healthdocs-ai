<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => 'HealthDocs AI API',
    'docs' => 'https://github.com/joao1151/healthdocs-ai#api',
    'health' => url('/up'),
]));
