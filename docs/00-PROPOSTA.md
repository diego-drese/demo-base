# demo-base: proposta

> Escopo revisto: ver `01-ESCOPO-V1.md` (ADR-009 e ADR-010). Esta proposta é o ponto de partida histórico.

Projeto base para não reescrever do zero a parte inicial de gestão que se repete em **seadv2, allux, prospek e rodaro**.
Fonte principal: **seadv2** (é o mais recente e já junta o melhor dos outros três).

## O que se repete hoje (levantado no código em 2026-11-26)

| Peça | Onde está hoje | Observação |
|---|---|---|
| Laravel 13 / PHP 8.4, só API em `/api/v1`, Sanctum | todos | allux usa Nova para o admin; prospek/seadv2 não |
| Vue 3 + TS estrito + Tailwind 4 + Pinia + vue-router | seadv2, prospek, rodaro (`panel-app`), allux | |
| `api/http.ts` (cookie Sanctum + XSRF, nada em localStorage) | **idêntico** em seadv2, prospek, rodaro | allux usa token Bearer (ADR-021, por causa do desktop/Tauri) |
| Módulos por domínio `app/Domain/<Dominio>` | seadv2, rodaro, prospek, allux | seadv2 monta rotas por módulo (`routes/modules/*.php`) |
| Perfis com lista de permissões, catálogo em enum `recurso.acao` | seadv2 (`Identity`), rodaro (`Role`, `KnownPermission`) | seadv2 tem teste que confere enum × front × doc |
| MFA TOTP (obrigatório p/ superadmin e perfis com `requires_mfa`) | seadv2 (`Mfa.php`), allux (`ClientMfa`, admin) | segredo e códigos de recuperação cifrados |
| Sessões por dispositivo, "não fui eu", revogar sessões | seadv2 (`DeviceSessions`, `NotMeController`) | |
| Foto do usuário (`PUT /me/avatar`) | seadv2 | |
| Auditoria | todos (`Domain/Audit`) | |
| Tema white-label (cores semânticas, `BrandLogo`) | prospek (ADR-0002), seadv2 (`packages/brand`) | |
| Mais de um front | allux (web clientes + admin + desktop), seadv2 (equipe + cliente + superadmin + extensão) | |
| Docker + Makefile, CI homolog → main, imagens API e web separadas | allux (ADR-021), seadv2 | |

## Escopo do base (o que já vem pronto)

1. **Identidade**: login (e-mail/senha), link de acesso por e-mail, logout, `me`, troca de senha, foto do usuário.
2. **MFA** opcional por usuário, obrigatório por perfil (`requires_mfa`) e para superadmin; códigos de recuperação; reset por comando.
3. **Sessões**: lista de dispositivos, encerrar uma/todas, aviso de novo dispositivo, "não fui eu".
4. **Usuários**: CRUD, ativar/desativar, convite, revogar sessões.
5. **Perfis e permissões agrupadas**: enum `Permission` com `label()` e `group()`, perfis editáveis, perfis-semente,
   superadmin via `Gate::before`, `can:` em toda rota, cópia no front (`permissions.ts`) com teste de paridade.
6. **Auditoria** de quem fez o quê.
7. **Multi-front**: API única servindo N fronts (ver pergunta 3).
8. **Front**: shell (menu por permissão, layouts Auth/App), telas de login, MFA, perfil, equipe, perfis, sessões, auditoria.
9. **Infra**: Docker dev, Makefile, testes (PHPUnit em MySQL real + Vitest), Pint, CI, imagens de produção.

Fora do base: qualquer regra de negócio de um projeto específico.

## Como um projeto novo usa o base

Recomendação: **template** (copiar o repositório e seguir), não pacote. Os quatro projetos customizam essas telas e
modelos, e um pacote Composer/npm amarraria isso. As peças realmente estáveis (ex.: `http.ts`) podem virar pacote depois.
