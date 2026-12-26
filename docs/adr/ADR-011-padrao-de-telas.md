# ADR-011 — Padrão de telas: Resource para listas e cadastros, Vue à mão para o resto

**Status:** ACEITA, detalhada pelo ADR-015 (sem Wizard; com cadastro pronto) · **Data:** 2026-11-26 · **Origem:** decisão da equipe. Resolve a OD-13.

- **Listas e cadastros** usam o padrão Resource, em `apps/api/app/Http/Panel` e `packages/ui/src/resource`. Para cada tela, o Resource declara:
  - a permissão, que vem das rotas (ADR-010);
  - as linhas visíveis (`query`), as colunas e as pílulas de situação;
  - a busca, os campos do formulário e a ficha;
  - as ações (em lote ou individuais).
- Uma tela Vue genérica (`ResourceScreen`) desenha todas. Filtros, busca, página e o registro aberto ficam na URL.
- **Telas especiais** (painel inicial, gráficos, perfil, MFA...) são `.vue` escritas à mão, só com os componentes de
  `packages/ui`.
- Telas do base que nascem como Resource, e servem de exemplo: Usuários, Perfis, Auditoria, Clientes do portal e Contatos.
- **Não entra** o que é regra de negócio, como escopo por unidade/CNPJ. No base, a permissão é a da rota e todo usuário com ela vê todas as linhas. O projeto que precisar
  restringir linhas sobrescreve `query()`.
- **Resource não substitui o Nova inteiro.** Quando um projeto precisar de algo fora do molde, faz uma tela Vue. Não se
  estica o Resource.
