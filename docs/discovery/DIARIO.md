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
