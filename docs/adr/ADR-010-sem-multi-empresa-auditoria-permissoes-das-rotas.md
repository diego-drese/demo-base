# ADR-010 — Sem multi-empresa, com auditoria, permissões vindas das rotas

**Status:** ACEITA; Horizon, Pulse e auditoria passaram a ser do super administrador (ADR-019) · **Data:** 2026-11-26 · **Origem:** Diego, rodada 04. Revoga o ADR-002 e revê os ADR-003, 007, 008 e 009.
Resolve a OD-11 e a OD-12.

## Sem multi-empresa
"Não faz sentido isso em uma casca. O oka6 não tinha. Isso é regra de negócio, vem depois."
- Não há `companies`, `memberships`, `company_id`, `company_domains` nem troca de empresa. A instalação é de um cliente só.
- **Sem `apps/admin`.** O base tem dois apps:
  - `apps/web`: equipe;
  - `apps/portal`: o cliente do meu cliente (ADR-007 continua: tabela e guard próprios).
- **Administrador = perfil de sistema**, como o perfil root do oka6: recebe sozinho toda permissão nova e não pode ser
  apagado nem perder permissões. Sempre resta pelo menos um usuário ativo com ele (o último não pode ser desativado).
  O primeiro é criado por `make admin-create EMAIL=...`.
- Portal: sem descoberta de empresa pelo domínio. O Google do portal liga e desliga só pelo `.env`.
- Acesso de suporte (ADR-008) sai do desenho: sem empresas, não há onde "entrar".
- O projeto que precisar de multi-empresa ou revenda acrescenta depois, como regra de negócio. O ADR-002 fica de referência.

## Auditoria volta para a v1
O registro guarda:
- **quem**: usuário, ou cliente do portal;
- **quando**, **de onde**: IP e aparelho;
- **o quê**: ação e registro;
- **antes e depois** de cada campo alterado.

Entram:
- login, logout, falha de login, troca de senha, MFA ligado/desligado, sessão encerrada;
- criar, alterar e apagar usuário, perfil e cliente do portal;
- mudança de permissões de um perfil;
- qualquer modelo do projeto que use o trait `Audited`, numa linha.

Telas:
- **Auditoria**, com filtro por pessoa, ação, período e registro;
- componente **Histórico** na ficha de cada registro. Base: `AuditHistory`/`AuditChanges` do seadv2.

Permissão: `audit.view`. Campos sensíveis (senha, segredo do MFA, tokens) nunca entram no registro.

## Permissões vêm das rotas, como no oka6 (OD-11 → a)
- Cada rota protegida declara a permissão, o grupo e o rótulo:
  `->permission('users.manage', group: 'Administração', label: 'Usuários')`. O macro aplica o `can:` na rota.
- `php artisan permissions:sync` lê as rotas e grava a tabela `permissions` (nome, grupo, rótulo). Roda no `migrate` do
  deploy e no `make setup`.
  - Permissão que sumiu das rotas fica marcada como órfã e some da tela de perfis. Não apaga nada dos perfis.
  - Permissão que só existe no front (item de menu sem rota) é declarada em `config/permissions.php`.
- O front recebe a lista de permissões do usuário em `GET /me`. Cada rota do front e cada item de menu dizem qual
  permissão exigem (`meta.permission`). Não há cópia do catálogo no front.
- Teste: toda rota com `auth` tem permissão declarada ou está numa lista explícita de "só precisa estar logado".
