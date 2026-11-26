# Padrões: como fazer

Receitas curtas, com os arquivos a mexer na ordem. Vale para manutenção com ou sem agente de IA. Se uma receita não
funcionar como está escrita, corrija a receita no mesmo PR.

## Regras gerais
- Tudo roda em Docker. Use `make <comando>`, nunca PHP/Composer/Node no host. `make help` lista os comandos.
- Código e nomes em inglês. Textos de tela, mensagens de erro, documentação e commits em português.
- Toda regra nova tem teste. A API testa contra MySQL real (`make test-api`).
- Nada que pareça senha ou chave escrito no repositório, nem em teste: gere na hora (`Str::password(16)`). O GitGuardian
  do GitHub acusa até senha de teste.
- Antes de abrir um PR: `make lint` e `make test`.
- Branch de trabalho → PR para a `homolog` → PR da `homolog` para a `main`.

## Subir o ambiente
1. `make setup`: só na primeira vez (imagens, dependências, `.env`, chave, migrations).
2. `make up`: sobe o NPM local, a API, o Horizon, o agendador, os fronts, MySQL, Redis e Mailpit, e cadastra os endereços.
3. Abrir http://demo-base.localhost (equipe), http://portal.demo-base.localhost e http://mail.demo-base.localhost.

## Entrar pela primeira vez no ambiente
1. `make admin-create EMAIL=voce@empresa.com`. O link de primeiro acesso aparece no terminal e chega em
   http://mail.demo-base.localhost (vale 24 horas).
2. Abra o link, escolha a senha e pronto.
Esqueceu a senha? Na tela de entrar: "Esqueci a senha ou quero entrar sem senha". O link chega no Mailpit.

## Dar acesso a alguém da equipe
1. Administração → Usuários → **Novo**: nome, e-mail, perfil e página inicial (a foto é opcional).
2. A pessoa recebe o link de primeiro acesso (vale 24 horas) e escolhe a senha. Perdeu o e-mail? **Reenviar acesso**.
3. Tirar o acesso: **Desativar** (na ficha ou marcando vários). Nada é apagado; dá para reativar.

## Criar uma permissão
Quase nunca é preciso fazer nada:
- **Tela de lista/cadastro:** `permission()` e `managePermission()` do Resource já entram no catálogo.
- **Ação de uma tela** com permissão própria: o `permission()` da Action entra sozinho.
- **Rota de um módulo:** declare na própria rota:
  `Route::get('relatorios', ...)->permission('reports.view', 'Relatórios', 'Ver relatórios');`
  (isso já aplica o `can:`).
- **Algo sem rota nem tela** (um item de menu externo): uma linha em `config/permissions.php`.

Depois, `make migrate` (ou `make artisan c="permissions:sync"`) e a permissão aparece em Administração → Perfis.
Rota com login sem permissão faz o `PermissionsTest` falhar. Se ela deve ser só "estar logado", ponha o nome dela na
lista `ONLY_LOGGED_IN` do teste.

## Criar um super administrador
`make superadmin NAME="Equipe Técnica" EMAIL=tecnico@empresa.com`. A pessoa recebe o link de primeiro acesso (24 horas),
escolhe a senha e, a partir do bloco 7, configura o MFA, que é obrigatório. Pela tela, só um super administrador marca
outro.

## Alguém perdeu o celular do MFA
1. Se ainda tem um dos códigos de recuperação: ele entra com o código no lugar do número do aplicativo.
2. Se não tem: um super administrador abre a ficha da pessoa em Administração → Usuários → **Zerar MFA**. Ela sai de
   todos os aparelhos e, ao entrar, configura de novo (se for obrigatória para ela).

## Auditar um model
1. `use Audited;` no model (`App\Domain\Shared\Audit\Audited`). Criar, alterar e apagar passam a ser gravados, com o
   antes → depois.
2. Opcional, no model:
   - `protected array $auditIgnored = ['views'];` para colunas que mudam sozinhas;
   - `protected array $auditRelations = ['city_id' => City::class];` para gravar o nome, não o número;
   - `auditLabel(): string` para o nome do registro (padrão: `name`, `title`, `email`...).
3. Em `config/audit.php`: o tipo em `types` (ex.: `'contact' => 'Contato'`) e os campos em `fields`.
4. Pronto: a ficha da tela Resource ganha o **Histórico** para o super administrador.

Algo com sentido próprio (aprovou, enviou, baixou): na Action,
`app(AuditLogger::class)->record('contact.approved', $contact, metadata: ['motivo' => ...]);` e o rótulo em
`config/audit.php` (`actions`). Nunca ponha senha, token ou documento inteiro em `metadata`.

## Proteger uma tela do app
- Toda rota do app exige login, exceto as marcadas com `meta: { public: true }` em `apps/web/src/router.ts`.
- Exigir uma permissão: `meta: { permission: 'contacts.view' }` na rota. Quem não tem vai para o Início. A API barra de novo:
  a tela só esconde.
- Mostrar ou esconder um botão: `useSessionStore().can('contacts.manage')`.
- Tela só do super administrador: `permission: 'system.panel'` (nem o Administrador passa).

## Mandar um e-mail
1. Uma classe em `app/Domain/<Modulo>/Mail/` que estende `Mailable` e **implementa `ShouldQueue`**.
2. O texto em `resources/views/mail/<nome>.blade.php`, com `@extends('mail.layout')` (logo, cartão, rodapé).
3. Enviar sempre com `Mail::to($email)->queue(new ...)`. Nunca `send()`: o `MailIsQueuedTest` falha.
4. No teste: `Mail::fake()` e `Mail::assertQueued(...)`.

## Criar um endereço novo no dev (ex.: um terceiro front)
1. Serviço no `compose.yaml`, na rede `public` com um nome único (`aliases: [demo-base-<nome>]`).
2. Uma linha em `infra/proxy-hosts.json` (endereço → nome:porta).
3. `make proxy`.

## Criar um módulo (domínio) na API
Todo assunto do negócio é um módulo: `Contacts`, `Billing`, `Inventory`... (nome em inglês, no plural do que ele cuida).
1. `make module n=Contacts`. Ele cria:
   - `app/Domain/Contacts/` com `ContactsModule.php` e as pastas `Actions`, `Models`, `Enums`, `Data`, `Events`, `Ports`, `Listeners`, `Exceptions`;
   - `database/migrations/contacts/`;
   - `routes/modules/contacts.php` (já em `/api/v1`, sem registrar em lugar nenhum);
   - `tests/Feature/Contacts/`;
   - a linha em `config/modules.php`.
2. Escreva na primeira linha do `ContactsModule.php` do que o módulo é dono.
3. Tabelas: `make artisan c="make:migration create_contacts_table --path=database/migrations/contacts"`.
4. Models em `app/Domain/Contacts/Models`.

## Criar uma regra de negócio
A regra mora numa **Action do domínio**: uma classe, um caso de uso. Quem chama (tela, controller, comando, job) não decide nada.
```php
// app/Domain/Contacts/Actions/ArchiveContact.php
final class ArchiveContact
{
    public function __invoke(User $by, Contact $contact): void
    {
        if ($contact->hasOpenInvoices()) {
            throw new DomainException('Este contato tem faturas em aberto. Quite ou cancele antes de arquivar.');
        }
        $contact->update(['archived_at' => now(), 'archived_by' => $by->id]);
        event(new ContactArchived($contact->id));
    }
}
```
- A recusa é `DomainException`, com a mensagem pronta para a pessoa ler. A tela mostra como está.
- Teste em `tests/Feature/Contacts/ArchiveContactTest.php`: o caminho feliz **e** cada recusa.
- Precisa de algo de outro módulo? Use só o que ele oferece em `Ports` (interface) ou ouça os `Events` dele. Nunca os
  Models ou Actions do outro: o `ModuleBoundaryTest` falha.

## Criar uma tela de lista/cadastro (Resource)
Uma classe PHP e uma linha em cada app. Nada de Vue. **O exemplo vivo é o Contatos** (ADR-026): copie e troque.
1. **O domínio:** `make module n=Clientes`.
   - O model com `use Audited;`.
   - A migration em `database/migrations/clientes`.
   - Uma Action com a regra. Exemplo: `app/Domain/Example/Actions/SaveContact.php`.
2. **A tela:** `app/Http/Panel/Resources/Clientes/ClientesScreen.php`. Copie `app/Http/Panel/Resources/Example/ContactsScreen.php`, que
   tem tudo:
   - colunas, pílulas, filtros (select2, lista, período), busca, ordenação;
   - ficha em seções;
   - formulário com máscara, CEP que preenche o endereço, estado → cidade dependentes, etiquetas (vários), moeda,
     data, editor, foto;
   - exclusão (lógica).
   ```php
   public function form(User $user, ?Model $record): array
   {
       return [
           Field::text('name', 'Nome')->required(),
           Field::masked('document', 'CPF ou CNPJ', 'cpf_cnpj'),
           Field::money('limit_cents', 'Limite de crédito'),
           Field::select2('state_id', 'Estado', 'states'),
           Field::select2('city_id', 'Cidade', 'cities')->dependsOn('state_id', 'states'),
       ];
   }
   public function create(User $user, array $data): Model { return app(SaveCliente::class)(null, $data); }
   ```
3. **Registrar** em `config/screens.php` (`'resources' => [...]`).
4. **No app:**
   - uma linha em `apps/web/src/screens.ts` (endereço, chave, título, permissão); a rota sai sozinha;
   - o item do menu em `apps/web/src/nav.ts`.
5. **Teste** em `tests/Feature/Clientes/ClientesTest.php`: lista, Novo, Editar, as regras e a permissão. Exemplo:
   `tests/Feature/Example/ContactsTest.php`.

Pronto: lista com pílulas, busca, filtros, ordenação, ficha com Histórico, Novo/Editar/Excluir e exportar Excel/CSV.
- Os tipos de campo e de coluna estão em `app/Http/Panel/Field.php` e `Resource::columns()`.
- Uma ação além do cadastro (ex.: Arquivar) é uma classe que estende `Action`, chama a Action do domínio e é devolvida
  em `actions()`.

## Montar um painel com números e gráficos
Copie `apps/web/src/views/example/ContactsDashboardView.vue`:
- a API devolve os números prontos (`app/Domain/Example/Actions/ContactsSummary.php`);
- a tela mostra os números com `UiStatCard` (cada um leva à lista já filtrada) e os gráficos com `UiChart` (linha,
  barras, rosca).

## Tirar o exemplo Contatos
`make remove-example` (pede para digitar "sim").
- **O que sai:** o módulo, a tela, o painel, os testes, a migration e as linhas marcadas com `[exemplo]` nos arquivos
  da casca.
- **Depois:** `make fresh` no dev. O CI roda a casca com e sem o exemplo, então ela sempre passa sem ele.
- **Para marcar uma linha nova do exemplo:**
  - linha solta: `// [exemplo]` no fim;
  - bloco: `// [exemplo:inicio]` ... `// [exemplo:fim]`.
  - Num `use` do PHP o Pint reordena as linhas e o comentário muda de lugar. Use o nome da classe em texto
    (`'App\Domain\Example\ExampleModule'`).

## Criar uma fonte de opções (select2)
Para escolher de uma lista grande (cidades, clientes, produtos):
1. `app/Http/Options/CitiesOptions.php` estendendo `OptionSource`. Defina:
   - `key()`;
   - `query()`, onde `params()` filtra, se depender de outro campo;
   - `search()`, `order()`;
   - `option()`: `value`, `label`, `hint`.
2. Registrar em `config/screens.php` (`'options' => [...]`).
3. Usar: num Resource com `Field::select2('city_id', 'Cidade', 'cities')`, ou numa tela Vue com
   `optionsSource('cities')` + `UiSelect2`.
A API sempre limita (10, no máximo 50) e o servidor confere, ao salvar, que o valor escolhido existe e vale para o campo de que depende.

## Pôr estado e cidade num cadastro
1. Na tabela: `$table->unsignedTinyInteger('state_id')->nullable();` e `$table->unsignedInteger('city_id')->nullable();`
   (com `foreign` para `states`/`cities`, se quiser). O número é o código do IBGE.
2. No Resource:
   `Field::select2('state_id', 'Estado', 'states')` e `Field::select2('city_id', 'Cidade', 'cities')->dependsOn('state_id', 'states')`
   (o segundo parâmetro é o nome do parâmetro na fonte). Com CEP no formulário: `Field::text('cep', 'CEP')->postalCode()`
   e, nos dois campos, `->address('stateId')` / `->address('cityId')`.
3. Numa tela Vue, com CEP:
   ```ts
   const states = optionsSource('states');
   const cities = optionsSource('cities');
   usePostalCode(() => form.data.cep, (a) => Object.assign(form.data, { rua: a.street, state_id: a.stateId, city_id: a.cityId }));
   ```
   ```vue
   <UiSelect2 v-model="form.data.state_id" :search="states.search" :resolve="states.resolve" />
   <UiSelect2 v-model="form.data.city_id" :search="cities.search" :resolve="cities.resolve" :params="{ states: form.data.state_id ? [form.data.state_id] : [] }" />
   ```
4. Exemplo vivo: o Catálogo (`/dev/componentes`), no Formulário.

## Dar acesso a um cliente no portal
1. Administração → **Clientes do portal** → **Novo**: nome, e-mail, telefone.
2. O cliente recebe o link e escolhe a senha no portal (http://portal.demo-base.localhost no dev).
3. Esqueceu a senha: ele mesmo pede o link na tela de entrar do portal, ou a equipe usa **Reenviar acesso**.
4. Bloquear: **Desativar**. Ele sai na hora e não entra mais. Nada é apagado.

## Ligar o "Entrar com o Google" no portal
1. No Google Cloud, crie um "ID do cliente OAuth" (aplicativo da Web). Em "URIs de redirecionamento autorizados", ponha
   `{PORTAL_URL}/api/v1/portal/auth/google/callback`.
2. No `.env` da API: `PORTAL_GOOGLE_ENABLED=true`, `GOOGLE_CLIENT_ID=...`, `GOOGLE_CLIENT_SECRET=...`.
3. O botão aparece sozinho na tela de entrar do portal. Só entra quem já é cliente (pelo e-mail da conta Google).

## Criar uma tela no portal
1. `apps/portal/src/views/PedidosView.vue` com os componentes de `@demo-base/ui`.
2. Uma rota em `apps/portal/src/router.ts` (dentro da moldura) e uma linha em `apps/portal/src/nav.ts`.
3. A API: rota com `auth:portal`, nome começando com `portal.`, debaixo do prefixo `portal` (como em
   `routes/modules/identity.php`). No controller, `$request->user()` é o `PortalUser`.

## Chamar a API num front
```ts
import { api, ApiError } from '@demo-base/api-client';

const data = await api<{ name: string }>('GET', '/system');       // GET /api/v1/system
await api('POST', '/billing/invoices', { amount_cents: 1000 });   // o XSRF é cuidado sozinho
```
No portal, `setApiBase('/api/v1/portal')` (já no `main.ts`) faz `api('GET', '/auth/me')` ir para `/api/v1/portal/auth/me`.
Erro de validação (422) vira `ApiError`: `error.errors.campo` traz as mensagens do campo e `error.message` traz a primeira.

## Usar um componente
1. Abrir o Catálogo: http://demo-base.localhost/dev/componentes (só no dev). Achar o componente e copiar o trecho.
2. Importar de `@demo-base/ui`, nunca de um arquivo solto:
   ```vue
   <script setup lang="ts">
   import { UiButton, UiCard, UiField, useForm } from '@demo-base/ui';
   </script>
   ```
A lista completa, para que serve cada um e de onde veio: `docs/02-COMPONENTES.md`.

## Montar um formulário
```vue
<script setup lang="ts">
import { api } from '@demo-base/api-client';
import { UiButton, UiField, UiFormGroup, UiMoneyInput, useForm, useToasts } from '@demo-base/ui';

const form = useForm({ name: '', document: '', limit_cents: null as number | null });
const toasts = useToasts();

async function save(): Promise<void> {
  const saved = await form.submit((data) => api('POST', '/contacts', data));
  if (saved) toasts.success('Salvo.');
}
</script>

<template>
  <form class="grid gap-4" @submit.prevent="save">
    <UiField v-model="form.data.name" label="Nome" :error="form.error('name')" required />
    <UiField v-model="form.data.document" label="CPF ou CNPJ" mask="cpf_cnpj" :error="form.error('document')" />
    <UiFormGroup v-slot="{ id, invalid }" label="Limite" :error="form.error('limit_cents')">
      <UiMoneyInput :id="id" v-model="form.data.limit_cents" :invalid="invalid" />
    </UiFormGroup>
    <p v-if="form.message" class="text-danger">{{ form.message }}</p>
    <UiButton type="submit" :loading="form.processing">Salvar</UiButton>
  </form>
</template>
```
- Quem valida é a API (422): os erros caem em cada campo sozinhos.
- **Dinheiro em centavos** (`limit_cents`) e **documento só com dígitos**: o componente já entrega assim.
- Campo que não é texto (select, moeda, editor) vai dentro de um `UiFormGroup`, para ter rótulo e erro iguais aos outros.

## Escolher de uma lista
- **Lista curta e fixa** (tipo, situação, perfil): `UiSelect` com `:options`; `multiple` para vários.
- **Lista grande ou do banco** (cidades, clientes): `UiSelect2`, que busca no servidor 10 por vez. Ele recebe `search` e
  `resolve`. No bloco 3 as duas viram uma chamada ao endpoint padrão `/api/v1/options/{fonte}`.
- **Um depende do outro** (estado → cidade): passe `:params="{ states: form.data.states }"` no segundo e
  `waiting-text` enquanto o primeiro está vazio. Ao tirar um estado, as cidades dele saem sozinhas.

## Criar um componente
Antes, confira no Catálogo se já não existe um que resolva. Dois jeitos de fazer a mesma coisa é o que deixa os projetos diferentes.
1. `packages/ui/src/components/UiNome.vue`, com um comentário de uma linha dizendo para que serve (e de onde veio, se veio de outro projeto).
2. Exportar em `packages/ui/src/index.ts`, no grupo certo. Tipos novos vão em `packages/ui/src/types.ts`.
3. Teste em `packages/ui/src/components/*.test.ts`.
4. Exemplo no Catálogo (`apps/web/src/views/dev/CatalogView.vue`) e uma linha em `docs/02-COMPONENTES.md`.
   O teste `apps/web/src/catalog.test.ts` falha se faltar um dos dois.
5. Só cores semânticas (`bg-surface`, `text-primary`, `bg-action`...). Cor concreta não existe no tema.

## Trocar as cores do projeto
Editar `packages/brand/tokens.css`. Mais nada.

## Pôr uma tela na área da plataforma (super administrador)
1. A tela (`.vue` ou Resource) num endereço que começa com `/plataforma/` e com a permissão `system.panel`.
2. O item no `PLATFORM.nav` do `apps/web/src/nav.ts`. O menu da plataforma aparece sozinho em todo `/plataforma/...`.
3. A API: rota com `can:system.panel`, ou Resource com `permission(): 'system.panel'`. Nem o Administrador passa.
4. O botão de voltar: `PLATFORM.back` no mesmo arquivo (ex.: `{ label: 'Voltar ao escritório', to: '/inicio' }`).

## Fazer e restaurar um backup
- Fazer agora: Plataforma → Backups → **Fazer backup agora**, ou `make backup`. O diário roda sozinho de madrugada.
- Baixar: Plataforma → Backups → **Baixar**. O zip tem `db-dumps/` (o banco, em gzip) e `private/` + `public/` (fotos e
  arquivos enviados).
- **Restaurar no dev:** `make restore-db F=~/Downloads/2026-11-26-02-10-00.zip`. Pede para digitar "sim" e troca o
  banco de dev pelo do backup.
- **Restaurar em produção:**
  1. Primeiro num ambiente separado: suba, restaure, entre e confira.
  2. Depois, no servidor, com o sistema em manutenção (`php artisan down`):
     `unzip -p backup.zip 'db-dumps/*.sql.gz' | gunzip | mysql -h HOST -u USUARIO -p BANCO`.
  3. Os arquivos: copie `private/` e `public/` do zip para `storage/app/`.
  4. `php artisan up`.
- Zip com senha (`BACKUP_ARCHIVE_PASSWORD`): `unzip` pede a senha.

## O app ficou em branco depois de trocar de branch
O Vite do dev guardou a versão antiga de `@demo-base/ui`. `docker compose restart web` e recarregue a página.

## Rodar um comando no Laravel
`make artisan c="route:list"` · `make composer c="require pacote"` · `make pnpm c="--filter @demo-base/web add pacote"`

---
As receitas dos próximos blocos entram aqui à medida que forem construídos: tela Resource, tela Vue, permissão, campo,
fonte de opções do select2 na API, auditoria, exportar, backup e restauração.
