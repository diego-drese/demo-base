# ADR-025 — Portal do cliente

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** construção do bloco 11. Detalha os ADR-007 (tabela e guard
próprios), ADR-009 (o que o portal traz, Google) e ADR-010 (Google só pelo `.env`).

## Quem é quem
- **Equipe:** `users`, guard `web` (rotas com `auth:sanctum`), app `apps/web`.
- **Cliente do portal:** `portal_users`, guard `portal` (rotas com `auth:portal`), app `apps/portal`.
- Um nunca passa no login do outro, e há teste para os dois lados. O e-mail da equipe não existe no portal, e o contrário.
- Os dois cumprem o contrato `App\Domain\Identity\Account`: tipo, guard, endereço do app, MFA obrigatório e senha.
  - Por isso link de acesso, senha, MFA, sessões por aparelho, "não fui eu", foto e auditoria servem aos dois.
  - `Accounts::TYPES` liga o tipo ao model e ao guard.
- **Tipo novo de pessoa** (motorista, investidor): um model que implementa `Account`, um guard em `config/auth.php` e
  uma linha em `Accounts::TYPES`.

## API: os mesmos caminhos, debaixo de `/api/v1/portal`
- `/api/v1/portal/auth/*` e `/api/v1/portal/me/*` são iguais aos da equipe, com o nome da rota começando com
  `portal.`.
- Os controllers são os mesmos. `AccountType::of($request)` diz de que lado a rota está.
- **Link de acesso:** vale só do lado dele. O link do portal aberto no app da equipe é recusado e continua valendo.
- **MFA:** opcional no portal (`PortalUser::requiresMfa()` é falso); quem liga passa pelo código a cada login.
- **Foto:**
  - o cliente vê a própria em `/api/v1/portal/me/avatar/{tamanho}`;
  - a equipe vê a dele em `/api/v1/portal-users/{id}/avatar/{tamanho}`, com a permissão `portal_users.view`.
- **Auditoria:** quem fez fica como `portal_user`, e a tela mostra "Nome (cliente do portal)".

## Front: as mesmas telas nos dois apps (`@demo-base/auth`)
- O pacote `packages/auth` traz:
  - entrar, link de acesso, código do MFA, "não fui eu", "Meu perfil";
  - o `useSessionStore`;
  - as rotas (`authRoutes()`), as regras de navegação (`installAuthGuards`) e o `<SessionEvents />`.
- **O portal muda uma linha:** `setApiBase('/api/v1/portal')` no `main.ts`. A partir daí, toda chamada vai para o lado
  do portal.
- O portal traz: moldura com menu (Início, Meu perfil), página inicial vazia, "Meu perfil".
- Tela nova do projeto = uma linha em `nav.ts` e uma rota em `router.ts`.

## Tela da equipe: Administração → Clientes do portal
- Resource `clientes-portal`, com as permissões `portal_users.view` e `portal_users.manage`.
- **Cadastrar:** nome, e-mail e telefone. Manda o link de primeiro acesso, que leva ao portal.
- **Ações:**
  - reenviar acesso;
  - encerrar sessões;
  - bloquear e desbloquear (bloquear encerra as sessões);
  - zerar o MFA.
- **Sem cadastro público e sem exclusão:** o cliente nasce aqui e é bloqueado, não apagado.

## Entrar com o Google (desligado por padrão)
- **Ligar:** `PORTAL_GOOGLE_ENABLED=true` e `GOOGLE_CLIENT_ID`/`GOOGLE_CLIENT_SECRET` (Socialite).
- **Endereço de retorno** para cadastrar no Google: `{PORTAL_URL}/api/v1/portal/auth/google/callback`.
- **Só para quem já é cliente:**
  - o cliente é achado pela conta do Google já ligada, ou pelo e-mail verificado pelo Google;
  - na primeira vez, as duas contas são ligadas, e isso fica na auditoria;
  - o Google não cria cadastro;
  - se não achar ninguém, volta para `/entrar?erro=...` com a mensagem.
- **As duas rotas ficam em `routes/web.php`:** a volta do Google é uma navegação do navegador, não uma chamada do app.
- Nunca vale para a equipe (ADR-007).

## Correções junto
- **Horas 3 h adiantadas** (do bloco 7): as datas que o MySQL preenchia sozinho (`CURRENT_TIMESTAMP`) saíam em UTC; as
  do Laravel, no horário de Brasília.
  - Agora a conexão com o MySQL usa o mesmo fuso do Laravel (`config/database.php`, `timezone`).
  - **Substituído pelo ADR-033:** o Laravel e a conexão passaram a ser sempre UTC.
  - As sessões por aparelho gravam as datas pelo Laravel.
  - Há um teste.
- **Desativar em lote não entrava na auditoria** (era um update direto no banco). Agora salva um por um.
