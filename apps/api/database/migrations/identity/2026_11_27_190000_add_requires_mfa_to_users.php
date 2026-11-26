<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Verificação em duas etapas exigida para uma pessoa (ADR-021, revisto em 2026-11-26): além do super administrador
 * (sempre) e do perfil que exige, o administrador pode exigir de alguém, na tela Usuários.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('requires_mfa')->default(false)->after('two_factor_confirmed_at'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('requires_mfa'));
    }
};
