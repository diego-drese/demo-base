# ADR-018 — Usuários (e o mínimo de perfis que eles precisam)

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** construção do bloco 5. Base: Users do oka6 + ADR-005/010/017.

## Decisão
- **Usuários é uma tela Resource** (`app/Http/Panel/Resources/Identity/UsersScreen.php`), a primeira de verdade.
  - Campos: nome, e-mail, perfil, página inicial, ativo e foto.
  - Pílulas: Ativos, Aguardando 1º acesso, Inativos, Todos.
  - Filtros: perfil e último acesso.
- **Ninguém é apagado.** Desativa-se:
  - na ficha e em lote;
  - quem foi desativado não entra mais e sai na próxima ação;
  - o histórico continua ligado à pessoa;
  - dá para reativar.
- **Cadastrar manda o link de primeiro acesso** (24 horas). O botão "Reenviar acesso" faz o mesmo para quem perdeu o e-mail.
- **Regras, nas Actions do domínio** (`CreateUser`, `UpdateUser`, `SetUsersActive`):
  - e-mail único;
  - ninguém se desativa nem tira de si o perfil Administrador (evita se trancar para fora);
  - sempre sobra pelo menos um Administrador ativo.
- **Página inicial por pessoa** (o `resource_default_id` do oka6): a tela que abre ao entrar. As opções são o Início e as
  telas registradas em `config/screens.php`. O `?voltar=` continua tendo prioridade.
- **Foto (ADR-005):**
  - o servidor aceita JPG, PNG e WEBP, recorta em quadrado pelo centro e guarda 64 e 256 px em webp (sem o original);
  - disco `AVATARS_DISK`;
  - entregue por `GET /api/v1/avatars/{id}/{tamanho}?v=...` só para quem está logado, com cache longo (o `?v=` muda
    quando a foto muda).
  - O recorte escolhido pela pessoa (componente com recorte) chega no bloco 7, em "Meu perfil".

## O que veio do bloco 6 para cá
A tela tem o campo Perfil e precisa de permissão para abrir. Por isso o mínimo de perfis entrou aqui:
- a tabela `roles` (chave, nome, `is_system`, lista de permissões) e o `users.role_id`;
- o **Administrador**, perfil de sistema que pode tudo (`Gate::before`). O `make admin-create` o atribui;
- `/auth/me` devolve o perfil e as permissões (`["*"]` para o Administrador). O app esconde o que a pessoa não pode;
  a API barra de novo.

Continua no bloco 6:
- a tela de Perfis;
- o catálogo de permissões sincronizado das rotas e das telas;
- os checkboxes agrupados;
- o "exige MFA" por perfil.

## Fica para depois
- "Encerrar sessões" de alguém: bloco 7, junto com as sessões por dispositivo.
- Histórico do que mudou no usuário: bloco 8 (auditoria).
