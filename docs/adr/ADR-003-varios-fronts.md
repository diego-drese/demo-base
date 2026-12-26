# ADR-003 — Vários fronts separados, superadmin em app próprio

**Status:** ACEITA, sem o `apps/admin` (ADR-010) e sem imagens (ADR-013) · **Data:** 2026-11-26 · **Origem:** decisão da equipe.

- Cada front é um app Vue 3 + TS + Tailwind 4 + Pinia em `apps/<nome>`. Cada um tem sua imagem (Caddy estático) e seu domínio. Todos consomem a mesma API.
- O painel da plataforma (superadmin) é um front próprio, `apps/admin`. Não é tela dentro do app da empresa, e **não usa Nova**.
- O código comum fica em `packages/` e não é copiado entre apps:
  - `packages/api-client`: o `http.ts`, tipos das respostas, sessão e MFA;
  - `packages/ui`: componentes, layouts Auth/App e o shell de menu por permissão;
  - `packages/brand`: tema white-label com cores semânticas;
  - `packages/permissions`: cópia do catálogo, com o teste de paridade contra a API.
- Configuração em runtime (`/config.js` gerado na subida do container).
- Os apps iniciais estão em aberto: OD-01.
