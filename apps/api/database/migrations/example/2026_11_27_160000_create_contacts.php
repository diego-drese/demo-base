<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Contatos (EXEMPLO, ADR-026). Os padrões que todo cadastro segue: dinheiro em centavos, documento e telefone só com
 * dígitos, estado e cidade pelo código do IBGE, exclusão lógica. `make remove-example` apaga esta migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 10);
            $table->string('name');
            $table->string('document', 14)->nullable()->unique();
            $table->string('email')->nullable();
            $table->string('phone', 11)->nullable();
            $table->string('postal_code', 8)->nullable();
            $table->string('street')->nullable();
            $table->string('district', 120)->nullable();
            $table->unsignedTinyInteger('state_id')->nullable()->index();
            $table->unsignedInteger('city_id')->nullable()->index();
            $table->json('tags');
            $table->unsignedBigInteger('credit_limit_cents')->default(0);
            $table->mediumText('notes')->nullable();
            $table->date('born_on')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['kind', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
