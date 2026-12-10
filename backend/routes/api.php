<?php

use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\PlantController;
use Illuminate\Support\Facades\Route;

/**
 * Verificar a API
 *
 * Responde `{"status": "ok"}` quando a API está no ar. Usado pelo healthcheck do Docker.
 */
Route::get('/health', fn () => ['status' => 'ok']);

Route::apiResource('plants', PlantController::class);
Route::apiResource('analyses', AnalysisController::class)->only(['index', 'store']);
