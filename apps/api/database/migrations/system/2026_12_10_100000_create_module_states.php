<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Ligar e desligar módulos (ADR-037): a chave de cada módulo, gravada quando o super administrador mexe em
 * Plataforma → Módulos. Sem linha, vale o padrão do módulo (enabledByDefault). Desligar não apaga nada do módulo.
 * A coluna `module` em permissões e itens de menu diz de qual módulo cada um é, para sumir com ele.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('module_states', function (Blueprint $table): void {
            $table->string('name', 60)->primary();
            $table->boolean('enabled');
            $table->timestamp('changed_at')->nullable();
        });
        Schema::table('permissions', function (Blueprint $table): void {
            $table->string('module', 60)->nullable()->after('source');
        });
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->string('module', 60)->nullable()->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->dropColumn('module');
        });
        Schema::table('permissions', function (Blueprint $table): void {
            $table->dropColumn('module');
        });
        Schema::dropIfExists('module_states');
    }
};
