# ADR-022 — Auditoria

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** construção do bloco 8, no modelo do seadv2 (ADR-088 de lá),
simplificado. Detalha o ADR-010 (o que entra) e o ADR-019 (só o super administrador vê).

## O que fica registrado
Cada evento guarda:
- **quem**: a pessoa, ou "Sistema" quando ninguém está logado (tentativa de entrar, comando, fila);
- **quando**, **de onde**: origem (sistema web, comando, tarefa em segundo plano), IP e navegador;
- **o quê**: a ação e o registro (tipo, número e o nome do momento);
- **antes → depois** de cada campo alterado, e os detalhes (aparelho, motivo, quantidade...).

Entram:
- **acessos**: entrou (senha ou link), tentativa recusada (com o e-mail digitado), saiu, trocou ou definiu a senha,
  ligou/desligou/zerou o MFA, usou um código de recuperação, sessões encerradas, "não fui eu";
- **mudanças** em todo model com o trait `Audited`: hoje usuário e perfil (as permissões do perfil aparecem como o que
  saiu e o que entrou);
- **exportação** de qualquer lista, com a tela, o formato e os filtros.

Nunca entram: senha, segredos, tokens, códigos de recuperação (`AuditLogger::sensitive`). O "último acesso" também não,
porque muda a cada login.

## Como é feito
- Tabela `audit_events`, sem chave estrangeira: o evento sobrevive à exclusão do registro e da pessoa.
- **Só inclusão:** o model recusa alterar e apagar. Os antigos saem pelo `model:prune` diário, depois de
  `AUDIT_RETENTION_DAYS` dias (padrão 365).
- A gravação fica no núcleo comum (`app/Domain/Shared/Audit`: `AuditLogger` e o trait `Audited`), porque todo módulo
  audita. A leitura (rótulos, histórico) é o módulo `Audit`.
- Falha ao gravar a auditoria não derruba a ação: vai para o log.
- Os rótulos (ações, tipos, campos, valores) ficam em `config/audit.php`.

**Mais simples que o seadv2:** sem hash por linha nem `audit:verify`, sem gatilho no banco, sem id de correlação. O
projeto que precisar de trilha à prova de adulteração acrescenta.

## Onde se vê (só super administrador, habilidade `system.panel`)
- **Sistema → Auditoria** (Resource `auditoria`):
  - pílulas Tudo / Acessos / Alterações;
  - filtros por quem, o quê e quando; busca por nome, registro ou IP;
  - ficha com o antes → depois;
  - exportar.
- **Histórico** na ficha de qualquer tela Resource cujo model usa `Audited`: os 50 eventos mais recentes e o link
  "Abrir na Auditoria", já filtrado no registro. Componente `UiAuditHistory`.
- O Administrador do cliente não vê nada disso. `system.*` não é permissão de perfil e não entra no catálogo.

## Correção junto (bloco 7)
Login novo agora sempre pede o código do MFA. Antes, a marca "já passou pelo código" de uma sessão anterior no mesmo
navegador sobrevivia ao login. Achado na conferência no Chrome; há um teste para isso.
