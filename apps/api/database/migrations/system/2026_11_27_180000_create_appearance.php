<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Aparência da instalação (ADR-028): uma linha só, com o nome, o tema escolhido, as cores do claro e do escuro, a logo e
 * o ícone. Sem linha = os padrões (tema Azul, APP_NAME).
 * A escolha claro/escuro/automático de cada pessoa fica no Identity (users.theme, portal_users.theme).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appearance', function (Blueprint $table): void {
            $table->id();
            $table->string('product_name', 60);
            $table->string('preset', 30)->nullable();
            $table->json('colors');
            $table->json('dark_colors');
            $table->string('logo_path')->nullable();
            $table->string('icon_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appearance');
    }
};
