# ADR-031 — Ícones nos menus, menus editáveis e permissões sem rota

**Status:** ACEITA · **Data:** 2026-11-27 · **Origem:** Diego, rodada 09. Base: ícones do rodaro; "resources" do
sulradio (`Oka6:AdminRoutes`), corrigindo o defeito de o sync só criar.

## Respostas da rodada 09 (todas "a")
1. **Ícones:** um conjunto próprio em SVG (`packages/ui/src/icons.ts`, `UiIcon`), sem biblioteca.
2. **Onde aparecem:** em cada grupo e em cada item. Com o menu recolhido, fica só o ícone.
3. **Menu do código, entregue pela API:** `GET /me/menu` (e `/portal/me/menu`), já filtrado pelo que a pessoa vê.
4. **O código manda no padrão:** o sync sempre atualiza; a troca feita na tela fica por cima; há "voltar ao padrão".
5. **Quem edita:** o super administrador, em Plataforma → Menus e Permissões. A chave técnica não se edita.
6. **Permissão sem rota:** declarada no `permissions()` do módulo dono.
7. **Unicidade:** testes e o sync barram permissão declarada de dois jeitos, endereço de menu repetido, rota com o
   mesmo nome e duas telas no mesmo endereço.
8. **Órfã:** como antes (some, volta com o código), mais a aba "Órfãs" com "apagar de vez" (sai também dos perfis).
9. **Portal:** o mesmo, com ícones, sem permissões.
10. **Bloco 17.**

## Como é
- **Onde o menu é declarado:**
  - **telas Resource:** `icon()`, `menuGroup()`, `menuLabel()`, `menuOrder()` e `inMenu()`, com padrões (grupo e nome
    da tela, ícone `list`, ordem 50);
  - **telas Vue:** `menu()` do módulo dono, com `MenuEntry::make(endereço, nome, grupo, ícone, permissão, ordem, app)`;
  - **o que não é de módulo** (o Início, o menu do portal) e **o ícone e a ordem de cada grupo:** `config/menu.php`.
- **Sync:** o `permissions:sync` (que já roda depois de toda migration) também monta o menu (`MenuDiscovery` →
  `SyncMenu`) na tabela `menu_items`:
  - `default_*` vem do código e é sempre atualizado;
  - `label`, `group_label`, `icon`, `sort` e `hidden` são a troca da tela (nulo = vale o código);
  - o que sumiu do código fica órfão e sai do menu.
- **Áreas:** endereço que começa com `/plataforma` vai para o menu da plataforma (ADR-027). O front guarda só o botão
  de voltar, a frase, os atalhos e o menu de desenvolvimento (`nav.ts`).
- **Permissões:**
  - fontes: rotas com `->permission()`, o `permissions()` dos módulos, `config/permissions.php` e as telas;
  - as três primeiras são declarações: o mesmo nome com outro grupo ou rótulo para o sync, que diz onde está cada uma;
  - as telas só completam: uma ação pode reaproveitar `users.manage`;
  - a tela Permissões troca o rótulo e o grupo como aparecem em Perfis (`custom_label`, `custom_group`).
- **Front:**
  - `UiIcon`, `UiIconPicker` (a grade de ícones; tipo de campo `Field::icon`) e `ICONS`;
  - `UiAppShell` com ícones e o botão "Recolher o menu", guardado no navegador;
  - `useMenuStore` no `@demo-base/auth`;
  - o evento `RESOURCE_CHANGED_EVENT` faz o menu recarregar depois de editar em Menus;
  - Resource ganhou `creatable()`, para esconder o "Novo" de quem só edita.
- **Origem** (pedido do Diego ao testar): o sync grava de onde vem cada permissão e cada item de menu (`source`), e as
  telas Menus e Permissões mostram a coluna Origem, com filtro.
