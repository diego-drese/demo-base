# ADR-019 — Super administrador

**Status:** ACEITA (OD-17 → a: área "Sistema" dentro do `apps/web`) · **Data:** 2026-11-26 · **Origem:** Diego, durante o bloco 5.
Revê o ADR-010 (Horizon, Pulse e auditoria por permissão) e o ADR-018.

## O pedido
"Os usuários têm uma flag super administrador: se estiver setada, desconsidera as permissões. Para criar um super admin,
precisa ter MFA. Um comando onde eu passo nome e e-mail, cria o super admin e manda um e-mail para ele criar a primeira
senha e ativar o MFA, que é obrigatório. Somente esses usuários têm acesso ao painel administrativo: saúde do sistema,
Horizon, Pulse, auditoria e demais informações do sistema. Somente um super admin pode criar outro super admin."

## Decisão
- **`users.is_superadmin`**:
  - quem tem passa em qualquer permissão (`Gate::before`), sem depender do perfil;
  - a flag não pode ser preenchida por formulário comum (fica fora do `$fillable`).
- **Dois níveis, papéis diferentes:**
  - o **Administrador** é um *perfil* do cliente: cuida de usuários e perfis no dia a dia;
  - o **super administrador** é de quem *mantém o sistema* (a equipe técnica), acima de qualquer perfil.
  - O Administrador não vê o painel do sistema e não cria super administrador.
- **Criação:**
  - `make superadmin NAME="..." EMAIL=...` cria a pessoa sem senha e manda o link de primeiro acesso;
  - no primeiro acesso ela escolhe a senha **e configura o MFA** (TOTP) antes de entrar.
- **MFA obrigatório:** super administrador sem MFA configurado não entra em nada até configurar; com MFA, todo login
  pede o código.
- **Só um super administrador cria outro.** Na tela de Usuários, o campo "Super administrador" só aparece (e só é aceito
  pela API) para quem já é. A regra mora na Action do domínio, não na tela.
- **Painel do sistema, só para super administrador:**
  - saúde do sistema (MySQL, Redis, fila, agendador, disco, versão);
  - Horizon e Pulse;
  - auditoria;
  - backups;
  - demais informações da instalação.
  - Os gates `viewHorizon` e `viewPulse` passam a ser "é super administrador", no lugar das permissões
    `operations.horizon`/`operations.pulse`.
- **O `make admin-create` continua**, para o primeiro Administrador do cliente (perfil, sem MFA obrigatório).

## Onde fica o painel (OD-17, resolvida: opção a)
Diego escolheu a opção a. O painel administrativo é:
- (a) uma **área "Sistema" dentro do `apps/web`**, que só aparece para o super administrador. Uma moldura só, mesmo login.
  **(recomendado)**
- (b) um **app separado** (`apps/admin`, em `admin.<projeto>.localhost`), com login próprio. É o que o ADR-010 tinha tirado.

## Onde entra na ordem de construção
- **Bloco 6:** a flag, o `make superadmin`, o campo na tela de Usuários só para super admin, o Gate.
- **Bloco 7:** o MFA (já estava), obrigatório para super administrador e no primeiro acesso dele.
- **Bloco 8:** a auditoria, dentro do painel.
- **Bloco 10:** o painel do sistema (saúde, Horizon, Pulse, backups).
