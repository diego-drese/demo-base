<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\System\BackupsController;
use App\Http\Controllers\Api\V1\System\StatusController;
use Illuminate\Support\Facades\Route;

// Rotas do módulo System, montadas em /api/v1 pelo ModulesServiceProvider.

// Informações públicas da instalação.
Route::get('system', fn () => response()->json([
    'name' => config('app.name'),
    'locale' => config('app.locale'),
    'timezone' => config('app.timezone'),
]))->name('system.show');

// Painel do sistema: só super administrador (ADR-019/024).
Route::middleware(['auth:sanctum', 'can:system.panel'])->prefix('system')->group(function (): void {
    Route::get('status', StatusController::class)->name('system.status');
    Route::get('backups', [BackupsController::class, 'index'])->name('system.backups');
    Route::post('backups', [BackupsController::class, 'store'])->middleware('throttle:3,10')->name('system.backups.run');
    Route::get('backups/download', [BackupsController::class, 'download'])->middleware('throttle:10,1')->name('system.backups.download');
});
