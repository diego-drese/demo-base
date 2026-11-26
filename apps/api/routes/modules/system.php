<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Módulo "system": informações públicas da instalação. Montado em /api/v1 pelo bootstrap/app.php.
Route::get('system', fn () => response()->json([
    'name' => config('app.name'),
    'locale' => config('app.locale'),
    'timezone' => config('app.timezone'),
]))->name('system.show');
