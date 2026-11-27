<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central de termos e políticas (ADR-030).
 * - term_documents: cada documento ("Termos de uso"), para qual front vale e se o aceite é obrigatório;
 * - term_versions: o texto de cada versão, em Markdown. `number` nulo = rascunho; publicada não muda mais;
 * - term_acceptances: a prova do aceite (quem, qual versão, quando, IP, aparelho). Nada se apaga. Quem aceitou é
 *   guardado como tipo + id, com o nome e o e-mail do momento, sem chave estrangeira para as tabelas do Identity.
 *
 * Os rascunhos de exemplo vêm do `make terms-seed` (TermsSeeder), de acordo com os fronts de config/terms.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('term_documents', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('audience', 20);
            $table->boolean('mandatory')->default(true);
            $table->string('description', 500)->nullable();
            $table->unsignedBigInteger('current_version_id')->nullable();
            $table->timestamps();
        });

        Schema::create('term_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained('term_documents')->restrictOnDelete();
            $table->unsignedInteger('number')->nullable();
            $table->longText('body');
            $table->text('summary')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('published_by_id')->nullable();
            $table->string('published_by_name', 120)->nullable();
            $table->json('notify_channels')->nullable();
            $table->unsignedInteger('notified_count')->default(0);
            $table->timestamps();
            $table->unique(['document_id', 'number']);
        });

        Schema::create('term_acceptances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained('term_documents')->restrictOnDelete();
            $table->foreignId('version_id')->constrained('term_versions')->restrictOnDelete();
            $table->string('account_type', 20);
            $table->unsignedBigInteger('account_id');
            $table->string('account_name', 120);
            $table->string('account_email', 254)->nullable();
            $table->timestamp('accepted_at');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('device', 80)->nullable();
            $table->unique(['version_id', 'account_type', 'account_id'], 'term_acceptances_unique');
            $table->index(['account_type', 'account_id']);
            $table->index(['document_id', 'account_type', 'account_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('term_acceptances');
        Schema::dropIfExists('term_versions');
        Schema::dropIfExists('term_documents');
    }
};
