<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => 'Qasah Studio API',
    'version' => 'v1',
    'health' => '/up',
    'public' => '/api/v1/site',
    'documentation' => 'See docs/phase-1/05-api-contract.md in the repository.',
]));
