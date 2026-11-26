# ADR-020 — Perfis, catálogo de permissões e super administrador (como ficou)

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** construção do bloco 6. Detalha os ADR-010, 018 e 019.

## Catálogo de permissões
- Ninguém cadastra permissão à mão. O `permissions:sync` descobre e grava na tabela `permissions`. Ele lê:
  1. rotas com `->permission('nome', 'Grupo', 'Rótulo')`: o macro também aplica o `can:` na rota;
  2. as telas de `config/screens.php`: `permission()` vira "Ver …", `managePermission()` vira "Cadastrar e alterar …", e
     entra a permissão de cada ação própria;
  3. `config/permissions.php`, para o que não vem de rota nem tela.
- **Roda sozinho no fim de toda migration** (dev, testes e deploy). Rota ou tela nova já aparece na tela de perfis.
- Permissão que sumiu fica **órfã**: some da tela, mas nada é tirado dos perfis. Se voltar, deixa de ser órfã.
- Teste `PermissionsTest`: toda rota que exige login declara uma permissão ou está na lista explícita de "só precisa estar
  logado". Nenhuma rota nova fica aberta por esquecimento.

## Perfis
- **Perfis** é uma tela Resource:
  - nome;
  - "exige MFA" (passa a valer no bloco 7);
  - permissões marcadas em grupos (`UiCheckboxGroups`: marcar o grupo todo, contagem, busca).
- **Regras** (`SaveRole`, `DeleteRole`):
  - nome único;
  - só permissões do catálogo;
  - o Administrador (de sistema) não se edita nem se apaga;
  - perfil em uso não se apaga.
- O Resource ganhou `editable()`, que esconde o Editar por registro, como o `deletable()` já fazia com o Excluir.
- O "pode tudo" do `Gate::before` vale só para nomes de permissão (`recurso.acao`). As habilidades internas
  (`viewHorizon`, `viewPulse`) e as `system.*` ficam de fora.

## Super administrador (ADR-019)
- `users.is_superadmin`, fora do `$fillable`.
- `make superadmin NAME="..." EMAIL=...` cria (ou promove) e manda o link de primeiro acesso.
- Passa em todas as permissões, mesmo sem perfil. `/auth/me` devolve `is_superadmin` e `permissions: ["*"]`.
- **`system.panel`** é a habilidade do painel do sistema: só super administrador, nem o perfil Administrador. Horizon e
  Pulse já usam essa habilidade.
- Na tela de Usuários, o campo "Super administrador" só aparece para quem já é. A Action confere de novo: só um super
  administrador cria ou tira outro, e ninguém tira de si mesmo.
- **Ainda falta (bloco 7):** MFA obrigatório. Até lá, o super administrador entra só com a senha.
