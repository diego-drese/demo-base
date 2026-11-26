<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Identity\GoogleLoginController;
use Illuminate\Support\Facades\Route;

// A API não tem páginas: os fronts ficam em apps/web e apps/portal. Horizon e Pulse registram as rotas deles.
Route::get('/', fn () => response()->json(['name' => config('app.name'), 'api' => url('/api/v1')]));

// Entrar no portal com o Google (ADR-025): ida e volta são navegações do navegador, por isso aqui (sessão "web") e não
// nas rotas da API. O endereço fica sob /api para o Vite/Caddy do portal encaminhar.
Route::middleware('throttle:30,1')->prefix('api/v1/portal/auth/google')->group(function (): void {
    Route::get('redirect', [GoogleLoginController::class, 'redirect'])->name('portal.auth.google.redirect');
    Route::get('callback', [GoogleLoginController::class, 'callback'])->name('portal.auth.google.callback');
});
