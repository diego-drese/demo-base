# ADR-008 — Domínios, acesso de suporte, senha, banco e repositório

**Status:** ACEITA; o acesso de suporte caiu com o multi-empresa (ADR-010); domínios no dev pelo NPM local (ADR-014) · **Data:** 2026-11-26 · **Origem:** Diego, rodada 02 (perguntas 2, 4, 5, 6 e 7). Resolve OD-02, OD-04 a OD-07.

- **Domínios (OD-02):** cada front encaminha `/api` para a API pelo Caddy da própria imagem, com `API_UPSTREAM` em runtime.
  O cookie é do domínio do front. Não há `SESSION_DOMAIN` compartilhado nem CORS com credenciais para o navegador; o CORS
  fica aberto só para token (app nativo, ADR-004).
- **Acesso de suporte (OD-04)**, como o ADR-038 do allux:
  - o superadmin escolhe a empresa no `apps/admin`, informa o motivo e o prazo (padrão 60 min, máximo configurável);
  - o `apps/admin` gera um link de uso único que abre o `apps/web` nessa empresa;
  - o `apps/web` mostra uma faixa fixa "Acesso de suporte: <nome>, até HH:MM";
  - o acesso pode ser encerrado antes do prazo, e tudo é auditado (início, fim e as ações feitas no período);
  - a empresa vê os acessos de suporte na própria auditoria.
- **Senha (OD-05):**
  - `PASSWORD_MIN_LENGTH`, padrão 8;
  - `PASSWORD_UNCOMPROMISED`, padrão ligado em produção (desligado nos testes, porque consulta um serviço externo);
  - vale para `users`. O portal usa a mesma regra, salvo decisão do projeto.
- **Banco (OD-06):** MySQL 8.4, sem SQL específico do MySQL. UUID como chave dos modelos de identidade (como no seadv2).
  Testes contra MySQL real (`demo_base_testing`).
- **Repositório (OD-07):**
  - GitHub `diego-drese/demo-base`, privado, marcado como template;
  - fluxo de branches `homolog` → `main`, como no seadv2 (ADR-042 de lá);
  - o CI e as proteções de branch entram com o esqueleto: a proteção depende de existir o check do CI.
