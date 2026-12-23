<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MophF5ApiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group.
|
*/

// Version 1 (Standard)
Route::prefix('v1/moph-f5')->group(function () {
    Route::get('/health', [MophF5ApiController::class, 'health'])->name('api.v1.moph_f5.health');
    Route::post('/upload', [MophF5ApiController::class, 'upload'])->middleware('throttle:60,1')->name('api.v1.moph_f5.upload');
});

// Shorthand alias without v1
Route::prefix('moph-f5')->group(function () {
    Route::get('/health', [MophF5ApiController::class, 'health'])->name('api.moph_f5.health');
    Route::post('/upload', [MophF5ApiController::class, 'upload'])->middleware('throttle:60,1')->name('api.moph_f5.upload');
});

// LINE OA Webhook for Donkey AI Group Bot (verified via HMAC-SHA256 X-Line-Signature)
Route::post('/line/webhook', [App\Http\Controllers\Ai\LineWebhookController::class, 'handle'])->middleware('throttle:120,1')->name('api.line.webhook');

// Server Monitor Agent Ingest API (Bearer token + HMAC-SHA256 + timestamp)
Route::post('/server-monitor/ingest', [App\Http\Controllers\Api\ServerMonitorIngestController::class, 'ingest'])
    ->middleware('throttle:120,1')
    ->name('api.server_monitor.ingest');
Route::post('/v1/server-monitor/ingest', [App\Http\Controllers\Api\ServerMonitorIngestController::class, 'ingest'])
    ->middleware('throttle:120,1')
    ->name('api.v1.server_monitor.ingest');
Route::get('/server-monitor/agent/{target}', [App\Http\Controllers\Api\ServerMonitorIngestController::class, 'downloadAgent'])
    ->middleware('throttle:30,1')
    ->whereIn('target', ['linux', 'windows', 'install-sh', 'install-ps1', 'service'])
    ->name('api.server_monitor.agent_download');
