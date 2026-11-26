<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Auditoria (ADR-010/022; base: seadv2): quem fez o quê, quando, de onde, antes → depois.
 * Sem chave estrangeira para pessoas e registros: o evento guarda tipo + id + nome do momento e sobrevive a exclusões.
 * Só inclusão: o model recusa alterar e apagar; quem limpa é o `model:prune` (AUDIT_RETENTION_DAYS).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_events', function (Blueprint $table): void {
            $table->id();
            $table->timestamp('occurred_at')->index();
            $table->string('actor_type', 20);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action', 80);
            $table->string('resource_type', 60)->nullable();
            $table->string('resource_id', 60)->nullable();
            $table->string('resource_label')->nullable();
            $table->json('changes')->nullable();
            $table->json('metadata')->nullable();
            $table->string('origin', 20);
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 300)->nullable();
            $table->index(['actor_type', 'actor_id', 'occurred_at']);
            $table->index(['resource_type', 'resource_id', 'occurred_at']);
            $table->index(['action', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_events');
    }
};
