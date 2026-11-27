<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * De onde vem cada permissão e cada item de menu no código (ADR-031): "Rota example.home-charts", "Tela Usuários",
 * "Módulo Products", "config/permissions.php". O `permissions:sync` preenche; as telas mostram na coluna Origem.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permissions', function (Blueprint $table): void {
            $table->string('source', 500)->nullable()->after('label');
        });
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->string('source', 200)->nullable()->after('permission');
        });
    }

    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table): void {
            $table->dropColumn('source');
        });
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->dropColumn('source');
        });
    }
};
