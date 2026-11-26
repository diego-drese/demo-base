# Rodada 03: portal do cliente e cadastro

Decisões da rodada 02: `docs/adr/ADR-007` e `ADR-008`. Responda em **Resposta:** e peça "avalie a rodada 03".

## 1. O que o cadastro público da equipe cria? (OD-03, ficou sem resposta)
Agora vale só para `users`, no `apps/web`.
- (a) **Usuário + empresa nova**: quem se cadastra vira Administrador da própria empresa (autosserviço, como o allux).
  A lista de domínios aceitos é global, mantida pelo superadmin. **(recomendado)**
- (b) **Só o usuário**, que entra numa empresa existente pelo domínio do e-mail e fica aguardando aprovação do admin dela.
- (c) Sem cadastro público para a equipe: quem cria empresas é o superadmin, e a equipe entra só por convite. O cadastro
  público fica só no portal.

**Resposta:**

## 2. Portal: como ele sabe de qual empresa é o cliente? (OD-08)
O cliente do seu cliente pertence a uma empresa. O mesmo e-mail pode ser cliente de duas empresas diferentes.
- (a) **Pelo endereço**: cada empresa tem o seu (`<slug>.portal.x` ou um domínio próprio, como `cliente.empresa.com.br`).
  O portal mostra a marca daquela empresa. O e-mail é único por empresa. **(recomendado se o portal é white-label)**
- (b) **Um portal só**: o cliente entra com o e-mail e, se estiver em mais de uma empresa, escolhe qual. Um cadastro por
  pessoa, ligado a várias empresas.
- (c) Pelo caminho: `portal.x/<slug>`.

**Resposta:**

## 3. Login social no portal (OD-09)
- (a) **No base, desligado por configuração**: Google pronto via Socialite, ativado por empresa ou por `.env`. Os outros provedores o projeto acrescenta.
- (b) **Fora do base**: o portal entra com e-mail + senha e link por e-mail. O projeto que precisar acrescenta o social. **(recomendado: menos peso no base)**

**Resposta:**

## 4. O que o usuário do portal já tem no base? (OD-10)
Marque o que deve vir pronto:
- [ ] Convite pela equipe (a equipe cadastra o cliente e ele recebe o link de primeiro acesso) **(recomendado)**
- [ ] Cadastro público no portal (o cliente se cadastra sozinho)
- [ ] Link de acesso por e-mail (sem senha) **(recomendado)**
- [ ] MFA opcional **(recomendado)**
- [ ] Foto
- [ ] Sessões por dispositivo e "não fui eu" **(recomendado)**
- [ ] Permissões por cliente (ex.: o cliente tem um "dono" e "colaboradores" com acessos diferentes)
- [ ] Tela da equipe no `apps/web` para gerir os clientes do portal (listar, convidar, bloquear) **(recomendado)**

**Resposta:**
