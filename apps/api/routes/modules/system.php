<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Rotas do módulo System, montadas em /api/v1 pelo ModulesServiceProvider: informações públicas da instalação.
Route::get('system', fn () => response()->json([
    'name' => config('app.name'),
    'locale' => config('app.locale'),
    'timezone' => config('app.timezone'),
]))->name('system.show');
