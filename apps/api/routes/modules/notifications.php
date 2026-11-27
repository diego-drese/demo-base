<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Notifications\NotificationsController;
use Illuminate\Support\Facades\Route;

// Rotas do módulo Notifications (ADR-029), em /api/v1: as notificações de quem está logado. A equipe em me/..., o
// cliente do portal em portal/me/... (os mesmos caminhos, guard próprio, nome começando com "portal.").
$routes = function (): void {
    Route::get('/', [NotificationsController::class, 'index'])->name('index');
    Route::get('unread', [NotificationsController::class, 'count'])->name('unread');
    Route::post('read-all', [NotificationsController::class, 'readAll'])->name('read-all');
    Route::post('{id}/read', [NotificationsController::class, 'read'])->whereNumber('id')->name('read');
    Route::get('preferences', [NotificationsController::class, 'preferences'])->name('preferences');
    Route::put('preferences', [NotificationsController::class, 'savePreferences'])->name('preferences.save');
    Route::post('push', [NotificationsController::class, 'subscribe'])->middleware('throttle:20,1')->name('push.subscribe');
    Route::delete('push', [NotificationsController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::post('test', [NotificationsController::class, 'test'])->middleware('throttle:5,1')->name('test');
};

Route::middleware('auth:sanctum')->prefix('me/notifications')->name('me.notifications.')->group($routes);
Route::middleware('auth:portal')->prefix('portal/me/notifications')->name('portal.me.notifications.')->group($routes);
