<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Identity\AccessLinkController;
use App\Http\Controllers\Api\V1\Identity\AvatarController;
use App\Http\Controllers\Api\V1\Identity\MenuController;
use App\Http\Controllers\Api\V1\Identity\MfaController;
use App\Http\Controllers\Api\V1\Identity\NotMeController;
use App\Http\Controllers\Api\V1\Identity\ProfileController;
use App\Http\Controllers\Api\V1\Identity\SessionController;
use Illuminate\Support\Facades\Route;

// Rotas do módulo Identity, montadas em /api/v1 pelo ModulesServiceProvider.
Route::prefix('auth')->group(function (): void {
    Route::get('options', [SessionController::class, 'options'])->name('auth.options');
    Route::post('login', [SessionController::class, 'store'])->middleware('throttle:login')->name('auth.login');
    Route::post('access-link', [AccessLinkController::class, 'request'])->middleware('throttle:access-link')->name('auth.access-link');
    Route::middleware('throttle:30,1')->group(function (): void {
        Route::get('access/{token}', [AccessLinkController::class, 'show'])->name('auth.access.show');
        Route::post('access/{token}', [AccessLinkController::class, 'complete'])->name('auth.access.complete');
        Route::get('not-me/{token}', [NotMeController::class, 'show'])->name('auth.not-me.show');
        Route::post('not-me/{token}', [NotMeController::class, 'store'])->name('auth.not-me.store');
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('me', [SessionController::class, 'show'])->name('auth.me');
        Route::post('logout', [SessionController::class, 'destroy'])->name('auth.logout');
        Route::post('mfa/setup', [MfaController::class, 'setup'])->name('auth.mfa.setup');
        Route::post('mfa/confirm', [MfaController::class, 'confirm'])->middleware('throttle:10,1')->name('auth.mfa.confirm');
        Route::post('mfa/verify', [MfaController::class, 'verify'])->middleware('throttle:10,1')->name('auth.mfa.verify');
        Route::post('mfa/disable', [MfaController::class, 'disable'])->middleware('throttle:10,1')->name('auth.mfa.disable');
    });
});

// "Meu perfil" (bloco 7): nome, foto, senha e os aparelhos com sessão aberta. Só a própria pessoa.
Route::middleware('auth:sanctum')->prefix('me')->group(function (): void {
    Route::post('profile', [ProfileController::class, 'update'])->name('me.profile');
    Route::put('password', [ProfileController::class, 'password'])->middleware('throttle:10,1')->name('me.password');
    Route::put('preferences', [ProfileController::class, 'preferences'])->name('me.preferences');
    // O menu do app, com ícones, só com o que a pessoa pode ver (ADR-031).
    Route::get('menu', MenuController::class)->name('me.menu');
    Route::get('sessions', [ProfileController::class, 'sessions'])->name('me.sessions');
    Route::delete('sessions', [ProfileController::class, 'revokeOthers'])->name('me.sessions.others');
    Route::delete('sessions/{id}', [ProfileController::class, 'revoke'])->whereNumber('id')->name('me.sessions.revoke');
});

// Fotos da equipe (ADR-005), para quem está logado.
Route::get('avatars/{user}/{size}', AvatarController::class)->middleware('auth:sanctum')->whereNumber('size')->name('avatars.show');

// Foto de um cliente do portal, para a equipe (tela Clientes do portal).
Route::get('portal-users/{portalUser}/avatar/{size}', [AvatarController::class, 'portalUser'])->middleware('auth:sanctum')->whereNumber('size')
    ->permission('portal_users.view', 'Administração', 'Ver clientes do portal')->name('portal-users.avatar');

/*
 * Portal do cliente (ADR-007/025): os mesmos caminhos da equipe, debaixo de /portal e com o guard "portal". Os
 * controllers são os mesmos (AccountType vê o "portal." do nome da rota). Um cliente nunca passa no auth:sanctum da
 * equipe, nem a equipe no auth:portal.
 */
Route::prefix('portal')->name('portal.')->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::get('options', [SessionController::class, 'options'])->name('auth.options');
        Route::post('login', [SessionController::class, 'store'])->middleware('throttle:login')->name('auth.login');
        Route::post('access-link', [AccessLinkController::class, 'request'])->middleware('throttle:access-link')->name('auth.access-link');
        Route::middleware('throttle:30,1')->group(function (): void {
            Route::get('access/{token}', [AccessLinkController::class, 'show'])->name('auth.access.show');
            Route::post('access/{token}', [AccessLinkController::class, 'complete'])->name('auth.access.complete');
            Route::get('not-me/{token}', [NotMeController::class, 'show'])->name('auth.not-me.show');
            Route::post('not-me/{token}', [NotMeController::class, 'store'])->name('auth.not-me.store');
        });

        Route::middleware('auth:portal')->group(function (): void {
            Route::get('me', [SessionController::class, 'show'])->name('auth.me');
            Route::post('logout', [SessionController::class, 'destroy'])->name('auth.logout');
            Route::post('mfa/setup', [MfaController::class, 'setup'])->name('auth.mfa.setup');
            Route::post('mfa/confirm', [MfaController::class, 'confirm'])->middleware('throttle:10,1')->name('auth.mfa.confirm');
            Route::post('mfa/verify', [MfaController::class, 'verify'])->middleware('throttle:10,1')->name('auth.mfa.verify');
            Route::post('mfa/disable', [MfaController::class, 'disable'])->middleware('throttle:10,1')->name('auth.mfa.disable');
        });
    });

    Route::middleware('auth:portal')->prefix('me')->group(function (): void {
        Route::post('profile', [ProfileController::class, 'update'])->name('me.profile');
        Route::put('password', [ProfileController::class, 'password'])->middleware('throttle:10,1')->name('me.password');
        Route::put('preferences', [ProfileController::class, 'preferences'])->name('me.preferences');
        // O menu do app, com ícones, só com o que a pessoa pode ver (ADR-031).
        Route::get('menu', MenuController::class)->name('me.menu');
        Route::get('sessions', [ProfileController::class, 'sessions'])->name('me.sessions');
        Route::delete('sessions', [ProfileController::class, 'revokeOthers'])->name('me.sessions.others');
        Route::delete('sessions/{id}', [ProfileController::class, 'revoke'])->whereNumber('id')->name('me.sessions.revoke');
        Route::get('avatar/{size}', [AvatarController::class, 'own'])->whereNumber('size')->name('me.avatar');
    });
});
