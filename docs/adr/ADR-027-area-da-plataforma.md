# ADR-027 — Área da plataforma com menu próprio

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** decisão da equipe, depois do bloco 12: o menu da área do sistema
é um menu separado. Revê o ADR-024 (menu "Sistema" junto com os outros).

## Decisão
- **Duas áreas com menu próprio no `apps/web`:**
  - o **sistema** (o dia a dia do cliente: Início, Cadastros, Administração);
  - a **plataforma** (do super administrador: Saúde, Backups, Auditoria, e o que cada projeto acrescentar).
- No menu do sistema não há grupo da plataforma. Há o atalho **Plataforma** no rodapé, acima da pessoa, que só
  aparece para quem tem `system.panel`.
- Toda rota em `/plataforma/...` mostra o menu da plataforma. No topo fica o botão **Voltar para o sistema**, e abaixo
  dele uma frase dizendo onde a pessoa está.
- **O botão de voltar é do projeto:** `PLATFORM.back` em `apps/web/src/nav.ts`. Ex.: "Voltar para a empresa"
  (a da sessão), "Voltar ao escritório".
- **Endereços:** `/plataforma/saude`, `/plataforma/backups`, `/plataforma/auditoria` (antes `/sistema/...`).
  `/plataforma` leva à Saúde.
- **A moldura (`UiAppShell`)** não sabe de regra: recebe `nav`, `back`, `note` e `shortcuts`. O `AppLayout` do app
  escolhe a área pelo endereço.
- A proteção continua na API (`system.panel`): o menu só esconde.
