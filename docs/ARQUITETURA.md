# Arquitetura

Como a casca é. Este documento vai para todo projeto que nasce do demo-base e é atualizado a cada bloco construído.
Junto com `PADROES.md` (como fazer), é tudo o que alguém precisa para manter o projeto, com ou sem agente de IA.

## Em uma frase
Uma API Laravel e dois fronts Vue que falam com ela pelo mesmo endereço. A instalação é de um cliente só.

**É um guia, não um pacote** (ao contrário do Laravel Nova):
- a API é organizada em módulos e há um front de admin pronto;
- depois pode vir um app ou um executável, porque tudo passa pela API;
- o projeto copia e adapta, e pode mexer, trocar ou tirar os módulos da base à vontade.

## Stack
| Parte | Tecnologia |
|---|---|
| API | Laravel 13, PHP 8.4, MySQL 8.4, Redis 7 |
| Filas | Horizon (container `worker`) |
| Desempenho | Pulse |
| Agendador | `schedule:work` (container `scheduler`) |
| Fronts | Vue 3 + TypeScript estrito + Tailwind 4 + Pinia + vue-router, Vite |
| Testes | PHPUnit contra MySQL real (`demo_base_testing`), Vitest |
| Estilo | Pint (PHP), `vue-tsc` (TS) |
| Ambiente | Docker + Makefile; nada instalado no host |

## Estrutura
```
apps/
  api/        Laravel: só API em /api/v1 (JSON). Sem telas, exceto Horizon e Pulse.
  web/        App da equipe (usuários da tabela users).
  portal/     Portal do cliente (tabela portal_users, guard portal, API em /api/v1/portal).
packages/
  api-client/ http.ts: a única forma de um front falar com a API.
  ui/         Componentes padrão (Ui*), usados pelos dois apps.
  auth/       Entrar, link, MFA, "não fui eu", Meu perfil e a sessão: as mesmas telas nos dois apps.
  brand/      Tema: tokens.css (as cores) e theme.css (Tailwind).
infra/docker/ Imagens de desenvolvimento (php, node) e o banco de teste.
docs/         Esta documentação.
```

## Como o front fala com a API
- O navegador abre o front (`http://demo-base.localhost`). O front encaminha `/api/*` para a API: no dev é o proxy do
  Vite; em produção, o proxy que o projeto escolher. **Front e API têm o mesmo endereço**, então não há CORS.
- Login por **sessão com cookie** (Sanctum) + cookie `XSRF-TOKEN` devolvido no cabeçalho `X-XSRF-TOKEN`. Nenhum token no
  `localStorage`. Tudo isso está no `packages/api-client/src/http.ts`; tela nenhuma chama `fetch` direto.
- Cada front tem o seu cookie (o seu domínio). Por isso a sessão da equipe e a do portal não se misturam.
- O cookie XSRF vem de `/api/sanctum/csrf-cookie` (prefixo trocado em `config/sanctum.php` para ficar dentro de `/api`).

## Entrar e sair (módulo Identity)
- **E-mail + senha**, ou **um link de uso único por e-mail** (15 minutos, uma vez só). O mesmo link serve para o primeiro
  acesso, o "esqueci a senha" e o "entrar sem senha".
- Quem foi cadastrado nasce **sem senha** e a escolhe pelo link. O primeiro Administrador vem de `make admin-create EMAIL=...`.
- Respostas iguais para senha errada, e-mail desconhecido e pessoa inativa (não revela quem existe). Login limitado a 5
  tentativas por minuto.
- **Senha:** no mínimo `PASSWORD_MIN_LENGTH` (8) caracteres. Em produção, recusa senha que já vazou na internet
  (`PASSWORD_UNCOMPROMISED`). O link de acesso vale `ACCESS_LINK_MINUTES` (15); o de primeiro acesso, 24 horas.
- Não usa o "reset de senha" padrão do Laravel: o link de acesso faz esse papel. O model é
  `App\Domain\Identity\Models\User` (não há `App\Models`). Traduções em `lang/pt_BR`.
- **Foto:** recortada em quadrado no navegador e de novo no servidor, guardada em 64 e 256 px (webp) no disco
  `AVATARS_DISK`. A equipe vê em `GET /api/v1/avatars/{id}/{tamanho}`; o cliente do portal vê a dele em
  `/api/v1/portal/me/avatar/{tamanho}`.
- Quem é desativado sai na próxima requisição. O app trata o `session_ended` e volta para Entrar.
- **Verificação em duas etapas** (TOTP, ADR-021):
  - obrigatória para super administrador, para perfil com "exige MFA" e para a pessoa marcada com "Exige verificação em
    duas etapas" na tela Usuários; opcional para os outros, em "Meu perfil";
  - sem passar pelo código, a API responde `mfa_required` ou `mfa_setup_required` e o app leva para `/verificacao`.
- **Sessões por aparelho:**
  - duram `SESSION_DAYS` (30);
  - a pessoa vê e encerra os aparelhos em "Meu perfil", e o administrador encerra as de alguém;
  - troca de senha e desativação encerram as sessões;
  - aparelho novo manda e-mail com "Não fui eu".
- **E-mail sempre pela fila** (o `MailIsQueuedTest` barra o envio direto). No dev, os e-mails aparecem em
  http://mail.demo-base.localhost.
- No app: a store `session` (`GET /auth/me`) diz quem está logado e o que pode (`session.can(...)`). Rota sem
  `meta.public` exige login: quem não está logado vai para `/entrar?voltar=...` e volta para lá depois do login.

| API | Para quê |
|---|---|
| `POST /api/v1/auth/login` | entrar com e-mail e senha |
| `POST /api/v1/auth/logout` | sair |
| `GET /api/v1/auth/me` | quem sou eu: pessoa, permissões, produto |
| `POST /api/v1/auth/access-link` | pedir o link por e-mail |
| `GET`/`POST /api/v1/auth/access/{token}` | ver de quem é o link / usar o link (com senha nova, se for o caso) |
| `POST /api/v1/auth/mfa/setup`, `confirm`, `verify`, `disable` | configurar, confirmar, informar e desligar o código |
| `GET`/`POST /api/v1/auth/not-me/{token}` | "Não fui eu": ver o acesso / encerrar (sem login) |
| `POST /api/v1/me/profile`, `PUT /api/v1/me/password` | nome e foto; trocar a senha |
| `GET`/`DELETE /api/v1/me/sessions`, `DELETE /api/v1/me/sessions/{id}` | aparelhos: listar, encerrar os outros, encerrar um |

## Exemplo Contatos (módulo Example, ADR-026)
- Um cadastro completo para copiar:
  - módulo `Example` com a regra (`SaveContact`: CPF/CNPJ válido e sem repetir, HTML limpo, foto privada);
  - a tela Resource "Contatos", com todos os tipos de campo, e o "Painel de contatos" com números e gráficos;
  - os testes.
- Estado e cidade vêm do Territory pela porta `PlaceNames` (um módulo não usa os models do outro).
- `make seed-example` cria 60 contatos no dev; `make remove-example` tira tudo. O CI testa a casca com e sem o exemplo.

## Portal do cliente (ADR-025)
- **Quem é quem:**
  - cliente: `portal_users`, guard `portal`, app `apps/portal`, API em `/api/v1/portal/*`;
  - equipe: `users`, guard `web`, `/api/v1/*`.
  - Um nunca passa no login do outro.
- **O mesmo molde de login:** link, senha, MFA (opcional no portal), sessões por aparelho, "não fui eu" e foto. Os dois
  são `Account`.
- **As telas de entrar são as mesmas** (`@demo-base/auth`); o portal só chama `setApiBase('/api/v1/portal')`.
- **A equipe cuida dos clientes** em Administração → Clientes do portal: cadastra (manda o link), bloqueia, reenvia o
  acesso, encerra sessões e zera o MFA. Não há cadastro público.
- **Google:** desligado por padrão (`PORTAL_GOOGLE_ENABLED`). Só para quem já é cliente. As duas rotas do Google ficam
  em `routes/web.php`, porque a volta do Google é uma navegação do navegador.
- **Por dentro:**
  - os dois tipos de pessoa implementam `App\Domain\Identity\Account`;
  - `Accounts::TYPES` liga o tipo ao model e ao guard;
  - nos controllers, `AccountType::of($request)` diz se a rota é da equipe ou do portal (nome começando com `portal.`).
  - **Tipo novo de pessoa** (motorista, investidor): um model que implementa `Account`, um guard em `config/auth.php`
    e uma linha em `Accounts::TYPES`.

## Usuários e perfis
- **Usuários** (Administração → Usuários) é uma tela Resource:
  - cadastrar manda o link de primeiro acesso;
  - ninguém é apagado, só desativado;
  - foto recortada pelo servidor;
  - página inicial por pessoa.
- **Perfil** = um nome + a lista de permissões que ele concede. O **Administrador** é perfil de sistema e pode tudo.
  Sempre sobra pelo menos um Administrador ativo, e ninguém tira o perfil de si mesmo.
- **Permissões** são textos `recurso.acao` (`users.view`, `users.manage`), conferidas com `$user->can(...)` na API e
  `session.can(...)` no app (que só esconde). Super administrador e Administrador recebem `["*"]`.
- **Catálogo de permissões:** ninguém cadastra à mão.
  - O `permissions:sync` lê as rotas com `->permission(...)`, as telas de `config/screens.php` e o
    `config/permissions.php`.
  - Roda sozinho no fim de toda migration. Rota ou tela nova aparece sozinha em Administração → Perfis.
  - Um teste barra rota com login que não declara permissão.
  - Permissão que sumiu do código vira órfã: some da tela de perfis, mas não é tirada dos perfis.
  - `system.*` (a plataforma) nunca entra no catálogo nem passa pelo "pode tudo" do Administrador.
- **Perfis** (Administração → Perfis): permissões em grupos, "exige MFA". O Administrador não se edita nem se apaga;
  perfil em uso não se apaga.
- **Super administrador** (`make superadmin`):
  - passa em tudo;
  - só ele vê a área da plataforma (`system.panel`: Saúde, Backups, Auditoria, Horizon e Pulse);
  - só ele cria outro;
  - MFA obrigatório.
  - O perfil Administrador é do cliente: cuida de usuários e perfis, mas não vê a plataforma.

## Área da plataforma (módulo System, ADR-024/027)
- **Uma área com menu próprio**, como no seadv2:
  - no menu do sistema, só o atalho **Plataforma** no rodapé, e só para super administrador;
  - em `/plataforma/...` o menu troca inteiro e ganha no topo o botão **Voltar para o sistema**;
  - o texto e o destino do botão ficam em `PLATFORM.back`, no `apps/web/src/nav.ts`. Cada projeto ajusta (Prospek:
    "Voltar para a empresa"; seadv2: "Voltar ao escritório").
- **As telas da plataforma:**
  - **Saúde**: banco, Redis, fila, tarefas com erro, agendador, disco e backup, com OK / Atenção / Problema; as
    informações da instalação; os atalhos para o Horizon e o Pulse.
  - **Backups**: lista, baixar e fazer agora.
  - **Auditoria**.
- **Backup** (`spatie/laravel-backup`): banco + arquivos enviados (`storage/app/private` e `public`).
  - **Quando:** todo dia pelo agendador. 02:00 limpa, 02:10 gera, 06:00 confere. `BACKUP_ENABLED=false` desliga.
  - **Para onde:** o disco `BACKUP_DISK`.
    - No dev, `backups` (`storage/app/private/backups`).
    - Em produção, um disco fora do servidor (S3, com o pacote `league/flysystem-aws-s3-v3`).
  - **Quanto guarda:** todos por 7 dias, um por dia por 16 dias, um por semana por 8 semanas, um por mês por 4 meses,
    um por ano por 2 anos. Limite de `BACKUP_MAX_STORAGE_MB`.
  - **Senha:** `BACKUP_ARCHIVE_PASSWORD` cifra o zip.
  - **Aviso:** só falha manda e-mail, para `BACKUP_NOTIFICATION_EMAIL`.
  - **Conexão com o banco:** o dump usa o cliente MariaDB da imagem. Com uma CA de verdade em produção,
    `DB_DUMP_VERIFY_SSL=true`.
- **Os sinais da fila e do agendador** também vão para o Redis (`heartbeat:worker`, `heartbeat:scheduler`): a Saúde lê
  dali, mesmo com a API em outro servidor.

| API (todas com `can:system.panel`) | Para quê |
|---|---|
| `GET /api/v1/system/status` | verificações, informações da instalação, atalhos |
| `GET /api/v1/system/backups` | a lista de backups |
| `POST /api/v1/system/backups` | fazer agora (vai para a fila; no máximo 3 a cada 10 minutos) |
| `GET /api/v1/system/backups/download?disco=&arquivo=` | baixar um backup que está na lista |
| `GET`/`PUT /api/v1/system/appearance`, `POST`/`DELETE /api/v1/system/appearance/{logo\|icon}` | a aparência (ADR-028) |

## Notificações e push (módulo Notifications, ADR-029)
- **O sino** (no topo do menu) mostra as não lidas, consultando a API a cada 30 s. A tela **Notificações** traz as não
  lidas e todas, marcar como lida e abrir o que a notificação aponta. Vale para a equipe e para o portal.
- **Canais:** no sistema (sempre), e-mail e push.
  - Cada tipo vem com os canais padrão.
  - Cada pessoa liga e desliga o e-mail e o push, por tipo, em "Meu perfil", e liga o push no aparelho.
  - Há o botão "Enviar teste".
- **Horário comercial:** e-mail e push do que não é crítico esperam o horário (`NOTIFICATIONS_BUSINESS_*`; padrão:
  segunda a sexta, das 8h às 18h). O crítico sai na hora.
- **Mandar:** `app(Notifier::class)->notify('tipo', $pessoas, 'Título', 'Texto', '/endereco')`. O tipo fica declarado
  em `config/notifications.php`.
- **Entrega:** pela fila e pelo agendador a cada minuto, então chega até com a fila parada. Três tentativas. As lidas
  são apagadas depois de 90 dias.
- **Push:** Web Push com as chaves VAPID (`notifications:vapid`), atrás da porta `PushSender`. Um app nativo liga outro
  adaptador.
- **Prontas:**
  - aparelho novo (com "Não fui eu");
  - sessões encerradas pelo administrador;
  - para os super administradores: backup falhou, fila parou, tarefa falhou.

| API (equipe em `/api/v1/me/notifications`, portal em `/api/v1/portal/me/notifications`) | Para quê |
|---|---|
| `GET /` (`?filtro=nao-lidas\|todas`), `GET unread` | a lista; o número do sino |
| `POST {id}/read`, `POST read-all` | marcar como lida |
| `GET`/`PUT preferences` | e-mail e push por tipo; se o push está disponível e a chave pública |
| `POST`/`DELETE push` | ligar e desligar o push neste aparelho |
| `POST test` | notificação de teste |

## Menus, ícones e permissões (ADR-031)
- **O menu vem da API** (`GET /me/menu`, `GET /portal/me/menu`), com ícones e já filtrado pelo que a pessoa pode ver.
  Um app futuro usa o mesmo.
- **Declarado no código:**
  - tela Resource: `icon()`, `menuGroup()`, `menuLabel()`, `menuOrder()`;
  - tela Vue: o `menu()` do módulo (`MenuEntry::make(...)`);
  - o resto, e o ícone e a ordem de cada grupo: `config/menu.php`.
  - Endereço que começa com `/plataforma` vai para o menu da plataforma.
- **Editável** pelo super administrador em Plataforma → **Menus** (nome, ícone, grupo, ordem, escondido) e
  **Permissões** (rótulo e grupo em Perfis; apagar de vez as órfãs).
  - A troca fica por cima do código, e o sync continua atualizando o padrão. "Voltar ao padrão do código" desfaz.
  - A coluna **Origem** diz de onde cada item vem no código ("Rota example.home-charts", "Tela Usuários", "Módulo
    Products", "config/permissions.php"), e dá para filtrar por ela.
  - Ícone é do **menu** (Plataforma → Menus), não da permissão. Todos os ícones: `packages/ui/src/icons.ts` e o
    Catálogo de componentes (só no dev).
- **Permissão sem rota** (ex.: atualizar o preço): no `permissions()` do módulo dono. O código confere com
  `$user->can(...)`.
- **Único:** permissão declarada de dois jeitos ou endereço de menu repetido para o `permissions:sync`; um teste barra
  nome de rota repetido e duas telas no mesmo endereço.
- **Ícones:** `packages/ui/src/icons.ts` (`UiIcon`). Ícone novo é uma linha lá. No computador, o menu recolhe e fica só
  com os ícones.

## Cache (ADR-035)
- **Sempre no Redis** (banco 1), nunca em arquivo nem no banco. O sistema não sobe com outro store.
- **O cache da aplicação** fica em grupos (`config/app_cache.php`, `App\Support\Cache\AppCache`):
  - perfis (as permissões de cada perfil, conferidas a cada requisição), menus, catálogo de permissões;
  - aparência, termos em vigor, ajuda, estados e cidades;
  - o número do sino e os painéis.
- **Cada grupo se limpa sozinho** quando o dado muda (o model ou a Action avisa, depois do commit). Todo `migrate`
  (deploy) limpa tudo.
- **Limpar na mão:** Plataforma → Cache (super administrador, fica na auditoria) ou `make cache-clear [g=grupo]`.
  Limpar troca a versão do grupo: sessões e fila não são tocadas.
- **A pessoa logada não fica em cache:** desativar alguém ou trocar o perfil vale na hora.

## Instalar como app (PWA, ADR-034)
- **O manifesto e os ícones vêm da API**, com a aparência da instalação:
  - `GET /api/v1/brand/manifest.webmanifest?app=web|portal` e `GET /api/v1/brand/app-icon/<tipo>.png`;
  - os ícones são PNG leves, gerados uma vez por versão;
  - o nome do app e os atalhos do ícone ficam em `config/pwa.php`.
- **O service worker** (`public/service-worker.js`) é registrado ao abrir o app (`startInstall()`). Ele cuida do push
  e da tela "Sem conexão". Não guarda nada no aparelho.
- **O convite** (`InstallInvite`, na moldura) aparece no rodapé com o que o aparelho pode fazer: Instalar, os passos do
  iPhone ou "Ativar avisos". "Agora não" esconde por 7 dias neste navegador.
- **Meu perfil → "App no celular e no computador"** (`InstallCard`): se está instalado e como instalar.
- **No iPhone, o push só funciona com o app instalado.**

## Datas e fusos (ADR-033)
- **O banco e o Laravel são sempre UTC**, fixos no código (`config/app.php`, a conexão do MySQL em `+00:00`). O
  `TimezoneTest` barra a troca.
- **O fuso de quem usa** é o `APP_DISPLAY_TIMEZONE` (padrão `America/Sao_Paulo`). Toda conversão passa por
  `App\Support\Time\LocalTime`:
  - o que se digita é hora local e vira UTC ao gravar (`Field::moment()`);
  - o que se mostra (tela, CSV, e-mail) sai no fuso local;
  - o filtro "de 24/11 a 24/11" é o dia local.
- **A API manda em UTC;** o `/auth/me` manda `locale.timezone`, e o app mostra nesse fuso.
- **Fuso por pessoa ou por cliente:** o projeto troca só o `LocalTime::zone()`.
- **Data sem hora** (`date`) não tem fuso.
- **O agendador** roda em UTC, e o que tem hora marcada é na hora local (`->timezone(...)`).

## Ajuda de cada tela e central de ajuda (ADR-032)
- **Toda tela tem o "?"** ao lado do título: para que serve e como usar. A **central de ajuda** fica em `/ajuda`, com o
  manual (item "Ajuda" no menu). O portal tem a sua.
- **Textos em Markdown**, em `apps/api/resources/manual/<web|portal>/`: `telas/<chave>.md` (a chave do Resource ou o
  `meta.help` da rota) e as páginas do manual (lista em `config/help.php`). `{produto}` vira o nome da instalação.
- **Os testes barram tela sem ajuda** (API: o `.md`; front: o `meta.help` da rota).

## Termos e políticas (módulo Terms, ADR-030)
- **Plataforma → Termos e políticas** (super administrador):
  - cada documento tem nome, endereço público, para qual front vale e se o aceite é obrigatório ou informativo;
  - **os fronts ficam em `config/terms.php`** (hoje Equipe e Portal, mais "Todos"). Cada app se identifica pelo
    cabeçalho `X-Front` (`setFront()` do `@demo-base/api-client`);
  - rascunhos de exemplo (modelos do prospek) pelo `make terms-seed`, um "Termos de uso" por front e uma "Política de
    privacidade" para Todos;
  - o texto fica nas versões, **em Markdown**: o rascunho se edita; **publicar congela** e vale na hora;
  - a API entrega o HTML com formatação mínima (títulos, negrito, itálico, listas, citação) e o Markdown original.
- **Nova versão = novo aceite:** sem aceitar um termo obrigatório, a API recusa (403 `terms_pending`) e o app leva
  para `/termos/aceitar`. "Não aceito" faz sair.
- **Aviso:** antes de publicar, a tela mostra quantas pessoas aceitaram uma versão anterior e deixa escolher e-mail e
  push (o sino sempre vai). O aviso sai pela fila, em lotes de 200 (tipo `terms.updated`).
- **Prova:** quem, qual versão, quando, IP e aparelho, na tela **Aceites** (com exportar). Nada se apaga.
- **Página pública** sem login: `/termos/{endereço}` e `/termos/{endereço}/versao/{n}`, nos dois apps.

| API (portal: os mesmos caminhos debaixo de `/api/v1/portal`) | Para quê |
|---|---|
| `GET terms`, `GET terms/{endereço}`, `GET terms/{endereço}/{n}` | público: os documentos do front, a versão em vigor e as anteriores |
| `GET me/terms` | o que a pessoa logada ainda precisa aceitar, com o texto |
| `POST me/terms/{versão}/accept` | aceitar (guarda IP e aparelho) |

## Estados e cidades (módulo Territory, ADR-023)
- Tabelas `states` e `cities`. **O id é o código do IBGE** (RS = 43, Porto Alegre = 4314902); o CEP já traz esse
  código.
- Carga pela migration, do arquivo `database/data/ibge-municipios.json`, sem internet. `php artisan ibge:sync` atualiza
  pela API do IBGE.
- Fontes do select2: `states` e `cities` (dependente de `states`, busca sem acento).

## Auditoria (ADR-022)
- Quem fez o quê, quando, de onde, antes → depois. Só o super administrador vê: **Plataforma → Auditoria** e o
  **Histórico** na ficha de cada registro auditado.
- Entram: acessos (entrar, tentativa recusada, sair, senha, MFA, sessões), mudanças nos models com `use Audited`
  (usuário, perfil, cliente do portal, contato) e exportações. Senha, segredos e tokens nunca.
- Gravação: `App\Domain\Shared\Audit` (`AuditLogger`, trait `Audited`). Leitura: módulo `Audit`. Rótulos em
  `config/audit.php`.
- Só inclusão; o `model:prune` diário apaga o que passar de `AUDIT_RETENTION_DAYS` (365).

| API | Para quê |
|---|---|
| `GET /api/v1/resources/auditoria` | a lista (Resource), com filtros `pessoa`, `acao`, `periodo_de/ate`, `tipo` + `registro` |
| `GET /api/v1/audit/history/{tipo}/{id}` | o histórico de um registro (50 mais recentes) |

## API: construída por domínios
Toda regra de negócio mora num **módulo de domínio** (`app/Domain/<Modulo>`). HTTP, telas, comandos e jobs só recebem,
validam o formato e **chamam o domínio**. É o padrão do rodaro e do seadv2.

```
apps/api/app/
  Domain/<Modulo>/
    <Modulo>Module.php  a classe do módulo, listada em config/modules.php
    Actions/            uma classe por caso de uso (CreateContact). AQUI fica a regra.
    Models/  Enums/  Data/  Exceptions/
    Events/             o que aconteceu (público)
    Ports/              interfaces que o módulo oferece aos outros (público)
    Listeners/          reações a eventos de qualquer módulo
  Http/Controllers/Api/V1/<Modulo>/   controllers finos
  Http/Panel/Resources/<Modulo>/      telas de lista/cadastro (descrevem e chamam as Actions)
  Http/Options/                       fontes do select2
  Infrastructure/<Provedor>/          adaptadores de serviços externos
database/migrations/<modulo>/         as tabelas do módulo
routes/modules/<modulo>.php           as rotas do módulo, em /api/v1
tests/{Feature,Unit}/<Modulo>/        os testes do módulo
```

As regras:
1. **Regra de negócio só nas Actions do domínio.** Controller, tela, comando e job só chamam.
2. **Um módulo só usa de outro os `Ports` e os `Events`**, nunca os Models ou as Actions do outro.
3. **O domínio não conhece HTTP nem provedores** (`App\Http`, `App\Infrastructure`). Ele fala com o provedor por uma
   interface em `Ports`, e o `<Modulo>Module::bindings()` liga ao adaptador.
4. **Recusa é `DomainException`** com a mensagem para a pessoa; a tela mostra como está (422).
5. **Cada módulo é dono das suas tabelas.**

O teste `tests/Unit/Architecture/ModuleBoundaryTest.php` barra as regras 2 e 3. Módulo novo: `make module n=Nome`.

### Ligar e desligar módulos (ADR-037)
O cliente só vê o que já foi entregue. O super administrador liga e desliga cada módulo em **Plataforma → Módulos**,
na hora, sem deploy.
- **O módulo declara:**
  - `label()` e `description()`: o que a tela mostra;
  - `canBeDisabled()`: System e Identity dizem que não;
  - `enabledByDefault()`: módulo novo nasce desligado, os da casca nascem ligados; no dev e nos testes, todos ligados;
  - `requires()`: de quem depende, pelo nome;
  - `whenDisabled()`: as portas que não fazem nada, para quem usa o módulo desligado.
- **Desligado, o módulo some e os dados ficam:**
  - rotas 404 (middleware `module:<Nome>`);
  - as telas Resource da pasta do módulo, o menu e as permissões (colunas `module`, gravadas pelo `permissions:sync`);
  - a ajuda;
  - os ouvintes;
  - no front, as rotas com `meta.module` e o sino (`/auth/me` manda os `modules` ligados).
- **Quem responde:** `App\Support\Modules\ModuleSwitch` (tabela `module_states`, cache `modulos`). Quem liga e desliga
  é a Action `SetModuleEnabled`, com as regras de dependência e a auditoria.

Outras convenções da API:
- `declare(strict_types=1)` em todo arquivo de `app/`.
- Rotas que não são de domínio (as telas genéricas) ficam em `routes/api.php`, também em `/api/v1`.

## Telas de lista e cadastro (padrão Resource)
A maioria das telas é **uma classe PHP**: `app/Http/Panel/Resources/<Modulo>/<Tela>.php`, registrada em
`config/screens.php`. Ela declara:
- as colunas, as pílulas de situação, os filtros, a busca, a ordem e a ficha;
- o formulário: `form()` + `create()` + `update()` ligam os botões Novo e Editar;
- a exclusão: `deletable()` + `delete()` liga o Excluir; `editable()` esconde o Editar de um registro;
- os filtros: `Filter::select`, `Filter::select2` (fonte do select2), `Filter::dateRange` (`{chave}_de`/`{chave}_ate`)
  e `Filter::hidden` (só pela URL, ex.: um link vindo de outra tela);
- quem vê o quê: `query($user)` pode restringir as linhas pela pessoa.

O front tem uma tela só (`ResourceScreen`, do `@demo-base/ui`) que desenha qualquer uma. Tudo o que filtra fica na URL
(F5 e link compartilhado mantêm a tela), e o **Exportar** (Excel/CSV) traz exatamente o que está filtrado.
- O arquivo sai na hora, 500 linhas por vez, sem fila.
- O CSV vem com BOM e `;`, para abrir certo no Excel.
- Exportar fica na auditoria.

| API | Para quê |
|---|---|
| `GET /api/v1/resources/{tela}` | lista: linhas, colunas, pílulas com contagem, filtros, ações |
| `GET /api/v1/resources/{tela}/{id}` | ficha: seções e ações do registro |
| `POST /api/v1/resources/{tela}/actions/{acao}` | roda uma ação (Novo, Editar, Excluir ou da tela) |
| `GET /api/v1/resources/{tela}/export?formato=xlsx\|csv` | exportar, com os mesmos filtros da lista |
| `GET /api/v1/options/{fonte}?q=&limit=10` e `?ids[]=` | opções do select2 (no máximo 50 por vez) |

Telas que não cabem no molde (painel, perfil, gráficos) são `.vue` escritas à mão com os componentes padrão.
Formulário em etapas (Wizard) não está na casca; o rodaro tem pronto.
- Erros sempre em JSON em `/api/*`. Validação devolve 422 com `errors` por campo, que o `http.ts` transforma em `ApiError`.
- `/up` só responde 200 com MySQL e Redis acessíveis.
- **O cache só desserializa as classes listadas** em `config/cache.php` (`serializable_classes`: o Laravel 13 bloqueia
  todas por padrão). Hoje são só as do Pulse: `Collection`, `stdClass` e as datas. Guardar no cache um objeto de outra
  classe? Acrescente-a ali, ou ela volta "incompleta".
- Horizon (`/horizon`) e Pulse (`/pulse`) ficam fechados fora do ambiente local. Abrem só para o super administrador
  (`system.panel`, ADR-019).

## Visual
- A paleta padrão do Tailwind está desligada. Só existem cores semânticas: `bg-page`, `bg-surface`, `text-primary`,
  `text-secondary`, `border-default`, `bg-action text-on-action`, `text-danger`...
- **Aparência (ADR-028):**
  - Administração → Aparência, só para o super administrador: nome, 11 temas prontos (claro + escuro; o padrão é o Ouro), cores
    ajustáveis com contraste conferido, logo e ícone.
  - Vale na hora para os dois apps e os e-mails (`GET /api/v1/brand` e `/api/v1/brand/tokens.css`, públicos; o
    `loadBrand()` aplica).
  - O `packages/brand/tokens.css` é o padrão até a API responder.
- **Claro / escuro / automático** por pessoa: no botão do rodapé do menu, ao lado do "Sair" (alterna a cada clique,
  como no rodaro), ou em "Meu perfil" (`PUT /me/preferences`). Fica na pessoa e no navegador;
  o `index.html` aplica antes de desenhar.

## Ambiente de desenvolvimento
Sem portas por projeto. O **NPM local** (Nginx Proxy Manager, o mesmo da produção) é o único na porta 80 e encaminha
pelo nome. `*.localhost` resolve sozinho, sem mexer no `/etc/hosts`.

| Endereço | O quê |
|---|---|
| http://demo-base.localhost | App da equipe. `/api`, `/up`, `/horizon` e `/pulse` seguem para a API |
| http://portal.demo-base.localhost | Portal do cliente |
| http://mail.demo-base.localhost | Mailpit (e-mails do dev) |
| http://localhost:81 | Painel do NPM local (login em `~/.config/npm-local/credentials.env`, gerado no primeiro `make up`) |
| 127.0.0.1:33360 | MySQL, para o PhpStorm (`demo_base` / `secret`). É a única porta publicada |

Como funciona:
- O NPM local fica em `infra/npm-local/compose.yaml`. É um só para todos os projetos (nome e volumes fixos).
- Os endereços do projeto estão em `infra/proxy-hosts.json`. O `make proxy` cadastra pela API do NPM, e o `make up` já faz isso.
- Na rede `public` (a do NPM) só entram os Vites e o Mailpit, com nomes únicos (`demo-base-web`...). API, MySQL e Redis
  ficam na rede interna do projeto.
- Os containers PHP (api, worker, scheduler) usam a mesma imagem. O healthcheck do worker e do agendador confere um
  arquivo de batimento que eles tocam a cada minuto.

## Containers: init como PID 1 (ADR-036)
- **Todo container que fica rodando tem o `tini` como PID 1**, instalado na imagem (`infra/docker/php` e
  `infra/docker/node`): `ENTRYPOINT ["/sbin/tini", "--", "<entrypoint da imagem base>"]` e o CMD declarado de novo no
  mesmo estágio (trocar o ENTRYPOINT zera o CMD herdado).
- Por quê: o PHP e o Node não recolhem processos órfãos. Cada órfão (um `runInBackground` do agendador, um `&` num
  comando, um processo morto por tempo) vira zumbi; eles se acumulam até o container não conseguir criar processo
  (`Cannot fork`) e toda tarefa falhar. Foi o que aconteceu no Prospek: 9.251 zumbis em duas semanas.
- Vale também para a imagem de produção de cada projeto. Como conferir: receita "Conferir processos zumbis".

## Branches e CI
- Branch de trabalho → PR para a `homolog` → PR da `homolog` para a `main`.
- O CI roda em todo PR e push nessas duas: Pint e testes da API com MySQL real; typecheck, testes e build dos fronts.
- Não gera imagens. Como publicar em produção, cada projeto decide.

## Fora da casca (cada projeto acrescenta se precisar)
Multi-empresa/revenda, cadastro público da equipe, token para app desktop/mobile, WhatsApp, imagens de produção.
