# ADR-007 — Usuário do sistema e usuário do portal em tabelas separadas

**Status:** ACEITA, com dois apps: `web` e `portal` (ADR-010) · **Data:** 2026-11-26 · **Origem:** Diego, rodada 02 (pergunta 1).
Resolve a OD-01.

- O base traz três apps:
  - `apps/web`: equipe da empresa;
  - `apps/admin`: superadmin;
  - `apps/portal`: o cliente da empresa.
- **`users` (padrão Laravel) é só para quem opera o sistema:** equipe das empresas e superadmin. Tem perfis, permissões, MFA
  e acesso de suporte. Nunca guarda cliente de negócio.
- **Qualquer outro tipo de pessoa fica em tabela própria**, com guard próprio, e pode ter outra forma de login. No base, o
  exemplo é o usuário do portal:
  - tabela `portal_users`, modelo `PortalUser`, guard `portal` (sessão, provider próprio);
  - rotas em `/api/v1/portal/*`, com `auth:portal`;
  - um `User` nunca passa no guard `portal`, e um `PortalUser` nunca passa no `web`/`sanctum` da equipe. Há teste para os dois lados.
  - O projeto renomeia a tabela para o nome do negócio (`customers`, `drivers`, `investors`...) ou cria outras tabelas no mesmo molde.
- **Login social:** nunca para `users` (equipe nem superadmin). Para o portal, talvez: OD-09.
- Com a OD-02 (a), cada app tem seu domínio e seu cookie. Por isso as sessões de equipe, admin e portal não se misturam,
  mesmo no mesmo navegador.
