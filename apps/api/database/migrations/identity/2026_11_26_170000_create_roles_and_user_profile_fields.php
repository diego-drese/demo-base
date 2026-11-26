<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perfis (o mínimo do bloco 5: o Administrador e o vínculo da pessoa; a tela de perfis e o catálogo vêm no bloco 6),
 * página inicial e foto da pessoa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            // Chave estável usada no código (ex.: "administrador"); o nome é o que aparece na tela.
            $table->string('key', 64)->unique();
            $table->string('name');
            // Perfil de sistema: não se apaga e não perde permissões (o Administrador, ADR-010).
            $table->boolean('is_system')->default(false);
            $table->json('permissions');
            $table->timestamps();
        });

        DB::table('roles')->insert([
            'key' => 'administrador',
            'name' => 'Administrador',
            'is_system' => true,
            'permissions' => '[]',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('role_id')->nullable()->after('password')->constrained('roles')->nullOnDelete();
            // Para onde a pessoa vai ao entrar (oka6: resource_default_id). Nulo = Início.
            $table->string('home_path')->nullable()->after('role_id');
            // Foto: o arquivo fica no disco AVATARS_DISK; aqui só quando mudou (para o navegador não usar a antiga).
            $table->timestamp('avatar_updated_at')->nullable()->after('home_path');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn(['home_path', 'avatar_updated_at']);
        });
        Schema::dropIfExists('roles');
    }
};
