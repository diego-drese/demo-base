<?php

declare(strict_types=1);

use App\Domain\System\Appearance\AppIcons;
use App\Http\Controllers\Api\V1\System\AppearanceController;
use App\Http\Controllers\Api\V1\System\BackupsController;
use App\Http\Controllers\Api\V1\System\BrandController;
use App\Http\Controllers\Api\V1\System\CacheController;
use App\Http\Controllers\Api\V1\System\ModulesController;
use App\Http\Controllers\Api\V1\System\StatusController;
use Illuminate\Support\Facades\Route;

// Rotas do módulo System, montadas em /api/v1 pelo ModulesServiceProvider.

// Informações públicas da instalação.
Route::get('system', fn () => response()->json([
    'name' => config('app.name'),
    'locale' => config('app.locale'),
    'timezone' => config('app.display_timezone'),
]))->name('system.show');

// Identidade pública (ADR-028), sem login: nome, cores (CSS), logo e ícone. As telas de entrar e o portal usam.
Route::middleware('throttle:240,1')->prefix('brand')->group(function (): void {
    Route::get('/', [BrandController::class, 'show'])->name('brand.show');
    Route::get('tokens.css', [BrandController::class, 'tokens'])->name('brand.tokens');
    // O app instalado (ADR-034): o manifesto de cada app e os ícones gerados da aparência.
    Route::get('manifest.webmanifest', [BrandController::class, 'manifest'])->name('brand.manifest');
    Route::get('app-icon/{variant}.png', [BrandController::class, 'appIcon'])->whereIn('variant', array_keys(AppIcons::VARIANTS))->name('brand.app-icon');
    Route::get('{kind}', [BrandController::class, 'file'])->whereIn('kind', ['logo', 'icon'])->name('brand.file');
});

// Painel do sistema: só super administrador (ADR-019/024).
Route::middleware(['auth:sanctum', 'can:system.panel'])->prefix('system')->group(function (): void {
    Route::get('status', StatusController::class)->name('system.status');
    Route::get('backups', [BackupsController::class, 'index'])->name('system.backups');
    Route::post('backups', [BackupsController::class, 'store'])->middleware('throttle:3,10')->name('system.backups.run');
    Route::get('backups/download', [BackupsController::class, 'download'])->middleware('throttle:10,1')->name('system.backups.download');
    // Cache da aplicação (ADR-035): os grupos e limpar um ou todos.
    Route::get('cache', [CacheController::class, 'index'])->name('system.cache');
    Route::post('cache/clear', [CacheController::class, 'clear'])->middleware('throttle:20,1')->name('system.cache.clear');
    // Módulos (ADR-037): ligar e desligar o que o cliente vê.
    Route::get('modules', [ModulesController::class, 'index'])->name('system.modules');
    Route::put('modules/{name}', [ModulesController::class, 'update'])->where('name', '[A-Za-z0-9]+')->middleware('throttle:30,1')->name('system.modules.update');
    // Aparência (ADR-028): na tela Administração → Aparência, mas só para super administrador.
    Route::get('appearance', [AppearanceController::class, 'show'])->name('system.appearance');
    Route::put('appearance', [AppearanceController::class, 'update'])->name('system.appearance.update');
    Route::post('appearance/{kind}', [AppearanceController::class, 'upload'])->whereIn('kind', ['logo', 'icon'])->name('system.appearance.upload');
    Route::delete('appearance/{kind}', [AppearanceController::class, 'destroy'])->whereIn('kind', ['logo', 'icon'])->name('system.appearance.remove');
});
