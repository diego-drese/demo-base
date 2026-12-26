# ADR-008 — Domínios, acesso de suporte, senha, banco e repositório

**Status:** ACEITA; o acesso de suporte caiu com o multi-empresa (ADR-010); domínios no dev pelo NPM local (ADR-014) · **Data:** 2026-11-26 · **Origem:** decisão da equipe. Resolve OD-02, OD-04 a OD-07.

- **Domínios (OD-02):** cada front encaminha `/api` para a API pelo Caddy da própria imagem, com `API_UPSTREAM` em runtime.
  O cookie é do domínio do front. Não há `SESSION_DOMAIN` compartilhado nem CORS com credenciais para o navegador; o CORS
  fica aberto só para token (app nativo, ADR-004).
- **Acesso de suporte (OD-04)**:
  - o superadmin escolhe a empresa no `apps/admin`, informa o motivo e o prazo (padrão 60 min, máximo configurável);
  - o `apps/admin` gera um link de uso único que abre o `apps/web` nessa empresa;
  - o `apps/web` mostra uma faixa fixa "Acesso de suporte: <nome>, até HH:MM";
  - o acesso pode ser encerrado antes do prazo, e tudo é auditado (início, fim e as ações feitas no período);
  - a empresa vê os acessos de suporte na própria auditoria.
- **Senha (OD-05):**
  - `PASSWORD_MIN_LENGTH`, padrão 8;
  - `PASSWORD_UNCOMPROMISED`, padrão ligado em produção (desligado nos testes, porque consulta um serviço externo);
  - vale para `users`. O portal usa a mesma regra, salvo decisão do projeto.
- **Banco (OD-06):** MySQL 8.4, sem SQL específico do MySQL. UUID como chave dos modelos de identidade.
  Testes contra MySQL real (`demo_base_testing`).
- **Repositório (OD-07):**
  - GitHub, privado, marcado como template;
  - fluxo de branches `homolog` → `main`;
  - o CI e as proteções de branch entram com o esqueleto: a proteção depende de existir o check do CI.
