<?php

declare(strict_types=1);

namespace Tests\Feature\Panel;

use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Fixtures\Panel\PeopleOptions;
use Tests\Fixtures\Panel\PeopleScreen;
use Tests\TestCase;

/** O padrão Resource (ADR-011/015): lista, ficha, cadastro pronto, ações, filtros e exportar, sobre a tela de teste. */
final class ResourceTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $granted = ['people.view', 'people.manage'];

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        config(['screens.resources' => [PeopleScreen::class], 'screens.options' => [PeopleOptions::class]]);
        // As permissões de verdade chegam no bloco 6; aqui a pessoa tem só as de $granted.
        Gate::before(fn (User $user, string $ability) => in_array($ability, $this->granted, true) ? true : null);
        $this->me = User::factory()->create(['name' => 'Eu Mesma', 'email' => 'eu@empresa.com', 'created_at' => '2026-01-10 10:00:00']);
    }

    public function test_the_screen_is_closed_to_guests_and_to_who_lacks_the_permission(): void
    {
        $this->getJson('/api/v1/resources/pessoas')->assertUnauthorized();

        $this->granted = [];
        $this->actingAs($this->me)->getJson('/api/v1/resources/pessoas')->assertForbidden()->assertJsonPath('message', 'Você não tem acesso a esta tela.');
        $this->actingAs($this->me)->getJson('/api/v1/resources/nao-existe')->assertNotFound();
    }

    public function test_the_list_brings_rows_columns_situations_filters_and_actions(): void
    {
        User::factory()->create(['name' => 'Bruno', 'email' => 'bruno@gmail.com']);

        $response = $this->actingAs($this->me)->getJson('/api/v1/resources/pessoas')->assertOk();

        $response->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.situation', 'todas')
            ->assertJsonPath('meta.situations', [['key' => 'todas', 'label' => 'Todas', 'count' => 2], ['key' => 'empresa', 'label' => 'Da empresa', 'count' => 1]])
            ->assertJsonPath('meta.columns.0', ['key' => 'name', 'label' => 'Nome', 'kind' => 'strong', 'align' => 'left', 'sortable' => true])
            ->assertJsonPath('meta.filters.0', ['key' => 'cadastro', 'label' => 'Cadastro', 'type' => 'date_range'])
            ->assertJsonPath('meta.filters.1.source', 'people')
            ->assertJsonCount(2, 'meta.filters')
            ->assertJsonPath('meta.exportable', true);
        $this->assertSame(['novo:standalone', 'excluir:bulk', 'renomear:bulk'], array_map(fn ($a) => $a['key'].':'.$a['scope'], $response->json('meta.actions')));
        $this->assertSame(['name', 'email', 'created_at'], array_slice(array_keys($response->json('data.0')), 1));
    }

    public function test_search_situation_filters_and_order_narrow_the_list(): void
    {
        User::factory()->create(['name' => 'Ana Lima', 'email' => 'ana@empresa.com', 'created_at' => '2026-03-05 09:00:00']);
        User::factory()->create(['name' => 'Carlos', 'email' => 'carlos@gmail.com', 'created_at' => '2026-03-20 09:00:00']);

        $names = fn (string $query) => array_column($this->actingAs($this->me)->getJson('/api/v1/resources/pessoas?'.$query)->assertOk()->json('data'), 'name');

        $this->assertSame(['Ana Lima'], $names('busca=lima'));
        $this->assertSame(['Ana Lima', 'Eu Mesma'], $names('situacao=empresa&ordem=name'));
        $this->assertSame(['Eu Mesma', 'Ana Lima'], $names('situacao=empresa&ordem=-name'));
        $this->assertSame(['Carlos', 'Ana Lima'], $names('cadastro_de=2026-03-01&cadastro_ate=2026-03-31'));
        $this->assertSame(['Carlos'], $names('dominio=gmail.com'));
        $this->actingAs($this->me)->getJson('/api/v1/resources/pessoas?ordem=email')->assertUnprocessable();
        $this->actingAs($this->me)->getJson('/api/v1/resources/pessoas?situacao=inventada')->assertUnprocessable();
    }

    public function test_the_detail_offers_edit_with_the_current_values_and_delete_only_where_allowed(): void
    {
        $protected = User::factory()->create(['name' => 'Fixa', 'email' => 'protegido@empresa.com']);

        $detail = $this->actingAs($this->me)->getJson('/api/v1/resources/pessoas/'.$this->me->id)->assertOk();
        $detail->assertJsonPath('data.title', 'Eu Mesma')->assertJsonPath('data.sections.0.items.0.copy', true);
        $edit = collect($detail->json('data.actions'))->firstWhere('key', 'editar');
        $this->assertSame(['name' => 'Eu Mesma', 'email' => 'eu@empresa.com', 'manager_id' => null, 'manager_domain' => null], $edit['values']);
        $this->assertContains('excluir', array_column($detail->json('data.actions'), 'key'));

        $keys = array_column($this->actingAs($this->me)->getJson('/api/v1/resources/pessoas/'.$protected->id)->json('data.actions'), 'key');
        $this->assertNotContains('excluir', $keys);
    }

    public function test_new_validates_on_the_server_and_opens_the_created_record(): void
    {
        $this->actingAs($this->me)->postJson('/api/v1/resources/pessoas/actions/novo', ['name' => '', 'email' => 'x'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'email']);

        $response = $this->actingAs($this->me)->postJson('/api/v1/resources/pessoas/actions/novo', ['name' => 'Nova', 'email' => 'nova@empresa.com'])->assertOk();

        $created = User::query()->where('email', 'nova@empresa.com')->firstOrFail();
        $response->assertJsonPath('data', ['message' => 'Salvo.', 'tone' => 'success', 'open' => '/pessoas?abrir='.$created->id]);
    }

    public function test_select2_values_must_exist_and_respect_the_field_they_depend_on(): void
    {
        $gmail = User::factory()->create(['name' => 'Gmail', 'email' => 'g@gmail.com']);
        $payload = ['name' => 'Nova', 'email' => 'nova@empresa.com', 'manager_domain' => 'empresa.com'];

        $this->actingAs($this->me)->postJson('/api/v1/resources/pessoas/actions/novo', [...$payload, 'manager_id' => $gmail->id])
            ->assertUnprocessable()->assertJsonPath('errors.manager_id.0', 'Escolha responsável da lista.');
        $this->actingAs($this->me)->postJson('/api/v1/resources/pessoas/actions/novo', [...$payload, 'manager_id' => $this->me->id])->assertOk();
    }

    public function test_edit_and_bulk_delete_with_the_records_that_cannot_go(): void
    {
        $other = User::factory()->create(['name' => 'Outra', 'email' => 'outra@empresa.com']);
        $protected = User::factory()->create(['name' => 'Fixa', 'email' => 'protegido@empresa.com']);

        $this->actingAs($this->me)->postJson('/api/v1/resources/pessoas/actions/editar', ['ids' => [$other->id], 'name' => 'Outra Nome', 'email' => 'outra@empresa.com'])
            ->assertOk()->assertJsonPath('data.message', 'Salvo.');
        $this->assertSame('Outra Nome', $other->fresh()?->name);

        $this->actingAs($this->me)->postJson('/api/v1/resources/pessoas/actions/excluir', ['ids' => [$other->id, $protected->id]])
            ->assertUnprocessable()->assertJsonPath('message', 'Esta ação não vale para algumas das marcadas (nº '.$protected->id.'). Desmarque-as e tente de novo.');

        $this->actingAs($this->me)->postJson('/api/v1/resources/pessoas/actions/excluir', ['ids' => [$other->id]])->assertOk()->assertJsonPath('data.message', 'Excluído.');
        $this->assertModelMissing($other);
    }

    public function test_without_the_manage_permission_there_is_no_new_edit_or_delete(): void
    {
        $this->granted = ['people.view'];

        $actions = array_column($this->actingAs($this->me)->getJson('/api/v1/resources/pessoas')->json('meta.actions'), 'key');
        $this->assertSame(['renomear'], $actions);
        $this->actingAs($this->me)->postJson('/api/v1/resources/pessoas/actions/novo', ['name' => 'X', 'email' => 'x@x.com'])->assertForbidden();
    }

    public function test_a_domain_refusal_becomes_a_readable_message_and_nothing_changes(): void
    {
        $this->actingAs($this->me)->postJson('/api/v1/resources/pessoas/actions/renomear', ['ids' => [$this->me->id], 'name' => 'proibido'])
            ->assertUnprocessable()->assertJsonPath('message', 'Esse nome não pode.');
        $this->assertSame('Eu Mesma', $this->me->fresh()?->name);
    }

    public function test_export_brings_exactly_the_filtered_list(): void
    {
        User::factory()->create(['name' => 'Bruno', 'email' => 'bruno@gmail.com']);

        $csv = $this->actingAs($this->me)->get('/api/v1/resources/pessoas/export?formato=csv&situacao=empresa')->assertOk();
        $content = $csv->streamedContent();
        $this->assertStringStartsWith("\u{FEFF}Nome;E-mail;Cadastro\n", $content);
        $this->assertStringContainsString('"Eu Mesma";eu@empresa.com;10/01/2026', $content);
        $this->assertStringNotContainsString('Bruno', $content);

        $xlsx = $this->actingAs($this->me)->get('/api/v1/resources/pessoas/export')->assertOk();
        $this->assertStringStartsWith('PK', $xlsx->streamedContent());
        $this->assertStringContainsString('attachment; filename=pessoas-', (string) $xlsx->headers->get('content-disposition'));
    }

    public function test_options_search_with_limit_and_total_and_resolve_the_chosen(): void
    {
        User::factory()->count(12)->sequence(fn ($s) => ['name' => 'Pessoa '.str_pad((string) $s->index, 2, '0', STR_PAD_LEFT), 'email' => 'p'.$s->index.'@empresa.com'])->create();
        $gmail = User::factory()->create(['name' => 'Pessoa Gmail', 'email' => 'x@gmail.com']);

        $page = $this->actingAs($this->me)->getJson('/api/v1/options/people?q=pessoa')->assertOk();
        $page->assertJsonPath('total', 13)->assertJsonCount(10, 'items')->assertJsonPath('items.0.label', 'Pessoa 00');

        $this->actingAs($this->me)->getJson('/api/v1/options/people?q=pessoa&domains[]=gmail.com')->assertJsonPath('total', 1)->assertJsonPath('items.0.hint', 'x@gmail.com');
        $this->actingAs($this->me)->getJson('/api/v1/options/people?ids[]='.$gmail->id.'&ids[]='.$this->me->id.'&domains[]=empresa.com')
            ->assertJsonPath('items', [['value' => $this->me->id, 'label' => 'Eu Mesma', 'hint' => 'eu@empresa.com']]);
        $this->actingAs($this->me)->getJson('/api/v1/options/people?limit=51')->assertUnprocessable();
        $this->actingAs($this->me)->getJson('/api/v1/options/nao-existe')->assertNotFound();
    }
}
