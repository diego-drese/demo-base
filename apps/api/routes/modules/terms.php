<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Terms\TermsController;
use Illuminate\Support\Facades\Route;

// Rotas do módulo Terms (ADR-030), em /api/v1. O portal tem os mesmos caminhos debaixo de /portal (nome "portal.").
// A tela de cuidar dos documentos é um Resource (Plataforma → Termos e políticas).
$public = function (): void {
    Route::get('/', [TermsController::class, 'index'])->name('index');
    Route::get('{slug}', [TermsController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('show');
    Route::get('{slug}/{number}', [TermsController::class, 'show'])->where('slug', '[a-z0-9-]+')->whereNumber('number')->name('version');
};
$mine = function (): void {
    Route::get('/', [TermsController::class, 'pending'])->name('index');
    Route::post('{version}/accept', [TermsController::class, 'accept'])->whereNumber('version')->middleware('throttle:30,1')->name('accept');
};

Route::middleware('throttle:120,1')->prefix('terms')->name('terms.')->group($public);
Route::middleware('auth:sanctum')->prefix('me/terms')->name('me.terms.')->group($mine);

Route::prefix('portal')->name('portal.')->group(function () use ($public, $mine): void {
    Route::middleware('throttle:120,1')->prefix('terms')->name('terms.')->group($public);
    Route::middleware('auth:portal')->prefix('me/terms')->name('me.terms.')->group($mine);
});
