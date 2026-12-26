<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * O tema de quem ainda não escolheu passa a ser o escuro (ADR-028, revisão de 2026-12-24). Só muda o padrão da coluna:
 * quem já tem "auto" gravado continua com ele, porque não dá para saber se foi escolha.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'portal_users'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('theme', 5)->default('dark')->change());
        }
    }

    public function down(): void
    {
        foreach (['users', 'portal_users'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('theme', 5)->default('auto')->change());
        }
    }
};
