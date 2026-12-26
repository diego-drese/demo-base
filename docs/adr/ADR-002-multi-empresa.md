# ADR-002 — Multi-empresa desde o início

**Status:** REVOGADA pelo ADR-010 · **Data:** 2026-11-26 · **Origem:** decisão da equipe.

- Tabelas `companies` e `memberships` (usuário × empresa × perfil). Uma pessoa pode estar em mais de uma empresa, com
  perfil diferente em cada uma. Modelo: `Membership`, com perfis por empresa.
- **Perfis são da empresa** e editáveis por ela. Cada empresa nova recebe os perfis-semente (`DefaultRoles`).
- O **catálogo de permissões é do sistema**: enum `Permission` (`recurso.acao`, com `label()` e `group()`).
- Todo dado de negócio tem `company_id`, revalidado no servidor (middleware que resolve a empresa atual + escopo global).
- **Superadmin é da plataforma**, não de uma empresa: flag `is_superadmin`, passa em tudo pelo `Gate::before` e tem MFA obrigatório.
- Projeto com uma empresa só: usa uma empresa única e esconde a troca de empresa. Não remove a estrutura.
