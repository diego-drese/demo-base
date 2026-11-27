<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Help\HelpController;
use App\Http\Controllers\Api\V1\Panel\ExportController;
use App\Http\Controllers\Api\V1\Panel\OptionsController;
use App\Http\Controllers\Api\V1\Panel\ResourceController;
use Illuminate\Support\Facades\Route;

// Rotas genéricas das telas (não são de nenhum domínio), em /api/v1 (ADR-015). A permissão de cada tela é a do
// Resource (permission()), conferida no controller; as rotas de cada domínio ficam em routes/modules/<modulo>.php.
Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('resources/{resource}', [ResourceController::class, 'index'])->name('resources.index');
    Route::get('resources/{resource}/export', ExportController::class)->middleware('throttle:10,1')->name('resources.export');
    Route::get('resources/{resource}/{id}', [ResourceController::class, 'show'])->name('resources.show');
    Route::post('resources/{resource}/actions/{action}', [ResourceController::class, 'run'])->middleware('throttle:60,1')->name('resources.run');
    Route::get('options/{source}', OptionsController::class)->middleware('throttle:240,1')->name('options');
});

// A ajuda (ADR-032): o "?" de cada tela e o manual. O portal tem os mesmos caminhos debaixo de /portal.
Route::middleware('auth:sanctum')->prefix('help')->name('help.')->group(function (): void {
    Route::get('screens/{key}', [HelpController::class, 'screen'])->name('screen');
    Route::get('manual/{page?}', [HelpController::class, 'manual'])->name('manual');
});
Route::middleware('auth:portal')->prefix('portal/help')->name('portal.help.')->group(function (): void {
    Route::get('screens/{key}', [HelpController::class, 'screen'])->name('screen');
    Route::get('manual/{page?}', [HelpController::class, 'manual'])->name('manual');
});
