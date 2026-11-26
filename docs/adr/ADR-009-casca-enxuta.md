# ADR-009 — O demo-base é uma casca, no espírito do oka6/admin

**Status:** ACEITA, revista pelo ADR-010 (sem multi-empresa, com auditoria) · **Data:** 2026-11-26 · **Origem:** Diego, rodada 03.
Revisa o escopo do `00-PROPOSTA.md` e dos ADR-006 a ADR-008. Resolve OD-03, OD-08, OD-09 e OD-10.

## O pedido
"Só quero literalmente uma casca para começar." A referência é o pacote `oka6/admin` do sulradio
(`~/projects/sulradio/packages/oka6/admin`, congelado, só leitura): login, esqueci/redefinir senha, usuários (com foto,
perfil, ativo e página inicial), perfis com recursos marcados, menu montado pelas permissões, "meu perfil" e páginas 403/404.
Regra de negócio não entra: cada projeto adapta.

## Escopo da v1
A lista de entregas está em `docs/01-ESCOPO-V1.md`. Os critérios:
- **Entra:** tudo que o oka6 tinha, refeito na stack atual (API Laravel + Vue), mais o que já foi escolhido nas rodadas e
  é barato: MFA opcional, sessões por dispositivo, link de acesso por e-mail.
- **Sai para "quando um projeto precisar":** tudo que depende de regra de negócio. São eles:
  - cadastro público da equipe (o que ele cria depende do projeto: OD-03 fica para o projeto);
  - acesso de suporte (ADR-008 continua valendo como desenho, mas não é construído agora);
  - token para desktop/mobile (ADR-004: o desenho continua, o endpoint não entra na v1);
  - auditoria completa (na v1, só login e mudanças em usuários e perfis).

## Multi-empresa (resposta 1)
- A estrutura multi-empresa existe sempre (ADR-002), mas **na maioria dos projetos vai haver uma empresa só**. Ela só é
  usada de verdade quando o cliente revende a plataforma (white label).
- A instalação nasce com uma empresa. Com uma só, o front não mostra troca de empresa nem a palavra "empresa".
- O `apps/admin` (superadmin) é **opcional**: no projeto de empresa única ele não sobe. Ver OD-12.

## Portal (respostas 2 a 4)
- **Empresa pelo endereço (OD-08 → a):** cada empresa tem um ou mais domínios (`company_domains`). O portal descobre a
  empresa pelo `Host` e mostra a marca dela. O e-mail do cliente é único dentro da empresa. Com uma empresa só, qualquer
  domínio cai nela.
- **Login social (OD-09 → a):** Google via Socialite, **desligado por padrão**. Liga pelo `.env` e, se houver mais de uma
  empresa, por empresa. Nunca para `users` (ADR-007). É a última entrega da v1.
- **Portal traz pronto (OD-10):**
  - link de acesso por e-mail;
  - MFA opcional;
  - foto;
  - sessões por dispositivo e "não fui eu";
  - tela da equipe no `apps/web` para listar, cadastrar e bloquear os clientes do portal.

  Sem cadastro público e sem permissões entre clientes. Como cadastro público e convite ficaram desmarcados, o cliente
  nasce pela tela da equipe e recebe o link de primeiro acesso (é o mesmo link de acesso por e-mail).
