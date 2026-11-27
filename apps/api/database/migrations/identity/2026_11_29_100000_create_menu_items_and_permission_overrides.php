<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Menus e permissões editáveis (ADR-031). O código manda no padrão (`default_*`, que o sync sempre atualiza); quem edita
 * na tela grava só a troca por cima (`label`, `group_label`, `icon`, `sort`, `hidden`). "Voltar ao padrão" limpa a troca.
 * - menu_items: grupos e itens do menu de cada app (web, portal), um por endereço;
 * - permissions: o nome e o grupo como aparecem em Perfis também podem ser trocados.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table): void {
            $table->id();
            $table->string('app', 20);
            $table->string('kind', 10);
            $table->string('key', 200);
            $table->string('area', 20)->default('main');
            $table->string('default_label', 120);
            $table->string('default_group', 80)->nullable();
            $table->string('default_icon', 40);
            $table->integer('default_order')->default(50);
            $table->string('permission', 120)->nullable();
            $table->string('label', 120)->nullable();
            $table->string('group_label', 80)->nullable();
            $table->string('icon', 40)->nullable();
            $table->integer('sort')->nullable();
            $table->boolean('hidden')->default(false);
            $table->timestamp('orphaned_at')->nullable();
            $table->timestamps();
            $table->unique(['app', 'key']);
        });

        Schema::table('permissions', function (Blueprint $table): void {
            $table->string('custom_label')->nullable()->after('label');
            $table->string('custom_group')->nullable()->after('custom_label');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
        Schema::table('permissions', function (Blueprint $table): void {
            $table->dropColumn(['custom_label', 'custom_group']);
        });
    }
};
