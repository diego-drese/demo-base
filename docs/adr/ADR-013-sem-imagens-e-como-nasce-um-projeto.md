# ADR-013 — Sem imagens no Docker Hub; como um projeto novo nasce do demo-base

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** Diego, durante o bloco 1. Revê o ADR-003 (imagens por front) e
o ADR-008 (repositório).

## Sem imagens
- O CI do base **só testa** (API em MySQL real + fronts). Ele não gera nem publica imagens no Docker Hub.
- O base não traz Dockerfile de produção. Cada projeto decide como empacotar e publicar quando for para produção. As
  referências prontas são o allux (`infra/docker/prod` e `infra/docker/web`) e o seadv2.
- O proxy dos fronts (ADR-008) continua: no dev é o Vite; em produção, é o que o projeto escolher (Caddy, Nginx, NPM).

## O que vai para um projeto novo
O demo-base tem duas camadas de documentação:

| Camada | Arquivos | Vai para o projeto novo? |
|---|---|---|
| **Como a casca é** | `README.md`, `CLAUDE.md`, `docs/ARQUITETURA.md`, `docs/PADROES.md`, `docs/01-ESCOPO-V1.md`, `docs/02-COMPONENTES.md` | **Sim.** É a documentação viva: o que existe e como fazer. |
| **Como a casca foi decidida** | `docs/discovery/` (rodadas, diário), `docs/adr/`, `docs/00-PROPOSTA.md`, `docs/17-OPEN-DECISIONS.md` | **Não.** É histórico do demo-base. As decisões que valem já estão incorporadas em `ARQUITETURA.md` e `PADROES.md`. |

O projeto novo nasce com `docs/discovery/` e `docs/adr/` vazios, prontos para as decisões de negócio dele.

## Duas formas de começar
1. **No terminal (agente que lê esta pasta):** "leia `~/projects/demo-base` e crie o projeto X". O agente segue
   `docs/NOVO-PROJETO.md`, que usa `make new-project` (cópia + troca de nomes + portas + git novo). Funciona também sem
   IA: o comando é o mesmo.
2. **Na web (projeto no ChatGPT):** `docs/CHATGPT.md` traz:
   - as instruções para colar no projeto do ChatGPT;
   - o arquivo único de conhecimento, gerado por `make docs-bundle`.

   Com isso, a conversa de planejamento de um projeto novo já parte dos mesmos padrões.

## Consolidação
- A cada bloco, o que foi construído entra em `ARQUITETURA.md` e `PADROES.md` no mesmo PR.
- No fim da v1, um último passo (bloco 13) confere que nenhuma decisão vigente ficou só num ADR.
