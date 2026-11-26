<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** MFA (TOTP) e sessões por dispositivo (bloco 7, base: seadv2). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // Segredo do aplicativo autenticador, cifrado com a APP_KEY. Códigos de recuperação: só o hash.
            $table->text('two_factor_secret')->nullable()->after('password');
            $table->json('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
        });

        Schema::create('device_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('user_type', 32);
            $table->unsignedBigInteger('user_id');
            // Reconhece "este aparelho" por um cookie próprio (não só pelo IP).
            $table->uuid('device_id');
            $table->string('device_label');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('last_seen_at')->useCurrent();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason', 32)->nullable();
            $table->index(['user_type', 'user_id']);
            $table->index('device_id');
        });

        Schema::table('login_links', function (Blueprint $table): void {
            // "Não fui eu": o link aponta para a sessão que ele encerra.
            $table->unsignedBigInteger('subject_id')->nullable()->after('purpose');
        });
    }

    public function down(): void
    {
        Schema::table('login_links', fn (Blueprint $table) => $table->dropColumn('subject_id'));
        Schema::dropIfExists('device_sessions');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']));
    }
};
