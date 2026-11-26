<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// A API não tem páginas: os fronts ficam em apps/web e apps/portal. Horizon e Pulse registram as rotas deles.
Route::get('/', fn () => response()->json(['name' => config('app.name'), 'api' => url('/api/v1')]));
