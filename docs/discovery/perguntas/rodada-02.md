# Rodada 02: o que as respostas da rodada 01 abriram

Decisões da rodada 01: `docs/adr/ADR-001` a `ADR-006`. Responda em **Resposta:** e peça "avalie a rodada 02".

## 1. Quais apps o base traz prontos? (OD-01)
- (a) **`apps/web`** (equipe da empresa) + **`apps/admin`** (superadmin). **(recomendado)**
- (b) (a) + **`apps/portal`** para usuário externo (o cliente da empresa, como a área do cliente do seadv2). Para isso o
  base precisa de um segundo tipo de usuário (o seadv2 usa `ClientUser`, separado de `User`).
- (c) Outro conjunto (dizer qual).

**Resposta:**
B pq nao quero confundir os usuarios, usarios do sistema é users padrao laravel qualquer outro tipo de negocio vai usar outra tabela pra isso e ate derrepente outro modo de se logar
No admin nada de google favebook. Mas nos clientes do meu cliente talvez
## 2. Domínios dos fronts e o cookie (OD-02)
Com cookie, cada front precisa falar com a API **na mesma origem** ou no mesmo domínio-pai.
- (a) **Cada front encaminha `/api` para a API** (Caddy da imagem do front). O cookie é de cada domínio, então a sessão do
  admin fica separada da sessão do app, e o front pode estar em qualquer domínio. **(recomendado)**
- (b) Todos em subdomínios de um só domínio (`app.x`, `admin.x`, `api.x`), com `SESSION_DOMAIN=.x` e uma sessão compartilhada.

**Resposta:**
A
## 3. O que o cadastro público cria? (OD-03)
- (a) **Usuário + empresa nova**: quem se cadastra vira Administrador da própria empresa (autosserviço, como o allux).
  A lista de domínios aceitos é global, mantida pelo superadmin. **(recomendado)**
- (b) **Só o usuário**, que entra numa empresa existente pelo domínio do e-mail (cada empresa cadastra os seus domínios)
  e fica com o perfil padrão dela, ou aguardando aprovação.
- (c) Os dois, escolhido por configuração.

**Resposta:**

## 4. Superadmin pode entrar numa empresa? (OD-04)
- (a) **Sim, como "acesso de suporte"**: ele escolhe a empresa, informa o motivo, recebe um prazo, tudo fica auditado e
  aparece uma faixa avisando no app (allux, ADR-038). **(recomendado)**
- (b) Não: no admin ele só cria e bloqueia empresas e usuários e reseta MFA.

**Resposta:**
A
## 5. Regra de senha (OD-05)
O seadv2 aceita qualquer senha não vazia (ADR-071).
- (a) Configurável, padrão **mínimo de 8 caracteres** e bloqueio de senhas vazadas (`Password::uncompromised`). **(recomendado)**
- (b) Livre, como no seadv2.

**Resposta:**
A
## 6. Banco de dados (OD-06)
Allux, prospek e rodaro usam MySQL 8.4. O seadv2 usa Postgres (por causa dos mapas).
- (a) **MySQL 8.4** como padrão, sem SQL específico do MySQL no base. Assim um projeto pode trocar para Postgres. **(recomendado)**
- (b) Postgres.

**Resposta:**
A
## 7. GitHub (OD-07)
Criar `diego-drese/demo-base` privado e marcado como *template* no GitHub? E as branches `homolog` → `main` com CI, como no seadv2?

**Resposta:**
Sim