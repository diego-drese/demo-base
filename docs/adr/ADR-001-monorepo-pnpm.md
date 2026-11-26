# ADR-001 — Monorepo pnpm, nome demo-base

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** Diego, rodada 01 (perguntas 1 e 8).

- Repositório único `demo-base`, monorepo pnpm como seadv2 e allux:
  - `apps/api`: Laravel 13 / PHP 8.4, só API em `/api/v1`;
  - `apps/<front>`: um app Vue por front (ADR-003);
  - `packages/*`: código TS compartilhado entre os fronts;
  - `infra/`: Docker de dev e de produção.
- Node 22, pnpm 10, TypeScript 6.x em todo o workspace (o vue-tsc ainda não suporta o 7, como no seadv2 e no allux).
- Projeto novo nasce **copiando** o demo-base, não instalando-o como dependência.
