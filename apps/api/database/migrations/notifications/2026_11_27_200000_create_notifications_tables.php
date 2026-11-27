<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central de notificações (ADR-029). Quem recebe é guardado como tipo + id (equipe ou cliente do portal), sem chave
 * estrangeira: o módulo não depende das tabelas do Identity.
 * - notifications: o que aparece no sino;
 * - notification_deliveries: cada envio por e-mail ou push, com tentativas;
 * - notification_preferences: o que a pessoa desligou;
 * - push_subscriptions: os aparelhos que aceitaram o push.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table): void {
            $table->id();
            $table->string('recipient_type', 20);
            $table->unsignedBigInteger('recipient_id');
            $table->string('type', 60);
            $table->string('title', 200);
            $table->text('body')->nullable();
            $table->string('url', 500)->nullable();
            $table->json('data')->nullable();
            $table->boolean('critical')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['recipient_type', 'recipient_id', 'read_at']);
            $table->index('created_at');
        });

        Schema::create('notification_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('notification_id')->constrained('notifications')->cascadeOnDelete();
            $table->string('channel', 10);
            $table->string('status', 10);
            $table->string('to_address')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();
            $table->index(['status', 'next_attempt_at']);
        });

        Schema::create('notification_preferences', function (Blueprint $table): void {
            $table->id();
            $table->string('recipient_type', 20);
            $table->unsignedBigInteger('recipient_id');
            $table->string('type', 60);
            $table->string('channel', 10);
            $table->boolean('enabled');
            $table->timestamps();
            $table->unique(['recipient_type', 'recipient_id', 'type', 'channel'], 'notification_preferences_unique');
        });

        Schema::create('push_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->string('recipient_type', 20);
            $table->unsignedBigInteger('recipient_id');
            $table->string('endpoint', 500)->unique();
            $table->string('public_key', 200);
            $table->string('auth_token', 100);
            $table->string('device_label', 80)->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
            $table->index(['recipient_type', 'recipient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('notifications');
    }
};
