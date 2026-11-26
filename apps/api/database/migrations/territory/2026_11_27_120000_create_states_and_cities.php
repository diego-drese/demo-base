<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * Estados e cidades do IBGE (ADR-012/023). O número de cada um É o código do IBGE (RS = 43, Porto Alegre = 4314902):
 * o CEP já traz esse código, e o número não muda de um banco para outro.
 * A carga vem do arquivo do repositório (database/data/ibge-municipios.json), para funcionar sem internet e nos
 * testes. Atualizar pela API do IBGE: `php artisan ibge:sync`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('states', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->char('uf', 2)->unique();
            $table->string('name', 60);
            $table->string('region', 20);
            $table->timestamps();
        });

        Schema::create('cities', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedTinyInteger('state_id');
            $table->string('name', 80);
            // Sem acento e em minúsculas, para a busca ("sao paulo" acha "São Paulo").
            $table->string('search_name', 80);
            $table->timestamps();
            $table->foreign('state_id')->references('id')->on('states');
            $table->index(['state_id', 'search_name']);
            $table->index('search_name');
        });

        $data = json_decode((string) file_get_contents(database_path('data/ibge-municipios.json')), true, flags: JSON_THROW_ON_ERROR);
        $now = now();
        DB::table('states')->insert(array_map(static fn (array $s) => ['id' => $s[0], 'uf' => $s[1], 'name' => $s[2], 'region' => $s[3], 'created_at' => $now, 'updated_at' => $now], $data['states']));
        foreach (array_chunk($data['cities'], 1000) as $chunk) {
            DB::table('cities')->insert(array_map(static fn (array $c) => [
                'id' => $c[0], 'state_id' => $c[1], 'name' => $c[2], 'search_name' => Str::lower(Str::ascii($c[2])), 'created_at' => $now, 'updated_at' => $now,
            ], $chunk));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cities');
        Schema::dropIfExists('states');
    }
};
