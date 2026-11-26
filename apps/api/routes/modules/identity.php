<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Identity\AccessLinkController;
use App\Http\Controllers\Api\V1\Identity\AvatarController;
use App\Http\Controllers\Api\V1\Identity\SessionController;
use Illuminate\Support\Facades\Route;

// Rotas do módulo Identity, montadas em /api/v1 pelo ModulesServiceProvider.
Route::prefix('auth')->group(function (): void {
    Route::post('login', [SessionController::class, 'store'])->middleware('throttle:login')->name('auth.login');
    Route::post('access-link', [AccessLinkController::class, 'request'])->middleware('throttle:access-link')->name('auth.access-link');
    Route::middleware('throttle:30,1')->group(function (): void {
        Route::get('access/{token}', [AccessLinkController::class, 'show'])->name('auth.access.show');
        Route::post('access/{token}', [AccessLinkController::class, 'complete'])->name('auth.access.complete');
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('me', [SessionController::class, 'show'])->name('auth.me');
        Route::post('logout', [SessionController::class, 'destroy'])->name('auth.logout');
    });
});

// Fotos da equipe (ADR-005), para quem está logado.
Route::get('avatars/{user}/{size}', AvatarController::class)->middleware('auth:sanctum')->whereNumber('size')->name('avatars.show');
