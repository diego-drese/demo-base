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
escolhe a senha e configura o MFA, que é obrigatório. Pela tela, só um super administrador marca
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
   - `protected array $auditRelations = ['role_id' => Role::class];` para gravar o nome, não o número (só com model
     do mesmo módulo);
   - `auditValue(string $key, mixed $value): mixed` para traduzir um valor com a ajuda de outro módulo, pela porta
     dele. Exemplo: `Contact::auditValue()` usa `Territory\Ports\PlaceNames` e o histórico mostra "Porto Alegre · RS";
   - `auditLabel(): string` para o nome do registro (padrão: `name`, `title`, `email`...).
3. Em `config/audit.php`: o tipo em `types` (ex.: `'contact' => 'Contato'`) e os campos em `fields`.
4. Pronto: a ficha da tela Resource ganha o **Histórico** para o super administrador.

Algo com sentido próprio (aprovou, enviou, baixou): na Action,
`app(AuditLogger::class)->record('contact.approved', $contact, metadata: ['motivo' => ...]);` e o rótulo em
`config/audit.php` (`actions`). Nunca ponha senha, token ou documento inteiro em `metadata`.

## Proteger uma tela do app
- Toda rota do app exige login, exceto as de `meta: { public: true }`. As de entrar vêm prontas do `@demo-base/auth`
  (`authRoutes()`), e as regras de navegação ficam em `installAuthGuards` (`packages/auth/src/routes.ts`).
- Exigir uma permissão: `meta: { permission: 'example.contacts.view' }` na rota. Quem não tem vai para o Início. A API barra de novo:
  a tela só esconde.
- Mostrar ou esconder um botão: `useSessionStore().can('example.contacts.manage')` (`useSessionStore` vem do `@demo-base/auth`).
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
2. Escreva na primeira linha do `ContactsModule.php` do que o módulo é dono, e o `label()` e a `description()` que
   aparecem em Plataforma → Módulos.
3. Tabelas: `make artisan c="make:migration create_contacts_table --path=database/migrations/contacts"`.
4. Models em `app/Domain/Contacts/Models`.
5. **O módulo nasce desligado no servidor do cliente** (ADR-037). No dev, nasce ligado. Na entrega, siga a receita
   "Liberar um módulo para o cliente".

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
1. **O domínio:** `make module n=Customers`.
   - O model com `use Audited;`.
   - A migration em `database/migrations/customers`.
   - Uma Action com a regra. Exemplo: `app/Domain/Example/Actions/SaveContact.php`.
2. **A tela:** `app/Http/Panel/Resources/Customers/CustomersScreen.php`. Copie `app/Http/Panel/Resources/Example/ContactsScreen.php`, que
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
   public function create(User $user, array $data): Model { return app(SaveCustomer::class)(null, $data); }
   ```
   - Texto longo: `Field::richtext` (editor visual, guarda HTML) ou `Field::markdown` (caixa de texto em Markdown, com a
     sintaxe explicada embaixo). Para mostrar o Markdown: `Str::markdown(...)` + `SafeHtml::clean(...)`, como em
     `Domain/Terms/TermsText`, e no front o `UiRichContent`.
3. **Registrar** em `config/screens.php` (`'resources' => [...]`).
4. **No app:**
   - uma linha em `apps/web/src/screens.ts` (endereço, chave, título, permissão); a rota sai sozinha;
   - o menu entra sozinho: ícone e grupo no Resource (`icon()`, `menuGroup()`; receita "Pôr uma tela no menu").
5. **Teste** em `tests/Feature/Customers/CustomersTest.php`: lista, Novo, Editar, as regras e a permissão. Exemplo:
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
2. Uma rota em `apps/portal/src/router.ts` (dentro da moldura) e o item no `menu()` do módulo, com `app: 'portal'`
   (receita "Pôr uma tela no menu").
3. A API: rota com `auth:portal`, nome começando com `portal.`, debaixo do prefixo `portal` (como em
   `routes/modules/identity.php`). No controller, `$request->user()` é o `PortalUser`.

## Mandar uma notificação (e criar um tipo novo)
1. Declare o tipo em `config/notifications.php`:
   ```php
   'billing.invoice_due' => ['label' => 'Fatura vencendo', 'group' => 'Financeiro', 'channels' => ['in_app', 'email', 'push'],
       'critical' => false, 'audience' => ['user']],
   ```
   - `critical: true` sai na hora; senão, e-mail e push esperam o horário comercial.
   - `audience`: `user`, `portal_user`, `superadmin`.
2. Na Action onde o fato acontece:
   ```php
   app(Notifier::class)->notify('billing.invoice_due', [$pessoa], 'Fatura 123 vence amanhã', 'R$ 150,00', '/financeiro/faturas?abrir=123');
   ```
   - A pessoa precisa implementar `Recipient`; `User` e `PortalUser` já implementam.
   - Para os super administradores: `app(People::class)->superadmins()`.
3. Pronto: aparece no sino, e a pessoa escolhe e-mail e push em "Meu perfil".
4. Teste: `Notification::query()->where('type', ...)` e `Mail::assertSent(NotificationMail::class)` (veja
   `tests/Feature/Notifications/NotificationsTest.php`).

## Ligar o push numa instalação
1. `make artisan c="notifications:vapid"` e cole as duas linhas no `apps/api/.env`. A chave privada não vai para o Git.
2. `make up` de novo. Em "Meu perfil → Notificações": **Ligar neste aparelho** (o navegador pede permissão) e **Enviar
   teste**.
3. **No celular:** abra o site e "Adicionar à tela inicial"; depois ligue o push por ele. O iPhone exige isso.
4. Precisa de HTTPS em produção; no dev, `*.localhost` vale.

## Publicar um termo e pôr o link num front
1. Plataforma → Termos e políticas → o documento → **Editar rascunho** (texto em Markdown e "o que mudou") →
   **Publicar versão**.
   - Antes de confirmar aparece quantas pessoas aceitaram a versão anterior; marque os canais do aviso.
   - Publicada, a versão não muda. Para corrigir, escreva outro rascunho e publique a versão seguinte.
2. Link no rodapé, no cadastro ou num app: `/termos/{endereço}`. A página é pública e mostra as versões anteriores.
3. **Um front novo** (ex.: um app do Windows para o cliente):
   - acrescente em `config/terms.php` → `fronts`, com a chave, o nome e o tipo de conta:
     `'cliente-windows' => ['label' => 'Cliente Windows', 'account' => 'customer']`;
   - no app: `setFront('cliente-windows')` antes de chamar a API (ou o cabeçalho `X-Front: cliente-windows`, num app que não
     usa o `@demo-base/api-client`);
   - `make terms-seed` cria o rascunho "Termos de uso (Cliente Windows)". Um texto próprio:
     `apps/api/resources/terms/termos-de-uso-cliente-windows.md`;
   - o bloqueio (`EnsureTermsAccepted`), a tela de aceitar e a página pública valem sozinhos.
4. Teste: `tests/Feature/Terms/TermsTest.php` publica pelo painel, confere o bloqueio, o aceite e o aviso.

## Escrever a ajuda de uma tela
Toda tela tem a sua; o teste barra a que não tem (ADR-032).
1. **Tela Resource:** `apps/api/resources/manual/web/telas/<chave do Resource>.md`. A rota já leva a chave
   (`screens.ts`).
2. **Tela Vue:** escolha a chave, ponha `meta: { help: 'painel-financeiro' }` na rota, a chave em `config/help.php` →
   `screens` e o `.md` em `telas/`.
3. **O texto:**
   - `# Título`, uma frase de para que serve e `## Como usar` em tópicos curtos;
   - links do sistema como caminho (`[Perfis](/administracao/perfis)`);
   - `{produto}` para o nome da instalação.
4. **Página do manual** (uma tarefa que passa por várias telas): `resources/manual/web/<página>.md` e a linha em
   `config/help.php` → `pages`.
5. **Portal:** o mesmo, em `resources/manual/portal/`.

## Pôr um dado no cache
Para o que é lido muitas vezes e muda pouco (ADR-035). Nunca para a pessoa logada nem para listas de cadastro.
1. **Um grupo** em `apps/api/config/app_cache.php`: `label`, `description` (aparecem em Plataforma → Cache) e `ttl` em
   segundos (o que "nunca muda": 86400).
2. **Ler pelo cache:**
   ```php
   use App\Support\Cache\AppCache;

   $price = AppCache::remember('precos', "tabela:{$id}", fn (): array => PriceTable::query()->find($id)?->toArray());
   ```
   Guarde **arrays e textos**, nunca models ou objetos: o cache recusa classes fora de `serializable_classes`. Para
   voltar a ter um model, use `(new Model)->newFromBuilder($array)` (veja `Role::cached`).
3. **Limpar onde o dado muda**, e só quando ele mudou:
   ```php
   protected static function booted(): void
   {
       self::saved(static fn (self $m) => $m->wasRecentlyCreated || $m->wasChanged() ? AppCache::forget('precos') : null);
       self::deleted(static fn () => AppCache::forget('precos'));
   }
   ```
   Update em massa (`query()->update()`) não dispara o `saved`: chame `AppCache::forget` na Action. Dentro de uma
   transação, a limpeza espera o commit sozinha.
4. **O que depende de quem pede** entra na chave (ex.: o menu é por app e perfil). O que é igual para todos não leva a
   pessoa na chave.
5. **Fonte do select2** igual para todos (lista fixa): `public function cacheGroup(): ?string { return 'grupo'; }`.
6. **Teste:** o dado vem do cache (nenhuma consulta na segunda vez) e muda na hora ao salvar (veja `CacheTest`).

## Liberar um módulo para o cliente
O cliente só vê o que já foi entregue (ADR-037).
- **Na tela:** Plataforma → Módulos → "Ligar". Vale na hora. Depois, dê as permissões novas nos perfis do cliente
  (Administração → Perfis).
- **Desligar** esconde tudo do módulo e não apaga nada. Ligar de novo volta como estava.
- **System e Identity** nunca desligam (`canBeDisabled()` = `false`). Faça o mesmo num módulo sem o qual o sistema não
  abre.

O que o módulo precisa declarar para sumir por inteiro quando desligado:
1. **Rotas, telas Resource, menu e permissões:** nada a fazer. Vale o que estiver em `routes/modules/<modulo>.php`,
   `app/Http/Panel/Resources/<Modulo>/`, no `menu()` e no `permissions()` do módulo.
2. **Tela Vue:** `meta: { module: 'contacts' }` na rota (o slug do módulo). Desligado, a tela é "não encontrada".
3. **Ajuda de tela Vue ou página do manual:** `'painel-de-vendas' => 'Contacts'` em `config/help.php` → `modules`.
4. **Fonte do select2:** `public function module(): ?string { return 'Contacts'; }`.
5. **Depende de outro módulo:** `public function requires(): array { return ['Notifications']; }`, pelo nome.
6. **Porta que outros módulos usam:** uma implementação que não faz nada, em `whenDisabled()`:
   `return [PriceTable::class => NoPriceTable::class];`. Quem usa a porta não precisa conferir nada.
7. **Tarefa agendada** (`routes/console.php`):
   `->when(fn () => app(ModuleSwitch::class)->enabled('Contacts'))`.
8. **No front, algo fora de uma rota** (um botão, um cartão): `session.hasModule('contacts')`.
9. **Teste:** desligue com `app(ModuleSwitch::class)->set($módulo, false)` ou pela rota, e confira que some (veja
   `ModulesTest`).

## Limpar o cache
- **Na tela:** Plataforma → Cache → "Limpar" no grupo, ou "Limpar tudo". Ninguém sai do sistema.
- **No terminal:** `make cache-clear` (todos) ou `make cache-clear g=menu`.
- **No deploy:** não precisa fazer nada; o `migrate` já limpa tudo.
- Não use `php artisan cache:clear` em produção: ele apaga também as travas, os limites de tentativa e o batimento da
  fila (o painel acusaria "fila parada").

## Mudar o convite de instalação (e o app instalado)
O sistema se instala como app (ADR-034). O que se ajusta, e onde:
- **Nome do app no aparelho, descrição e atalhos do ícone:** `apps/api/config/pwa.php`, por app (`web`, `portal`).
  Atalho: `['name' => 'Contatos', 'url' => '/cadastros/contatos']`.
- **Ícone e cores:** Administração → Aparência. Os ícones do app saem de lá sozinhos; não há arquivo para trocar.
- **De quanto em quanto tempo o convite volta:** `INVITE_DAYS` em `packages/auth/src/install.ts`.
- **Os textos do convite e do cartão:** `packages/auth/src/InstallInvite.vue` e `InstallCard.vue`.
- **Telas em que o convite não aparece:** a lista `QUIET` do `InstallInvite.vue`.
- **Um app novo** (ex.: um terceiro front):
  - a entrada em `config/pwa.php`;
  - no `index.html`, o `<link rel="manifest" href="/api/v1/brand/manifest.webmanifest?app=<chave>">` e o
    `apple-touch-icon`;
  - o `public/service-worker.js`;
  - `startInstall()` no `main.ts`;
  - o `<InstallInvite />` na moldura;
  - o `<InstallCard />` no perfil.
- **Testar a instalação no dev:** o `*.localhost` conta como endereço seguro. O Chrome mostra o ícone de instalar na
  barra de endereço.

## Datas e fusos (gravar, mostrar, filtrar)
O banco e o Laravel são UTC; a pessoa vê e digita no fuso dela (ADR-033). Passe sempre pelo `LocalTime`:
```php
use App\Support\Time\LocalTime;

$time = app(LocalTime::class);
$model->starts_at = Field::moment($data['starts_at']);   // hora digitada (local) → UTC
$time->format($model->starts_at);                        // "24/11/2026 14:30" no fuso de quem vê
$time->now()->startOfMonth()->utc();                     // "este mês" é o mês local; compare em UTC
$query->where('created_at', '>=', $time->dayStart('2026-11-24'));
```
- **Nunca grave um Carbon em fuso local.** O Eloquent não converte, só formata. Termine com `->utc()`.
- **Na API, mande o instante em UTC** (`Resource::dateTime()`, ISO). O front mostra com `formatDateTime()`, no fuso
  que veio do `/me`.
- **Data sem hora** (nascimento, vencimento): coluna `date`, `Field::date`, sem conversão nenhuma.
- **Tarefa agendada com hora marcada:** `->dailyAt('02:00')->timezone($local)` no `routes/console.php`.
- **Fuso por pessoa ou por cliente:**
  - crie uma classe que estende `LocalTime` e troca o `zone()` (ex.: o fuso do perfil da pessoa);
  - faça o bind dela no `AppServiceProvider`.
  - O `/me` já manda o fuso para o app.
- O fuso da instalação é o `APP_DISPLAY_TIMEZONE` no `.env`. Não existe `APP_TIMEZONE`: o Laravel é sempre UTC.

## Pôr uma tela no menu
O menu vem da API (ADR-031); não existe mais lista de menu no front.
1. **Tela Resource:** já entra sozinha. Ajuste no Resource:
   ```php
   public static function icon(): string { return 'truck'; }        // packages/ui/src/icons.ts
   public static function menuGroup(): string { return 'Cadastros'; } // padrão: o group()
   public static function menuOrder(): int { return 30; }            // menor vem antes
   ```
   E a linha em `apps/web/src/screens.ts`, como sempre.
2. **Tela Vue:** no módulo dono:
   ```php
   public function menu(): array
   {
       return [MenuEntry::make('/financeiro/painel', 'Painel', 'Financeiro', 'chart', 'billing.view', 10)];
   }
   ```
   E a rota em `router.ts`.
3. **Grupo novo:** ícone e ordem em `config/menu.php` → `groups`. Endereço que começa com `/plataforma` vai para o
   menu da plataforma.
4. `make migrate` (ou `make artisan c="permissions:sync"`) e recarregue a página.
5. **Ícone que não existe:** acrescente uma linha em `packages/ui/src/icons.ts` (traço em 24×24).
6. O super administrador ainda pode trocar nome, ícone, grupo, ordem ou esconder em Plataforma → Menus. A troca vale
   por cima do código.

## Criar uma permissão sem rota (ex.: atualizar o preço de um produto)
1. No módulo dono:
   ```php
   public function permissions(): array
   {
       return ['products.update_price' => ['Produtos', 'Atualizar o preço']];
   }
   ```
2. Confira onde a regra acontece: na Action, `if (! $user->can('products.update_price')) throw new DomainException(...)`.
   Na tela, a ação com `permission(): 'products.update_price'` some de quem não tem.
3. `make migrate`: a permissão aparece em Perfis. Se sair do código, fica órfã (Plataforma → Permissões → Órfãs).
4. O mesmo nome declarado de dois jeitos (outro grupo ou rótulo) para o sync, com a explicação de onde está cada um.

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
  `resolve`; `optionsSource('cities')` já entrega as duas, falando com `/api/v1/options/{fonte}` (receita "Criar uma
  fonte de opções").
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

## Trocar as cores, o nome, a logo e o ícone
- **Com o sistema no ar** (o normal): Administração → **Aparência**, como super administrador.
  1. Escolha um dos 11 temas prontos (cada cartão mostra uma amostra do claro e do escuro) e ajuste as cores, se
     quiser.
  2. Mude o nome e envie a logo e o ícone.
  3. Salvar. Vale na hora para a equipe, o portal e os e-mails. Tema ilegível (contraste baixo) é recusado.
- **O padrão do projeto** (antes da API responder, ou instalação nova): `packages/brand/tokens.css` (claro e escuro) e o
  tema padrão em `ThemeTokens::DEFAULT_PRESET` (`app/Domain/System/Appearance/ThemeTokens.php`).
- **Mais um tema pronto:** uma entrada em `ThemeTokens::PALETTES`, com as dez cores do claro e as dez do escuro na
  ordem de `PALETTE_ORDER` (fundo, cartão, elevada, borda, três textos, botão, destaque, texto do botão). **Um tema é
  uma família de cor inteira:** o fundo e os textos puxam para a cor do botão, e o destaque é da mesma família. Não
  ponha uma cor solta sobre o fundo de outro tema. O teste `AppearanceTest` confere o contraste de todos.
- **O padrão é o Ouro** (preto quente com ouro no escuro, creme com grafite no claro). Mudou o padrão? Troque junto o
  `packages/brand/tokens.css`, que tem de trazer as mesmas cores.
- **O acabamento** (`packages/brand/theme.css`) vale para qualquer tema, porque sai dos tokens: a luz da marca e a
  malha de pontos no fundo, `finish-surface` nos cartões, `finish-action` no botão principal, `finish-rail` no menu e
  `finish-current` no item em que a pessoa está. Cartão ou botão principal novo: use o `UiCard` e o `UiButton`, que
  já trazem; fora deles, acrescente a classe.
- **Cada pessoa:** Automático / Claro / Escuro em "Meu perfil". **Quem não escolheu abre no escuro** (padrão da
  coluna `theme` e `DEFAULT_THEME` em `packages/auth/src/theme.ts`; o script do `index.html` aplica antes de desenhar).
- **A marca sem logo enviada** é desenhada pelo tema (`UiBrandLogo`: quadrado na cor do botão com a inicial + o nome):
  lê-se no claro e no escuro. A logo enviada é uma imagem só para os dois temas: letras claras somem no tema claro.
- **Nos componentes,** nunca cor concreta (`bg-blue-600`): só as semânticas (`bg-action`, `text-primary`...). É o que
  faz o tema e o escuro funcionarem.

## Pôr uma tela na área da plataforma (super administrador)
1. A tela (`.vue` ou Resource) num endereço que começa com `/plataforma/` e com a permissão `system.panel`.
2. O menu entra sozinho (receita "Pôr uma tela no menu"): todo endereço que começa com `/plataforma` vai para o menu da
   plataforma, e o menu da plataforma aparece em todo `/plataforma/...`.
3. A API: rota com `can:system.panel`, ou Resource com `permission(): 'system.panel'`. Nem o Administrador passa.
4. O botão de voltar: `PLATFORM.back` no mesmo arquivo (ex.: `{ label: 'Voltar ao escritório', to: '/' }`).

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

## Um job falhou com "tipo desconhecido" (ou outra configuração velha)
O worker (Horizon) carrega o código e o `config/` quando sobe. Mudou config, Action ou Job: `docker compose restart worker
scheduler`. Depois, `make artisan c="queue:retry all"` reenvia o que falhou.

## Conferir processos zumbis (e montar uma imagem que fica rodando)
Todo container que fica rodando precisa de um init como PID 1 (ADR-036): sem ele, os zumbis se acumulam até o
`Cannot fork`.
- **Conferir num container** (dev ou produção):
  `docker exec <id> sh -c 'cat /proc/1/comm; ps -eo stat | grep -c "^Z"'`. O PID 1 deve ser `tini` e a contagem, 0 (ou
  perto de 0, sem crescer). No BusyBox (Alpine) sem `ps -eo`:
  `docker exec <id> sh -c 'grep -l "State:.*Z" /proc/[0-9]*/status | wc -l'`.
- **Imagem nova (ou a de produção do projeto):**
  1. Instale o tini: `apk add --no-cache tini` (Alpine, `/sbin/tini`) ou `apt-get install -y tini` (Debian,
     `/usr/bin/tini`).
  2. `ENTRYPOINT ["/sbin/tini", "--", "<entrypoint da imagem base>"]` (veja o de antes com
     `docker image inspect <imagem> --format '{{json .Config.Entrypoint}}'`).
  3. Declare o `CMD` no mesmo estágio: trocar o ENTRYPOINT zera o CMD herdado da imagem base.
  4. Confira: `docker image inspect <imagem> --format '{{json .Config.Entrypoint}} {{json .Config.Cmd}}'`.
- Não ponha `init: true` no compose/stack de uma imagem que já tem o tini.

## Rodar um comando no Laravel
`make artisan c="route:list"` · `make composer c="require pacote"` · `make pnpm c="--filter @demo-base/web add pacote"`

## Criar uma tela Vue (o que não cabe no Resource)
Painel, assistente, tela com gráfico: uma `.vue` escrita à mão com os componentes do `@demo-base/ui`.
1. `apps/web/src/views/<assunto>/<Nome>View.vue`. Dados pela API com `api(...)` (receita "Chamar a API num front").
   Exemplo: `views/example/ContactsDashboardView.vue`.
2. A rota em `apps/web/src/router.ts`, dentro da moldura (`children`), com `meta: { permission: '...' }`.
3. O item no `menu()` do módulo dono (receita "Pôr uma tela no menu").
4. Um teste em `apps/web/src/*.test.ts` com a API de mentira (`vi.mock('@demo-base/api-client')`).

## Criar um tipo de campo novo no Resource
1. `app/Http/Panel/Field.php`: um método estático (ex.: `Field::color()`) com o `type` e as regras de validação.
2. `packages/ui/src/resource/FieldInput.vue`: como desenhar esse `type` (com um componente `Ui*` que já existe, ou um
   novo, pela receita "Criar um componente").
3. Teste nos dois lados (`tests/Feature/Panel/ResourceTest.php` e `packages/ui/src/resource/resource.test.ts`).

## Filtrar, ordenar e limitar o que cada um vê numa tela Resource
- **Filtros na barra:**
  - `Filter::select('etiqueta', 'Etiqueta', [...], fn ($q, $v) => ...)`;
  - `Filter::select2('estado', 'Estado', 'states', fn ($q, $id) => ...)`;
  - `Filter::dateRange('cadastro', 'Cadastrado em', 'created_at')`.
- **Filtro só pela URL** (link vindo de outra tela): `Filter::hidden('contato', fn ($q, $v) => ...)`.
- **Ordenar clicando no título:** `sortable(): ['name' => 'name']`. A ordem padrão vem de `order()`.
- **Cada um vê só o que é dele:** no `query(User $user)`, ex.: `Order::query()->where('seller_id', $user->id)`. A ficha, as
  ações e o exportar passam pelo mesmo `query()`.
- **Exportar:** já vem ligado (`exportable()` devolve `false` para desligar). Sai o que está filtrado, com as colunas
  da lista.

## Criar um tipo novo de pessoa que entra no sistema (além da equipe e do cliente do portal)
1. Model em `app/Domain/Identity/Models` que implementa `App\Domain\Identity\Account` (copie `PortalUser`), com a
   tabela dele.
2. Um guard em `config/auth.php` e uma linha em `Accounts::TYPES` (`app/Domain/Identity/Accounts.php`).
3. As rotas copiando o bloco `portal` de `routes/modules/identity.php`, com outro prefixo e o nome começando com o mesmo
   prefixo. O `AccountType` precisa saber dele.
4. Um app (copie `apps/portal`) chamando `setApiBase('/api/v1/<prefixo>')`.
