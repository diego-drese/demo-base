<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogo de permissões (sincronizado das rotas e das telas pelo `permissions:sync`, ADR-010), "exige MFA" por perfil e
 * o super administrador (ADR-019).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            // "recurso.acao", ex.: users.manage. É o que os perfis guardam.
            $table->string('name', 128)->unique();
            $table->string('group', 64);
            $table->string('label');
            // Sumiu das rotas e das telas: não aparece mais na tela de perfis, mas nada é tirado dos perfis.
            $table->timestamp('orphaned_at')->nullable();
            $table->timestamps();
        });

        Schema::table('roles', function (Blueprint $table): void {
            // Quem tem este perfil precisa usar MFA (passa a valer no bloco 7).
            $table->boolean('requires_mfa')->default(false)->after('is_system');
        });

        Schema::table('users', function (Blueprint $table): void {
            // Super administrador: passa em tudo, só ele vê o painel do sistema e cria outro (ADR-019).
            $table->boolean('is_superadmin')->default(false)->after('role_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_superadmin'));
        Schema::table('roles', fn (Blueprint $table) => $table->dropColumn('requires_mfa'));
        Schema::dropIfExists('permissions');
    }
};
