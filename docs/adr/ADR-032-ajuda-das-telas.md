# ADR-032 — Ajuda de cada tela e central de ajuda

**Status:** ACEITA · **Data:** 2026-11-27 · **Origem:** pedido do Diego ("como fizemos no travacerca"). Base: a ajuda
do travacerca (que veio do rodaro).

## O pedido
- **Cada tela diz para que serve e como usar**, e a casca já nasce assim.
- **Central de ajuda** com o manual.
- **Exemplo de permissão que muda uma tela:** quem tem a permissão vê gráficos no Início; quem não tem, só as
  boas-vindas.

## Como é
- **Textos em Markdown**, escritos pela equipe (nunca por usuário), em `apps/api/resources/manual/<app>/`:
  - `telas/<chave>.md`: a ajuda curta de cada tela;
  - `<página>.md`: o manual, na ordem de `config/help.php` → `pages`;
  - `{produto}` vira o nome da instalação;
  - links do sistema (`/administracao/perfis`) abrem dentro do app.
- **A chave da tela:**
  - tela Resource: a chave do Resource (`usuarios`);
  - tela Vue: o `meta.help` da rota (`inicio`, `perfil`, `saude`…), listado em `config/help.php` → `screens`.
- **API:** `GET /help/screens/{chave}` e `GET /help/manual/{página?}`; no portal, os mesmos debaixo de
  `/portal/help`, com os textos de `resources/manual/portal`. O Markdown sai sem HTML cru e sem link perigoso.
- **Front:**
  - o `UiPageHeader` mostra o **?** ao lado do título quando a tela tem ajuda (`SCREEN_HELP`, fornecido pela moldura);
  - o `HelpDrawer` abre o texto;
  - o `HelpView` é a central em `/ajuda` (item "Ajuda" no menu, nos dois apps).
- **Testes barram tela sem ajuda:**
  - na API, todo Resource e toda chave de `config/help.php` precisa do seu `.md`;
  - no front, toda rota dentro da moldura precisa de `meta.help`.
- **Exemplo de permissão:**
  - `example.dashboard.view` ("Ver os gráficos de contatos no Início") na rota `GET /example/home-charts`;
  - o `HomeView` só mostra o `HomeChartsCard` para quem tem;
  - sai com o `make remove-example`.
