# Diário

## 2026-11-26 — Início e rodada 01

- Objetivo: base comum para parar de reescrever a gestão inicial (usuários, perfis, permissões, MFA, foto, vários fronts)
  em seadv2, allux, prospek e rodaro. Levantamento em `docs/00-PROPOSTA.md`. O seadv2 (`Domain/Identity` + `apps/web`) é a fonte principal.
- Rodada 01 avaliada, decisões em ADR-001 a ADR-006:
  - monorepo pnpm com o nome `demo-base`;
  - multi-empresa;
  - vários fronts separados, com o superadmin em `apps/admin`, sem Nova;
  - cookie no navegador e token no app nativo;
  - foto em disco configurável;
  - e-mail + senha, link por e-mail e cadastro público.
- A rodada 01 abriu sete pontos (OD-01 a OD-07), que estão na rodada 02.

**Próximo passo:** Diego responde a rodada 02. Depois: montar o esqueleto do monorepo (Docker, Makefile, `apps/api`,
`packages/api-client`) e extrair o `Identity` do seadv2.

## 2026-11-26 — Rodada 02

- Decisões em ADR-007 e ADR-008:
  - três apps: `web` (equipe), `admin` (superadmin) e `portal` (cliente da empresa);
  - `users` é só para quem opera o sistema; o cliente fica em tabela e guard próprios (`portal_users`, guard `portal`);
    nada de login social para `users`;
  - cada front encaminha `/api` pelo próprio Caddy;
  - acesso de suporte do superadmin, com motivo, prazo e auditoria;
  - senha com mínimo de 8 e bloqueio de senha vazada, configurável;
  - MySQL 8.4 portável;
  - repositório no GitHub como template.
- A pergunta 3 (cadastro público) ficou sem resposta e voltou na rodada 03, junto com três dúvidas do portal: como achar
  a empresa do cliente, login social e o que o portal traz pronto.
- Repositório criado: `diego-drese/demo-base` (privado, template), branches `main` e `homolog`, só com a documentação.

**Próximo passo:** Diego responde a rodada 03. Enquanto isso, o esqueleto (Docker, Makefile, `apps/api`, identidade da
equipe, `packages/api-client`) não depende dela e pode começar.

## 2026-11-26 — Rodada 03: virou casca

- Diego: "só quero literalmente uma casca para começar", com a referência do `oka6/admin` do sulradio (lido, sem alterar).
- ADR-009: escopo enxuto em `docs/01-ESCOPO-V1.md`, em 8 blocos, na ordem de construção:
  1. esqueleto;
  2. entrar e sair;
  3. usuários;
  4. perfis e permissões;
  5. meu perfil;
  6. portal;
  7. admin opcional;
  8. login social do portal.
- Ficou para quando um projeto precisar: cadastro público da equipe, acesso de suporte, token nativo e auditoria completa.
- Portal: a empresa é descoberta pelo domínio; Google fica desligado por padrão; o cliente nasce pela tela da equipe.
- Rodada 04 com 3 pontos: confirmar o corte, catálogo de permissões (rotas como no oka6 ou enum como no seadv2) e empresa única.

**Próximo passo:** rodada 04. O bloco 1 (esqueleto) e o bloco 2 (entrar e sair) não dependem dela.

## 2026-11-26 — Rodada 04

- ADR-010:
  - **sem multi-empresa** ("isso é regra de negócio, vem depois") e sem `apps/admin`; ficam `apps/web` e `apps/portal`.
    O Administrador é um perfil de sistema, como o root do oka6.
  - **A auditoria volta** para a v1: login, mudanças com antes/depois, trait `Audited`, tela e histórico na ficha.
  - **Permissões vindas das rotas**, como no oka6 (`->permission(...)` + `permissions:sync`).
- Pedido novo: componentes padrão (múltipla busca, editor, moeda...), para os projetos terem o mesmo padrão e serem
  mantidos sem IA. Inventário em `docs/02-COMPONENTES.md`: seadv2, prospek e rodaro já compartilham os `Ui*`; escolhida a
  versão mais completa de cada um.
- Achado: o rodaro tem um "Nova próprio" (`app/Http/Panel/Resource.php` + `ResourceScreen.vue`, mais de 70 telas). É
  candidato a padrão de tela.
- Escopo reescrito em 9 blocos (`docs/01-ESCOPO-V1.md`). Rodada 05: padrão de tela, módulo de exemplo, componentes que
  faltam e manual de padrões.

**Próximo passo:** rodada 05. Os blocos 1 (esqueleto) e 3 (entrar e sair) não dependem dela.

## 2026-11-26 — Rodada 05: escopo fechado

- ADR-011: listas e cadastros com o Resource do rodaro (sem o que é de negócio dele); telas especiais em Vue à mão.
- ADR-012:
  - `UiSelect2`: busca no servidor limitada a 10, múltipla e dependente (estados → cidades);
  - estados e cidades do IBGE, por arquivo no repositório + `ibge:sync`;
  - Chart.js (nenhum projeto tinha biblioteca de gráfico), `UiDateRange`, exportar CSV/XLSX;
  - Horizon e Pulse por permissão, backup diário com tela;
  - exemplo "Contatos" removível (`make remove-example`);
  - `docs/PADROES.md` escrito junto com cada bloco.
- Diego: "com isso teremos uma casca para iniciar". Escopo da v1 em 12 blocos, sem decisões em aberto.

**Próximo passo:** construir o bloco 1 (esqueleto) numa branch de trabalho, com PR para a `homolog`.

## 2026-11-26 — Bloco 1 (esqueleto) e ADR-013

- Feito:
  - Docker de desenvolvimento a partir do allux/seadv2: api, worker (Horizon), scheduler, mysql 8.4, redis, mailpit, node.
    Portas da faixa 6: 8060, 8061, 8062, 8068, 33360, 63360.
  - Laravel 13 em `apps/api`: Sanctum, Horizon e Pulse (fechados fora do local; gates por permissão), rotas por módulo em
    `routes/modules/*.php`, `/up` com MySQL e Redis, batimentos para os healthchecks. O cookie XSRF fica em
    `/api/sanctum/csrf-cookie`.
  - Workspace pnpm: `packages/api-client` (o `http.ts`), `packages/ui` (UiButton, UiCard, UiSpinner),
    `packages/brand` (tokens + theme), `apps/web` e `apps/portal`, com uma tela provisória que conversa com a API.
  - CI só de testes.
- Conferido: 5 testes da API (MySQL real), 9 do JS, typecheck, build. Todos os containers saudáveis. O app em :8061 fala
  com a API pelo proxy; o cookie XSRF chega.
- Diego, no meio do bloco:
  - sem imagens no Docker Hub;
  - instruções para o próximo agente;
  - perguntas e histórico não vão para os projetos novos;
  - um documento para o ChatGPT.

  Viraram o ADR-013, com:
  - `ARQUITETURA.md` e `PADROES.md` (a documentação viva, que vai para os projetos);
  - `NOVO-PROJETO.md`, `CHATGPT.md`;
  - `make new-project` (testado numa cópia: nomes, acentos e portas trocados; sem histórico) e `make docs-bundle`.

**Próximo passo:** bloco 2 (componentes e Catálogo).

## 2026-11-26 — NPM local (ADR-014)

- Diego: usar um NPM local na porta 80 em vez de uma porta por serviço, "já vemos como funciona em produção".
- Feito:
  - `infra/npm-local/compose.yaml`: um NPM só para todos os projetos (o mesmo `jc21/nginx-proxy-manager:2.15.1` da produção);
  - `infra/proxy-hosts.json` + `make proxy`, que cadastra pela API do NPM (chamado pelo `make up`);
  - Vites viraram serviços (`web`, `portal`), com HMR pela porta 80;
  - só o MySQL publica porta (127.0.0.1);
  - `make new-project` sem faixa de portas (só o slug; MySQL numa porta livre).
- Conferido:
  - os nove endereços respondem pela porta 80;
  - websocket do Vite `101`;
  - IPv6 respondendo (o macOS resolve `*.localhost` para `::1`), por isso o Safari funciona sem `/etc/hosts`;
  - projeto de teste gerado com `loja-joao.localhost`.

**Próximo passo:** bloco 2 (componentes e Catálogo).

## 2026-11-26 — Bloco 2 (componentes e Catálogo)

- O PR #1 entrou na `homolog` por squash merge (sem a senha antiga no histórico). O bloco 2 está na branch `bloco-2`.
- `@demo-base/ui` com os componentes dos quatro projetos (versão mais completa de cada) e os novos:
  - `UiSelect2`: busca no servidor, 10 por vez, dependente;
  - `UiChart` (Chart.js), `UiDateRange`;
  - `UiField` com máscara (CPF, CNPJ, telefone, CEP) e aviso de documento inválido;
  - `UiMoneyInput` em centavos, `UiAppShell` com menu por permissão.
  - Regras: tudo começa com `Ui`; só cores semânticas; dinheiro em centavos; documentos só com dígitos.
- Ficaram de fora, de propósito: `UiMultiSelect` e `UiPicker` (o `UiSelect`/`UiSelect2` fazem o mesmo) e o componente
  próprio de data (o `UiField type="date"` resolve). Foto com recorte, histórico e exportar chegam com a API.
- Catálogo em `/dev/componentes` (só no dev). Teste `catalog.test.ts`: todo componente exportado precisa de exemplo no
  Catálogo e de linha no `02-COMPONENTES.md`.
- Conferido:
  - 36 testes no `ui`, 108 no front todo, typecheck limpo;
  - no Chrome: máscara + aviso de CPF, CEP pelo ViaCEP, select2 dependente (tirar SC tirou Florianópolis), tabela,
    painel lateral com Esc, gráficos com as cores do tema, sem erro no console.

**Próximo passo:** bloco 3 (Resource: o padrão de lista/cadastro na API, fontes de opções e exportar).

## 2026-11-26 — Bloco 3 (Resource) e domínios

- O PR #2 entrou na `homolog` por squash merge. O bloco 3 está na branch `bloco-3`.
- **Resource** (ADR-015): o do rodaro, com acréscimos:
  - Novo/Editar/Excluir prontos (`form()`, `deletable()`);
  - filtros visíveis (select, select2, período), colunas ordenáveis;
  - campos `select2` dependente (o servidor confere a fonte e a dependência), máscara, moeda em centavos e CEP;
  - fontes de opções (`/api/v1/options/{fonte}`, no máximo 50);
  - exportar CSV/XLSX em fluxo, com os mesmos filtros da lista.
  - Ficaram de fora o escopo por unidade do rodaro e o Wizard.
- **Diego, no meio do bloco:** "na API, vamos usar domínios, separar todas as regras… além de uma casca é o modo de
  construir". Virou o ADR-016:
  - `app/Domain/<Modulo>` com Actions/Models/Events/Ports;
  - `Module` + `ModulesServiceProvider` + `config/modules.php`;
  - `make module n=Nome`;
  - `ModuleBoundaryTest`, que barra um módulo usar internos de outro e o domínio usar HTTP/Infrastructure;
  - primeiro módulo: `System`.
  - Vem do seadv2, sem schema por módulo, sem outbox e sem `office_id`.
- Front: `ResourceScreen`, `RecordDetail`, `ActionForm`, `FieldInput` e `optionsSource` em `@demo-base/ui`;
  `apps/web/src/screens.ts` gera as rotas.
- Conferido: 21 testes da API, o que inclui as telas de teste "Pessoas" (lista, filtros, ordem, ficha, Novo com validação,
  select2 dependente, Editar, Excluir em lote com bloqueio, recusa do domínio, exportar) e os de arquitetura; 5 testes da
  tela genérica no front.
- Receitas novas no `PADROES.md`: criar um módulo, criar uma regra de negócio, criar uma tela de cadastro, criar uma fonte
  de opções.
- Ainda não dá para ver uma tela Resource no navegador: elas pedem login, que chega no bloco 4. A primeira tela de
  verdade é Usuários, no bloco 5.

**Próximo passo:** bloco 4 (entrar e sair), que leva o `User` para `Domain/Identity`.

## 2026-11-26 — Bloco 4 (entrar e sair)

- O PR #3 entrou na `homolog` por squash merge. O bloco 4 está na branch `bloco-4`.
- **API** (ADR-017, no modelo do seadv2):
  - módulo `Identity`, para onde o `User` foi (`App\Models` deixou de existir);
  - login com senha;
  - link de uso único para primeiro acesso, esqueci a senha e entrar sem senha (só o hash no banco, 15 min, consumo atômico);
  - regra de senha configurável;
  - respostas que não revelam quem existe; limites de tentativa;
  - desativado sai na próxima requisição;
  - `make admin-create` com link de 24 h;
  - e-mail pela fila, com `MailIsQueuedTest`;
  - traduções `lang/pt_BR` do seadv2.
- **Front:**
  - store `session`;
  - telas Entrar (senha ou pedir link) e Acesso (`/acesso/:token`);
  - `AppLayout` com o `UiAppShell` e o `nav.ts`;
  - guarda de rotas (`meta.public`, `meta.permission`, `?voltar=`);
  - sessão encerrada volta para Entrar.
  - O Catálogo agora fica dentro da moldura.
- Conferido:
  - 36 testes da API; 6 testes do login no front (117 no total);
  - no Chrome, pelo NPM local:
    - `make admin-create`, o e-mail passando pela fila do Horizon e chegando no Mailpit;
    - o link aberto, senha curta recusada em português, senha válida e entrada;
    - F5 mantendo a sessão, Sair, o mesmo link recusado na segunda vez;
    - entrar com senha voltando para a página pedida.
  - Sem erro no console.

**Próximo passo:** bloco 5 (Usuários, como tela Resource).

## 2026-11-26 — Bloco 5 (Usuários)

- O PR #4 entrou na `homolog` por squash merge (sem as senhas de teste no histórico). O bloco 5 está na branch `bloco-5`.
- **Usuários** como tela Resource (ADR-018):
  - pílulas, filtros, busca, ordem;
  - Novo (manda o link de primeiro acesso), Editar, Reenviar acesso, Desativar/Reativar (na ficha e em lote);
  - foto recortada no servidor (64/256 webp);
  - página inicial por pessoa.
  - As regras estão nas Actions de `Domain/Identity`: e-mail único, ninguém se desativa nem tira de si o Administrador,
    sempre um Administrador ativo.
- **Trazido do bloco 6:** a tabela `roles`, o Administrador (pode tudo, via `Gate::before`) e o `users.role_id`.
  `make admin-create` dá o perfil; `/auth/me` devolve o perfil e as permissões (`*` para o Administrador).
- **Front:** a sessão sabe a foto, o perfil e a página inicial (o login leva para ela); o menu tem "Administração → Usuários"
  só para quem pode.
- Conferido:
  - 44 testes da API; 71 do app web;
  - no Chrome:
    - lista com pílulas e filtros;
    - Novo com perfil, página inicial e foto → ficha com a foto quadrada e "Aguardando 1º acesso" → e-mail no Mailpit;
    - tentar se desativar mostra a recusa do domínio;
    - sem erro no console.

**Próximo passo:** bloco 6 (Perfis e permissões: a tela, o catálogo vindo das rotas e das telas, checkboxes agrupados).
- Diego, no fim do bloco 5: super administrador (flag que passa em tudo, criado por comando, MFA obrigatório desde o
  primeiro acesso, só ele vê o painel do sistema e cria outro super admin). Virou o ADR-019, distribuído nos blocos 6, 7,
  8 e 10. Em aberto: o painel fica dentro do `apps/web` ou num app separado (OD-17).

## 2026-11-26 — Bloco 6 (perfis, permissões e super administrador)

- Diego escolheu a opção a da OD-17: o painel do super admin é uma área "Sistema" no `apps/web`. PR #5 com squash merge.
- **Catálogo de permissões** (ADR-020):
  - `permissions:sync` lê as rotas (`->permission(...)`), as telas e o `config/permissions.php`;
  - roda sozinho no fim de toda migration;
  - permissão sumida fica órfã;
  - `PermissionsTest` barra rota com login sem permissão.
- **Perfis:**
  - tela Resource, permissões em grupos (`UiCheckboxGroups`, componente novo com Catálogo e doc), "exige MFA";
  - regras no domínio: nome único, só permissões do catálogo, Administrador intocável, perfil em uso não se apaga;
  - o Resource ganhou `editable()`.
- **Super administrador:**
  - `is_superadmin`, `make superadmin`;
  - passa em tudo; habilidade `system.panel` (Horizon, Pulse) só para ele, nem o Administrador;
  - campo na tela de Usuários só para super admin; só ele cria ou tira outro, e ninguém tira de si.
- Corrigido no caminho:
  - o "pode tudo" do Administrador valia também para `viewHorizon`; agora só vale para nomes de permissão;
  - excluir em lote um registro bloqueado dava 403 genérico; agora dá a mensagem de quais não podem.
- Conferido:
  - 56 testes da API, 122 do front;
  - no Chrome:
    - Perfis no menu, o Administrador como "Perfil de sistema";
    - perfil novo com o grupo "meio marcado" e a ficha com o que ele concede;
    - sem erro no console;
  - `make migrate` sincronizou o catálogo sozinho.

**Próximo passo:** bloco 7 (Meu perfil: foto com recorte, senha, MFA, que é obrigatório para super admin e para perfil
que exige, e sessões por dispositivo).

## 2026-11-26 — Bloco 7 (Meu perfil, MFA e sessões por aparelho)

- O PR #6 entrou na `homolog` por squash merge. O bloco 7 está na branch `bloco-7`.
- **MFA** (ADR-021, base: seadv2):
  - TOTP com o segredo cifrado e 8 códigos de recuperação só em hash;
  - obrigatório para super admin e perfil que exige;
  - `EnsureMfaCompleted` (`mfa_required` / `mfa_setup_required`) e a tela `/verificacao`;
  - "Zerar MFA" só para super admin.
- **Sessões por aparelho:**
  - `device_sessions` + cookie do aparelho; `EnforceDeviceSession`;
  - duração única `SESSION_DAYS` (30), mais simples que o seadv2;
  - encerrar um ou os outros em "Meu perfil", "Encerrar sessões" do administrador;
  - troca de senha e desativação encerram;
  - e-mail de aparelho novo com "Não fui eu" (avisa super admins e Administradores).
- **Meu perfil:** nome e foto com recorte (`UiAvatarUpload`, componente novo), senha, MFA, aparelhos.
- Conferido:
  - 64 testes da API (os de MFA e sessões passaram de primeira); 128 do front;
  - no Chrome, o super admin:
    - abriu o link de primeiro acesso, definiu a senha e caiu direto na configuração obrigatória do MFA;
    - leu o QR (o código foi calculado como o celular faz) e recebeu os 8 códigos de recuperação;
    - em "Meu perfil": MFA "obrigatória", o aparelho atual, a foto recortada e salva;
    - saiu e entrou com a senha, e o código foi pedido antes de qualquer tela.
  - Sem erro no console.

**Próximo passo:** bloco 8 (auditoria, dentro do painel do super administrador).

## 2026-11-26 — Bloco 8 (Auditoria)

- O PR #7 entrou na `homolog` por squash merge. O bloco 8 está na branch `bloco-8`.
- **Auditoria** (ADR-022, base: seadv2, simplificada):
  - tabela `audit_events`, só inclusão, `model:prune` diário (`AUDIT_RETENTION_DAYS`, 365);
  - `AuditLogger` + trait `Audited` em `app/Domain/Shared/Audit`; módulo `Audit` para a leitura; rótulos em `config/audit.php`;
  - usuário e perfil auditados (perfil mostra as permissões que saíram e entraram);
  - acessos: entrar, tentativa recusada, sair (Action `LogOut` nova), senha, MFA, sessões, "não fui eu";
  - exportar lista vira evento.
- **Telas (só super administrador):**
  - Sistema → Auditoria (Resource): pílulas, filtros, ficha com antes → depois;
  - Histórico na ficha dos registros auditados (`UiAuditHistory`, componente novo).
  - O front trata `system.*` como só do super admin, como a API. Fonte de opções `users` nova.
- **Corrigido do bloco 7:** um login novo não pedia o código do MFA quando o navegador já tinha passado por ele numa
  sessão anterior. Achei na conferência no Chrome; agora o login limpa a marca, e há um teste.
- O `migrate:fresh` no dev apagou as contas de teste. Recriei o admin e o super admin.
- Conferido:
  - 72 testes da API e 134 do front;
  - no Chrome, o super admin entrou com senha + código, criou e alterou um perfil, viu o Histórico na ficha, abriu a
    Auditoria filtrada, as pílulas e a ficha de um login;
  - sem erro no console.

**Próximo passo:** bloco 9 (estados e cidades do IBGE, fontes `states` e `cities`).

## 2026-11-26 — Bloco 9 (Estados e cidades)

- O PR #8 entrou na `homolog` por squash merge. O bloco 9 está na branch `bloco-9`.
- **Módulo Territory** (ADR-023):
  - `states` e `cities` com **o código do IBGE como id**: o CEP já preenche estado e cidade, sem consulta extra;
  - carga pela migration, do arquivo `database/data/ibge-municipios.json` (27 estados, 5.571 municípios, baixado da
    API do IBGE em 2026-11-26);
  - `ibge:sync` atualiza pela API, pelo código, sem apagar; recusa resposta quebrada. Com `--arquivo`, relê o arquivo.
    Porta `IbgeSource` com dois adaptadores (`Infrastructure/Ibge`).
  - Fontes `states` (nome ou sigla) e `cities` (dependente, busca sem acento).
- **Front:**
  - `usePostalCode` entrega `stateId`/`cityId`; o `address()` do Resource aceita os dois;
  - o Catálogo usa as fontes de verdade e tem estado e cidade no formulário com CEP.
- **Corrigido:** o `UiSelect2` mostrava o número quando o valor vinha do código (CEP). Agora busca o nome. Há um teste.
- O Vite do dev ficou com cache velho depois da troca de branch (tela em branco). Resolveu com `docker compose restart web`.
- Conferido:
  - 78 testes da API e 135 do front;
  - no Chrome: o CEP 88010-000 preencheu a rua, Santa Catarina e Florianópolis; "sao jose" no select2 dependente
    trouxe São José (SC) e os de RS, com "mostrando 5 de 11".

**Próximo passo:** bloco 10 (painel do sistema para o super admin: saúde, Horizon, Pulse, backups, informações).

## 2026-11-26 — Bloco 10 (Painel do sistema)

- O PR #9 entrou na `homolog` por squash merge. O bloco 10 está na branch `bloco-10`.
- **Painel do sistema** (ADR-024), menu Sistema, só para super administrador:
  - **Saúde:**
    - 7 verificações com OK / Atenção / Problema: banco, Redis, fila, tarefas com erro, agendador, disco, backup;
    - as informações da instalação;
    - atalhos para o Horizon e o Pulse.
  - **Backups:** lista, baixar (só da lista, auditado) e fazer agora (fila, auditado).
- **Backup** (`spatie/laravel-backup`, base: rodaro):
  - diário (limpar 02:00, gerar 02:10, conferir 06:00);
  - banco + arquivos enviados, no disco `BACKUP_DISK`, com retenção e senha opcional; só falha manda e-mail.
  - O `mariadb-dump` da imagem recusava o certificado do MySQL: a conexão segue cifrada sem conferir quem assinou
    (`DB_DUMP_VERIFY_SSL`).
- Os sinais do worker e do agendador também vão para o Redis, para a API ler.
- `make backup` e `make restore-db F=...` (só no dev, pede confirmação). Receitas em `docs/PADROES.md`: restaurar e
  "app em branco depois de trocar de branch" (o Vite guarda o `@demo-base/ui` antigo).
- Conferido:
  - 82 testes da API e 137 do front;
  - no Chrome: Saúde com tudo OK, "Fazer backup agora" gerou o zip pela fila em segundos, baixar devolveu o zip
    (94 kB), Horizon e Pulse abriram (200).

**Próximo passo:** bloco 11 (portal do cliente: `portal_users`, login, perfil, tela "Clientes do portal", Google desligado).

## 2026-11-26 — Bloco 11 (Portal do cliente)

- O PR #10 entrou na `homolog` por squash merge. O bloco 11 está na branch `bloco-11`.
- **Portal** (ADR-025):
  - `portal_users` + guard `portal` + API em `/api/v1/portal/*`, com os mesmos caminhos e controllers da equipe;
  - contrato `Account` (User e PortalUser): link, senha, MFA (opcional no portal), sessões, "não fui eu", foto e
    auditoria servem aos dois;
  - um nunca passa no login do outro; o link de acesso só vale do lado dele.
- **Pacote novo `@demo-base/auth`:** as telas de entrar, link, MFA, "não fui eu" e "Meu perfil" saíram do `apps/web`
  e servem aos dois apps. O portal só chama `setApiBase('/api/v1/portal')` (novo no `api-client`).
- **Portal:** moldura (Início, Meu perfil), página inicial vazia, "Meu perfil".
- **Equipe:** Administração → Clientes do portal (Resource) com cadastrar (manda o link), bloquear, reenviar acesso,
  encerrar sessões, zerar MFA; permissões `portal_users.view`/`manage`.
- **Google** (Socialite): desligado por padrão; só para quem já é cliente; liga a conta pelo e-mail verificado; rotas
  em `routes/web.php`.
- **Corrigido:**
  - horas 3 h adiantadas nas sessões por aparelho (bloco 7): datas preenchidas pelo MySQL em UTC; agora a conexão usa
    o fuso do Laravel. Há um teste.
  - Desativar em lote não entrava na auditoria; agora salva um por um.
- Conferido:
  - 93 testes da API e 141 do front;
  - no Chrome: a equipe cadastrou "Carla Cliente"; o link do Mailpit abriu no portal; ela escolheu a senha e caiu no
    início; "Meu perfil" com o aparelho; sair e entrar com senha;
  - no mesmo navegador, a sessão do portal recebe 401 nas rotas da equipe; o app da equipe seguiu normal.

**Próximo passo:** bloco 12 (exemplo "Contatos", `make remove-example` e painel com gráficos).

## 2026-11-26 — Bloco 12 (Exemplo Contatos)

- O PR #11 entrou na `homolog` por squash merge. O bloco 12 está na branch `bloco-12`.
- **Exemplo Contatos** (ADR-026):
  - módulo `Example` (model, enum, CPF/CNPJ, `SaveContact`, `ContactsSummary`);
  - tela Resource "Contatos" com todos os tipos de campo;
  - "Painel de contatos" com `UiStatCard` e `UiChart`; `make seed-example`.
- **Porta nova `Territory\Ports\PlaceNames`** e o gancho `auditValue()` do `Audited`: o histórico mostra o nome da
  cidade, não o código.
- **`make remove-example`** + CI com e sem o exemplo.
  - Testado de verdade: depois da remoção, 93 testes da API, 136 do front, lint e build passaram.
  - Na primeira tentativa, a remoção quebrou o `config/screens.php`: o Pint tinha levado o comentário `// [exemplo]`
    para outro `use`. Agora esses registros usam o nome da classe em texto.
- Receitas novas/revistas em `docs/PADROES.md`: tela Resource (agora aponta para o Contatos), painel com gráficos,
  tirar o exemplo.
- Conferido:
  - 99 testes da API e 142 do front;
  - no Chrome: o painel com os 4 números e os 3 gráficos; Novo contato com CEP 88010-000 preencheu rua, bairro, Santa
    Catarina e Florianópolis; salvo e listado.

**Próximo passo:** bloco 13 (consolidar a documentação, `make docs-bundle` final e testar `make new-project`).

### 2026-11-26 — Ajuste: área da plataforma com menu próprio (ADR-027)
- Pedido do Diego: a área do super admin como no seadv2, separada do menu do sistema.
- **No menu do sistema:** só o atalho "Plataforma" no rodapé, para super admin.
- **Em `/plataforma/...`:** o menu da plataforma (Operação: Saúde, Backups; Segurança: Auditoria) e o botão "Voltar para
  o sistema". O texto e o destino do botão ficam no `nav.ts` de cada projeto.
- Os endereços passaram de `/sistema/...` para `/plataforma/...`.
- O `UiAppShell` ganhou `back`, `note` e `shortcuts`.
- Corrigido um teste instável (`UiConfirmButton`: conferia antes da ação assíncrona terminar).
- Conferido no Chrome: atalho → Saúde com o menu da plataforma → Auditoria → Voltar para o sistema.

## 2026-11-26 — Bloco 13 (Consolidar) — v1 da casca concluída

- O PR #12 entrou na `homolog` por squash merge. O bloco 13 está na branch `bloco-13`.
- **Revisão da documentação** contra as 27 ADRs e o código, feita por um agente separado (leitura independente):
  - `ARQUITETURA.md` ganhou o que só estava nas ADRs: regras de senha e link, onde fica a foto, órfãs e `system.*` no
    catálogo, os detalhes do backup (horários, retenção, S3, `DB_DUMP_VERIFY_SSL`), as rotas da plataforma, o
    `Account` do portal, filtros e exportar do Resource;
  - `PADROES.md`: tiradas as frases "a partir do bloco N" e os exemplos errados (`City::class` de outro módulo,
    `/inicio`, nomes de módulo em português); receitas novas: tela Vue, tipo de campo novo, filtros/ordem/quem vê o
    quê, tipo novo de pessoa;
  - `02-COMPONENTES`, `01-ESCOPO`, `CHATGPT.md`, `NOVO-PROJETO.md` e o `.env.example` (variáveis que faltavam)
    acertados.
- **`make new-project` testado de ponta a ponta** ("Casca de Teste" em `~/projects/casca-teste`):
  - `make setup`, 99 testes da API e 143 do front, `make up` e os três endereços respondendo com o nome novo.
  - Depois tudo foi removido: containers, volumes, imagens, endereços no NPM e a pasta.
- **Corrigido no `new-project`:**
  - copiava a pasta inteira (iria junto o backup do banco de dev e as fotos); agora copia só o que está no Git;
  - as citações às ADRs da casca viram "demo-base ADR-0xx", para não confundir com as ADRs do projeto novo.
- `make proxy-remove`: tira os endereços do NPM antes de apagar um projeto.
- `make docs-bundle` final: `docs/dist/demo-base-conhecimento.md` (55 kB), para subir no projeto do ChatGPT.

**Próximo passo:** PR da `homolog` para a `main` quando o Diego quiser fechar a v1. Depois, usar a casca no primeiro
projeto novo.

## 2026-11-26 — Rodada 06 e bloco 14 (Aparência)

- O Diego perguntou se a casca tinha a gestão de tema do seadv2 e do rodaro. Não tinha: só o `tokens.css` fixo. Abri a
  rodada 06; respostas no ADR-028.
- **Aparência:** Administração → Aparência, só para super administrador.
  - 10 temas prontos (claro + escuro), todos conferidos no contraste por teste;
  - cores ajustáveis com prévia ao vivo e contraste conferido pela API;
  - nome, logo e ícone (redesenhados pelo GD);
  - vale na hora nos dois apps (`loadBrand()` + `/api/v1/brand/tokens.css`) e nos e-mails (porta `Branding`; a
    moldura lê as cores na hora de montar).
- **Escuro:** o `packages/brand/tokens.css` ganhou o escuro padrão. Cada pessoa escolhe Automático / Claro / Escuro
  em "Meu perfil", guardado nela (`PUT /me/preferences`) e no navegador (o `index.html` aplica antes de desenhar).
- Um teste do login que abria o Catálogo estourava 5 s com todos os testes juntos; agora abre "Meu perfil".
- Conferido:
  - 106 testes da API e 151 do front;
  - no Chrome: o app abriu no escuro (o Mac estava no escuro, Automático); escolhi "Roxo" e salvei, e o sistema inteiro
    mudou na hora; "Claro" em Meu perfil valeu na hora e ficou na pessoa; o portal abriu roxo, no escuro da Carla.
  - O dev voltou ao tema Azul e ao Automático.

**Próximo passo:** PR #16 (README) e este bloco, para a `main` quando o Diego quiser.

## 2026-11-26 — Fechamento do dia: v1 na `main` e a aparência

**O que foi feito hoje** (o detalhe de cada bloco está nas entradas acima):
- **Blocos 7 a 13**, cada um num PR para a `homolog`, com squash merge depois do ok do Diego:
  - #7 Meu perfil, MFA e sessões por aparelho;
  - #8 auditoria;
  - #9 estados e cidades do IBGE;
  - #10 painel do sistema e backup;
  - #11 portal do cliente e o pacote `@demo-base/auth`;
  - #12 exemplo Contatos, `make remove-example` e a área da plataforma com menu próprio (ADR-027, pedido do Diego);
  - #13 consolidação da documentação e o `make new-project` testado de ponta a ponta.
- **v1 na `main`:** PR #14 (`homolog` → `main`), com merge comum.
- **README** com a instrução para o agente usar a casca a partir de outro projeto (#15). Some do README dos projetos
  novos.
- **Rodada 06 → bloco 14, aparência** (#17, ADR-028): 10 temas com claro e escuro, logo, ícone e o tema de cada pessoa.
- **#16 (`homolog` → `main`)**, com merge comum: a `main` tem tudo, e o CI ficou verde nela.
- **`make docs-bundle`** gerado da `main` (commit `93e614c`, 57 kB), para trocar no projeto do ChatGPT.

**Defeitos achados e corrigidos no caminho:**
- login novo não pedia o MFA quando o navegador já tinha passado por ele;
- horas das sessões 3 h adiantadas: o MySQL usava UTC;
- desativar em lote não entrava na auditoria;
- `UiSelect2` mostrava o número em vez do nome;
- `make new-project` copiava backups e fotos do dev;
- o Pint movia o marcador `[exemplo]`;
- testes instáveis por tempo.

**Estado:**
- `main` = `homolog`, CI verde.
- 106 testes da API e 151 do front.
- ADR-001 a ADR-028. Nenhuma decisão em aberto (`17-OPEN-DECISIONS.md`).
- **Contas do dev:**
  - `tecnico@demo-base.test`: super admin com MFA;
  - `admin@demo-base.test`: Administrador; o link de primeiro acesso não foi usado (gerar outro com
    `make admin-create`);
  - `carla@cliente.test`: cliente do portal.
  - As senhas não ficam no repositório.

- **Correção pedida:** trocar de tela Resource pelo menu (Documentos → Aceites, Usuários → Perfis) mantinha a lista da
  tela anterior. O `ResourceScreen` agora recarrega quando o `resource` muda (PR próprio, com teste).

**Próximo passo:** usar a casca no primeiro projeto de verdade. O texto para colar no agente está no README, e o
roteiro em `docs/NOVO-PROJETO.md`. Melhorias da casca entram aqui, num PR para a `homolog`, e o `make docs-bundle` é
gerado de novo.
### 2026-11-26 — Correção: Pulse quebrando ("incomplete object")
- O Laravel 13 vem com `cache.serializable_classes => false`: o cache não devolve objeto nenhum. O Pulse guarda listas
  (`Collection` de `stdClass`) e datas no cache, e na segunda carga dava "incomplete object".
- Liberadas só essas classes em `config/cache.php`; o resto continua bloqueado. Há um teste (`CacheSerializationTest`).
- Conferido no Chrome: o Pulse abre e se atualiza sem erro novo.
### 2026-11-26 — Ajustes pedidos: tema no rodapé, rodapé alinhado e MFA por pessoa
- **Botão do tema no rodapé**, como no rodaro: ao lado do "Sair", mostra o tema e alterna Automático → Claro → Escuro
  (equipe e portal). O perfil aparece sob o nome.
- **Rodapé alinhado:** o atalho "Plataforma" ficava fora da coluna da foto; agora ícone, foto, "Sair" e tema seguem a
  mesma coluna.
- **MFA por pessoa:** "Exige verificação em duas etapas" no cadastro da tela Usuários (`users.requires_mfa`). Para o
  super administrador a opção não aparece (é sempre obrigatória), e some ao marcar "Super administrador".
- Conferido no Chrome: o botão trocou Claro → Escuro na hora e gravou na pessoa; a opção de MFA some ao marcar super
  admin. 107 testes da API e 152 do front.

## 2026-11-26 — Rodada 07 e bloco 15 (Notificações e push)

- O Diego pediu a central de notificações e o push. Registrou também que a casca é um **guia, não um pacote**: os
  projetos podem mexer nos módulos da base. Isso foi para o ARQUITETURA e o CLAUDE.md.
- **Módulo `Notifications`** (ADR-029, base: seadv2):
  - portas `Notifier`, `Recipient` e `PushSender` (Web Push com VAPID); porta `Identity\Ports\People`;
  - sino com consulta a cada 30 s, tela "Notificações", preferências de e-mail e push por tipo, botão de teste;
  - horário comercial para o que não é crítico;
  - entrega pela fila e pelo agendador (chega com a fila parada), com três tentativas;
  - as lidas são apagadas depois de 90 dias.
- **Prontas:** aparelho novo (substitui o `NewDeviceMail`), sessões encerradas pelo administrador, e para os super
  administradores: backup falhou (substitui o e-mail do pacote), fila parou, tarefa falhou.
- **Achado:** o `Module::listeners()` nunca tinha sido ligado no `ModulesServiceProvider`. Agora é.
- Conferido:
  - 118 testes da API e 155 do front;
  - no Chrome: o sino no topo do menu, "Enviar teste" → o sino com 1 e a notificação na central, "Marcar todas" zerou.
  - O push no aparelho depende de o navegador pedir permissão, então o Diego liga em "Meu perfil".
- **Novo pedido**, a seguir: central de termos e políticas (bloco 16).

## 2026-11-26 — Rodada 08 e bloco 16 (Termos e políticas)
- Rodada 08 avaliada (todas "a") → ADR-030.
- **Módulo `Terms`:**
  - documentos por front (equipe, portal ou os dois), obrigatórios ou informativos;
  - versões: o rascunho se edita, a publicada congela (o model recusa mudar e apagar);
  - aceite com prova: quem, versão, quando, IP e aparelho. Nada se apaga.
  - Já vêm como rascunho "Termos de uso" e "Política de privacidade".
- **Bloqueio na API:** o `EnsureTermsAccepted` responde 403 `terms_pending`, e o front leva para `/termos/aceitar`.
  "Não aceito" faz sair.
- **Aviso:** a tela de publicar mostra quantas pessoas aceitaram a versão anterior e os canais (e-mail e push
  marcados). O envio sai pela fila em lotes de 200. O `Notifier` passou a aceitar os canais na hora.
- **Página pública** `/termos/{endereço}` nos dois apps, com as versões anteriores. Componente novo `UiRichContent`.
- Conferido:
  - 126 testes da API e 156 do front;
  - no Chrome, publiquei as versões 1 e 2 de "Termos de uso" no dev:
    - quem publicou caiu na tela de aceitar;
    - a versão 2 mostrou "1 pessoa aceitou" e os canais, e o aviso chegou ao sino;
    - o e-mail espera o horário comercial;
    - a página pública e a lista de aceites funcionam.
- **Achados:**
  - o worker guardava a configuração antiga e o primeiro aviso falhou: o alerta de "tarefa falhou" avisou. Virou
    receita no PADROES;
  - o endereço de volta da tela de aceitar ficava repetido: corrigido.
- **No dev:** "Termos de uso" está publicado (versão 2). O admin e a Carla vão ver a tela de aceitar no próximo acesso.
- **Mesclados:** #22 e #23 (squash) na `homolog`. O PR #21 (para a `main`) agora inclui os dois.
- **Ajuste pedido: termos em Markdown.**
  - O editor dos termos virou uma caixa de texto em Markdown (`Field::markdown`, que serve para outras telas), com a
    sintaxe explicada embaixo.
  - A API entrega o HTML com formatação mínima e o Markdown original.
  - Uma migration converteu os textos já gravados em HTML.
  - Conferido no Chrome: o editor e a página pública. 126 testes da API e 156 do front.
- **Ajustes pedidos: fronts configuráveis e seed dos termos.**
  - Os fronts viraram configuração (`config/terms.php`): hoje Equipe e Portal, mais "Todos". Num projeto com um app do
    Windows, por exemplo: Equipe, Portal, Cliente web e Cliente Windows.
  - Cada app manda o cabeçalho `X-Front` (`setFront()`), porque dois apps podem ter o mesmo tipo de conta. O aceite
    guarda de qual front veio.
  - `make terms-seed` (também no `setup`) cria, como rascunho, os modelos do prospek adaptados: um "Termos de uso" por
    front (a equipe tem o seu) e a "Política de privacidade" para Todos.
  - Nas telas e na auditoria o front aparece pelo nome ("Todos"), não pela chave; os registros antigos da auditoria
    foram corrigidos.
  - 127 testes da API e 156 do front; conferido no Chrome (a lista com Equipe, Portal e Todos, e a auditoria).
- **Ajuste no seed:** os modelos não trazem mais o aviso "Modelo sugerido", e o título da equipe ficou "Termos de uso
  do Demonstração (equipe)". O seed não foi rodado de novo no dev: os rascunhos de lá têm o texto antigo.

## 2026-11-27 — Fechamento do dia (blocos 15 e 16 na `main`)
- **Na `main`** (PR #21, merge commit): correção do Pulse, rodapé com o tema, MFA por pessoa, bloco 15 (notificações
  e push), bloco 16 (termos e políticas) e os ajustes dos termos (#24 Markdown, #25 fronts configuráveis e seed).
  A `main` e a `homolog` têm o mesmo código. A casca vai do ADR-001 ao ADR-030.
- **O que a casca tem agora, além da v1:** aparência (10 temas), área da plataforma, central de notificações com push,
  central de termos e políticas com aceite obrigatório por front.
- **Lembretes do dev:**
  - depois de mudar config, Action ou Job: `docker compose restart worker scheduler` (receita no PADROES);
  - depois de trocar de branch, se o app ficar em branco: `docker compose restart web portal`;
  - "Termos de uso" está publicado (versão 2): as contas de dev passam pela tela de aceitar;
  - o push no aparelho ainda não foi testado no navegador: ligar em "Meu perfil" → "Ligar neste aparelho".

**Próximo passo:** usar a casca no primeiro projeto de verdade (`docs/NOVO-PROJETO.md`; o texto para o agente está no
README). Ao criar o projeto, ajustar os fronts em `config/terms.php` e rodar `make terms-seed`. Melhorias da casca
entram aqui, num PR para a `homolog`, e o `make docs-bundle` é gerado de novo.

## 2026-11-27 — Rodada 09 e bloco 17 (menus com ícones, menus editáveis, permissões sem rota)
- Rodada 09 avaliada (todas "a") → ADR-031. Base: os ícones do rodaro e os "resources" do sulradio, sem o defeito de o
  sync só criar.
- **O menu vem da API** (`GET /me/menu`, `GET /portal/me/menu`), com ícones e já filtrado pelo que a pessoa vê.
  - Declarado no código: o Resource (`icon()`, `menuGroup()`…), o `menu()` do módulo para telas Vue e o
    `config/menu.php` (o Início e o ícone e a ordem de cada grupo).
  - O `permissions:sync` monta o menu; o padrão sempre acompanha o código.
- **Plataforma → Menus:** nome, ícone (grade), grupo, ordem e escondido, por cima do código, com "voltar ao padrão do
  código". **Plataforma → Permissões:** rótulo e grupo em Perfis, e as órfãs se apagam de vez (saem dos perfis).
- **Permissão sem rota:** no `permissions()` do módulo. Declarada de dois jeitos, ou com endereço de menu repetido, o
  sync para e diz onde. Um teste barra nome de rota repetido e duas telas no mesmo endereço.
- **Front:** `UiIcon` (48 ícones em `icons.ts`), `UiIconPicker`, menu recolhível (só ícones) no computador, menu do
  portal também da API.
- **Achado:** a máquina estava sobrecarregada (carga 23, 53 containers) e os testes travavam. Com o ok do Diego, parei
  os containers de dev do seadv2, rodaro, atto e travacerca; o travacerca-prod continuou. Eles voltam com `make up` em
  cada projeto.
- Conferido: 136 testes da API e 161 do front; no Chrome, o menu com ícones, o recolher, a troca de ícone pela grade
  (o menu mudou na hora) e o "voltar ao padrão".

## 2026-11-27 — Bloco 18 (ajuda de cada tela e central de ajuda)
- Pedido do Diego, "como no travacerca" → ADR-032 (sem rodada: o desenho já existia lá).
- **O "?" ao lado do título** de toda tela abre o "para que serve e como usar". A **central de ajuda** (`/ajuda`)
  tem o manual: como o sistema funciona, primeiros passos, perfis e permissões, notificações, plataforma. O portal tem
  a sua.
- Textos em Markdown em `apps/api/resources/manual/<web|portal>/`. Um teste da API barra tela sem `.md`; um do front
  barra rota sem `meta.help`.
- **Exemplo de permissão:** "Ver os gráficos de contatos no Início" (`example.dashboard.view`): com ela, o Início mostra
  os gráficos; sem ela, só as boas-vindas.
- Conferido: 140 testes da API e 165 do front; no Chrome, o "?" de Usuários e a central de ajuda.
- **Teste do Diego no projeto Demonstração:**
  - a dúvida "onde edito o ícone de uma permissão?" se resolveu: ícone é do menu (Plataforma → Menus);
  - a coluna "Situação" não dizia de onde vinha a permissão. Entrou a coluna **Origem** (rota, tela, módulo ou config),
    com filtro, nas telas Permissões e Menus.


## 2026-11-27 — Blocos 19, 20 e 21 (datas em UTC, instalar como app, cache)
- **Bloco 19, rodada 10 → ADR-033:**
  - banco e Laravel sempre em UTC; o fuso de exibição é o `APP_DISPLAY_TIMEZONE`;
  - toda conversão passa pelo `LocalTime`, e a API manda em UTC com o fuso no `/me`;
  - **defeito achado pelo teste:** o horário comercial das notificações gravava a hora local como UTC (o Eloquent não
    converte o fuso ao gravar).
- **Bloco 20, rodada 11 → ADR-034:**
  - manifesto e ícones do app gerados pela API a partir da aparência (PNG de 4 a 10 KB, gerados uma vez por versão);
  - convite no rodapé ("Agora não" por 7 dias), cartão em Meu perfil, tela "Sem conexão" e a ajuda "Instalar como
    app";
  - no Chrome, o navegador reconheceu o app como instalável.
- **Bloco 21, pedido direto → ADR-035:** cache sempre no Redis.
  - Medido antes: na tela Usuários, a lista de perfis saía 7 vezes por requisição; o perfil da pessoa ia ao banco em
    toda conferência de permissão.
  - 9 grupos com versão na chave, limpos sozinhos quando o dado muda (depois do commit) e por todo `migrate`.
  - Plataforma → Cache para o super administrador, e `make cache-clear`.
  - Tirados os stores de arquivo e de banco, e a tabela `cache`.
- **Merges:**
  - o #28 tinha entrado na `main` por squash, e a `homolog` → `main` passou a conflitar no diário;
  - o #35 trouxe a `main` para a `homolog` (merge commit, sem mudar arquivo);
  - o #33 levou os blocos 17 a 20 para a `main`.
- **Demonstração:** recebeu os blocos 19 e 20; o banco recomeçou do zero (UTC).

**Próximo passo:** levar o bloco 21 para o Demonstração e testar lá a tela de Cache; depois, o primeiro projeto de
verdade.

## 2026-11-28 — Bloco 21 no Demonstração
- Os arquivos do bloco 21 foram copiados para o Demonstração, e os documentos receberam só os trechos do bloco.
- Rodou o migrate (saiu a tabela `cache`). API (155), front e lint passaram lá.

## 2026-12-02 — Init como PID 1 nos containers (ADR-036)
- **Motivo:** o agendador do Prospek, sem init, juntou 9.251 zumbis e passou a falhar com `Cannot fork`.
- **Auditoria:** api (`frankenphp`), worker (`horizon`), scheduler (`schedule:work`), web e portal (`node`) rodavam sem
  init. Hoje sem zumbis (nada de `runInBackground`), mas basta um órfão por ciclo.
- **Correção:** `tini` como PID 1 nas imagens `php` e `node`, com o CMD declarado de novo; regra e receita de conferência
  em `ARQUITETURA.md` e `PADROES.md`.
- **Visto e não mexido:** o alerta de tarefa da fila que falhou repete a cada 15 min por tarefa (até 96 e-mails por dia
  se a falha não parar); tarefa do agendador que falha não alerta.

**Próximo passo:** quando um projeto montar a imagem de produção, seguir a receita "Conferir processos zumbis".

## 2026-12-10 — Bloco 22 (ligar e desligar módulos)
- **Pedido do Diego:** o demo-base é o começo de todos os projetos, e os módulos vão sendo liberados para o cliente
  conforme a entrega. Entregar tudo de uma vez confunde o cliente.
- **Rodada 12 (tudo A) → ADR-037:**
  - Plataforma → Módulos (super administrador), na hora, com auditoria;
  - System e Identity nunca desligam;
  - desligado, o módulo some (rotas 404, telas, menu, permissões, ajuda, ouvintes, sino) e os dados ficam;
  - módulo novo nasce desligado no cliente (ligado no dev);
  - dependências declaradas (Example depende de Territory);
  - portas que não fazem nada: Notifications desligado não avisa ninguém, e Terms desligado não barra ninguém.
- **Defeito achado:** os ouvintes de cada módulo eram ligados duas vezes (o registro e o provider). Agora, uma vez só.
- **No Chrome:** desligar Notificações tirou o sino na hora, e /notificacoes virou "não encontrada".

**Próximo passo:** levar o bloco 22 para o Demonstração; depois, o primeiro projeto de verdade.

## 2026-12-26 — Tema Ouro e temas refeitos (pedido do Luan)
- **Tema (ADR-028, revisão de 2026-12-24):** o padrão passa a ser o Ouro, os outros dez foram refeitos em famílias de
  cor inteiras, há um acabamento comum em `packages/brand/theme.css`, e quem não escolheu abre no escuro (migration).
- **Telas:** Aparência com amostras do claro e do escuro, tela de entrar nova, marca desenhada pelo tema.
- **Gráficos:** `UiChart` refeito, `UiHeatmap` novo e Painel de contatos rediagramado (o resumo da API ganhou `by_day`).
- **Auditoria:** textos dos eventos que faltavam, com o `AuditEventsHaveLabelsTest` para não faltar de novo.
- API (164), front e lint passaram.

**Próximo passo:** o Luan confere no navegador e o Diego revisa o branch `tema-ouro`; depois, PR para a `homolog`.

## 2026-12-26 — Menções internas fora do que vai para o cliente (pedido do Luan)
- Saíram do código, dos ADRs e dos guias os nomes de outros projetos e de pessoas. O zip da Base (vendido no Bizu) leva
  tudo, menos `docs/discovery` e `docs/00-PROPOSTA.md`.
- As fontes de código para reaproveitar foram do `CLAUDE.md` para `docs/discovery/FONTES.md`.
- `docs/02-COMPONENTES.md` perdeu a coluna que dizia de qual projeto veio cada componente.
- Só comentário e texto: o PHP sem comentários é idêntico ao de antes. API (164), front (178), lint e tipos passaram.

**Próximo passo:** o Diego revisa a branch `limpa-mencoes-internas`; depois, PR para a `homolog`.
