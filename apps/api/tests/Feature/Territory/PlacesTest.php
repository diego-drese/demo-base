<?php

declare(strict_types=1);

namespace Tests\Feature\Territory;

use App\Domain\Identity\Models\User;
use App\Domain\Territory\Actions\SyncPlaces;
use App\Domain\Territory\Models\City;
use App\Domain\Territory\Models\State;
use App\Domain\Territory\Ports\IbgeSource;
use App\Infrastructure\Ibge\IbgeFileSource;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Bloco 9: estados e cidades do IBGE (ADR-023). O número é o código do IBGE; a carga vem do arquivo do repositório. */
final class PlacesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_migration_loads_every_state_and_city_with_the_ibge_code_as_id(): void
    {
        $this->assertSame(27, State::query()->count());
        $this->assertGreaterThan(5500, City::query()->count());
        $city = City::query()->with('state')->findOrFail(4314902);
        $this->assertSame('Porto Alegre', $city->name);
        $this->assertSame('RS', $city->state->uf);
        $this->assertSame(43, $city->state_id);
    }

    public function test_cities_depend_on_the_chosen_states_and_search_ignores_accents(): void
    {
        $user = User::factory()->create();

        $sc = $this->actingAs($user)->getJson('/api/v1/options/cities?q=sao jose&states[]=42')->assertOk();
        $this->assertSame(['value' => 4216602, 'label' => 'São José', 'hint' => 'SC'], $sc->json('items.0'));
        $this->assertSame(['SC'], collect($sc->json('items'))->pluck('hint')->unique()->values()->all());

        $brasil = $this->actingAs($user)->getJson('/api/v1/options/cities?q=sao jose&limit=10')->assertOk();
        $this->assertCount(10, $brasil->json('items'));
        $this->assertGreaterThan(10, $brasil->json('total'));

        // Já escolhida: só volta se ainda vale para os estados escolhidos (tirou SC, sai São José).
        $this->actingAs($user)->getJson('/api/v1/options/cities?ids[]=4314902&ids[]=4216602&states[]=43')->assertOk()
            ->assertJsonPath('items', [['value' => 4314902, 'label' => 'Porto Alegre', 'hint' => 'RS']]);
    }

    public function test_states_are_found_by_name_or_abbreviation(): void
    {
        $this->getJson('/api/v1/options/states')->assertUnauthorized();
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/v1/options/states?q=rs')->assertOk()->assertJsonPath('items.0', ['value' => 43, 'label' => 'Rio Grande do Sul', 'hint' => 'RS']);
        $this->assertSame(['Santa Catarina'], collect($this->actingAs($user)->getJson('/api/v1/options/states?q=catarina')->json('items'))->pluck('label')->all());
    }

    public function test_sync_from_the_ibge_api_updates_by_code_and_adds_the_new_ones(): void
    {
        $rows = (new IbgeFileSource)->municipalities();
        $api = array_map(fn (array $row) => [
            'municipio-id' => $row['city_id'], 'municipio-nome' => $row['city_id'] === 4314902 ? 'Porto Alegre (novo nome)' : $row['city_name'],
            'UF-id' => $row['state_id'], 'UF-sigla' => $row['uf'], 'UF-nome' => $row['state_name'], 'regiao-nome' => $row['region'],
        ], $rows);
        $api[] = ['municipio-id' => 4399999, 'municipio-nome' => 'Cidade Nova', 'UF-id' => 43, 'UF-sigla' => 'RS', 'UF-nome' => 'Rio Grande do Sul', 'regiao-nome' => 'Sul'];
        Http::fake(['servicodados.ibge.gov.br/*' => Http::response($api)]);

        $this->artisan('ibge:sync')->assertSuccessful()->expectsOutputToContain('(1 nova(s))');

        $this->assertSame('Porto Alegre (novo nome)', City::query()->findOrFail(4314902)->name);
        $this->assertSame('cidade nova', City::query()->findOrFail(4399999)->search_name);
    }

    public function test_a_broken_source_changes_nothing(): void
    {
        $broken = new class implements IbgeSource
        {
            public function municipalities(): array
            {
                return [['city_id' => 4314902, 'city_name' => 'X', 'state_id' => 43, 'uf' => 'RS', 'state_name' => 'RS', 'region' => 'Sul']];
            }
        };

        $this->expectException(DomainException::class);
        try {
            app(SyncPlaces::class)($broken);
        } finally {
            $this->assertSame('Porto Alegre', City::query()->findOrFail(4314902)->name);
        }
    }

    public function test_sync_from_the_repository_file_works_offline(): void
    {
        Http::preventStrayRequests();

        $this->artisan('ibge:sync', ['--arquivo' => true])->assertSuccessful()->expectsOutputToContain('27 estados');
    }
}
