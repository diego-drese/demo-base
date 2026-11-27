<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * O cache é sempre o Redis (ADR-035): as tabelas `cache` e `cache_locks` do Laravel saem. A migration que as criava foi
 * apagada; esta tira de quem já tinha o banco.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
    }

    public function down(): void
    {
        // Não volta: cache em banco não é usado.
    }
};
