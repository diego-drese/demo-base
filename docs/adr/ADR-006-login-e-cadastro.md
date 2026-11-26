# ADR-006 — Formas de entrar e cadastro público

**Status:** ACEITA (com OD-03 em aberto) · **Data:** 2026-11-26 · **Origem:** Diego, rodada 01 (pergunta 7).

- O base traz:
  - e-mail + senha;
  - **link de acesso por e-mail** (seadv2): uso único, 15 minutos, serve também para primeiro acesso e convite;
  - **cadastro público**, com lista de domínios de e-mail aceitos (allux, ADR-015).
- O base **não** traz envio do link por WhatsApp nem login com Google/Microsoft. O projeto que precisar acrescenta.
- O cadastro público pode ser desligado por configuração (`SIGNUP_ENABLED`). O que ele cria numa estrutura multi-empresa
  está em aberto: OD-03.
