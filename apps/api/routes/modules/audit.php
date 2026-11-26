<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Audit\HistoryController;
use Illuminate\Support\Facades\Route;

// Rotas do módulo Audit, montadas em /api/v1. Só super administrador (ADR-019/022).
// A lista completa é a tela Auditoria (Resource "auditoria"); aqui fica o histórico na ficha de um registro.
Route::get('audit/history/{type}/{id}', HistoryController::class)
    ->middleware(['auth:sanctum', 'can:system.panel'])
    ->where(['type' => '[a-z0-9_]+', 'id' => '[A-Za-z0-9-]+'])
    ->name('audit.history');
