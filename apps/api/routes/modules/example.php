<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Example\ContactsController;
use Illuminate\Support\Facades\Route;

// Rotas do módulo Example (EXEMPLO, ADR-026), montadas em /api/v1. `make remove-example` apaga este arquivo.
Route::middleware('auth:sanctum')->prefix('example/contacts')->group(function (): void {
    Route::get('summary', [ContactsController::class, 'summary'])
        ->permission('example.contacts.view', 'Cadastros', 'Ver contatos')->name('example.contacts.summary');
    Route::get('{contact}/photo', [ContactsController::class, 'photo'])->whereNumber('contact')
        ->permission('example.contacts.view', 'Cadastros', 'Ver contatos')->name('example.contacts.photo');
});
