<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tema de cada pessoa (ADR-028): auto (segue o aparelho), light ou dark. Guardado na pessoa para segui-la em outro
 * aparelho; o app também guarda no navegador para abrir sem piscar.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'portal_users'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('theme', 5)->default('auto'));
        }
    }

    public function down(): void
    {
        foreach (['users', 'portal_users'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('theme'));
        }
    }
};
