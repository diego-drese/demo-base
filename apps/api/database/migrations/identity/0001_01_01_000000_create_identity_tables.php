<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Módulo Identity: quem opera o sistema e os links de uso único (primeiro acesso, esqueci a senha, entrar sem senha). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            // Nula até o primeiro acesso (a pessoa escolhe pelo link).
            $table->string('password')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('login_links', function (Blueprint $table): void {
            $table->id();
            // Polimórfico: serve à equipe (user) e, no bloco 11, ao cliente do portal.
            $table->string('user_type', 32);
            $table->unsignedBigInteger('user_id');
            // Só o sha256 do token fica no banco; o token em claro vai só no link.
            $table->char('token_hash', 64)->unique();
            $table->string('purpose', 32);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_type', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_links');
        Schema::dropIfExists('users');
    }
};
