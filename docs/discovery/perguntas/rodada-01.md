# Rodada 01: decisões antes de começar o demo-base

Contexto: `docs/00-PROPOSTA.md` (escopo atual: `docs/01-ESCOPO-V1.md`). Responda no campo **Resposta:** e depois peça "avalie a rodada 01".

## 1. Estrutura do repositório
- (a) **Monorepo pnpm** como seadv2/allux: `apps/api`, `apps/web`, `packages/*`. Facilita vários fronts. **(recomendado)**
- (b) Laravel na raiz + `frontend/` como prospek/rodaro.

**Resposta:**
A
## 2. Multi-empresa (tenancy)
Os projetos variam: seadv2 tem escritório (`office_id`, perfis por escritório), prospek tem `company_id`, allux tem tenancy.
- (a) Base já **multi-empresa**: usuário entra em uma ou mais empresas (membership), perfis por empresa. **(recomendado:
  é mais fácil desligar do que acrescentar depois)**
- (b) Uma empresa só; cada projeto acrescenta se precisar.

**Resposta:**
A
## 3. "Mais de um front, como no allux"
O que você quer dizer exatamente?
- (a) **Vários apps separados** consumindo a mesma API (ex.: `apps/web` equipe, `apps/portal` cliente, `apps/admin`),
  cada um com sua imagem e domínio.
- (b) **Uma SPA com várias áreas/layouts** (equipe, cliente, superadmin), como o seadv2.
- (c) Os dois: estrutura pronta para (a), começando com um app.

**Resposta:**
A
## 4. Autenticação dos fronts
- (a) **Cookie Sanctum + XSRF** (o `http.ts` de seadv2/prospek/rodaro). Mais seguro no navegador, exige mesmo domínio-pai.
- (b) **Token Bearer** (allux), necessário para desktop Tauri, app mobile ou front em outro domínio.
- (c) **Os dois**: cookie para o navegador, token para desktop/mobile. **(recomendado se houver Tauri/app)**

**Resposta:**
C
## 5. Painel do superadmin (plataforma)
- (a) **Tela própria na SPA** (prospek/seadv2), sem licença. **(recomendado)**
- (b) **Laravel Nova** em `admin.*` (allux).

**Resposta:**
A
## 6. Foto do usuário: onde guardar
- (a) Disco configurável (`local` no dev, S3/MinIO em produção), com recorte e redimensionamento no servidor. **(recomendado)**
- (b) Outro (dizer qual).

**Resposta:**
A
## 7. Login
Além de e-mail + senha, o base deve trazer:
- [X] Link de acesso por e-mail (seadv2)
- [ ] Envio do link por WhatsApp (seadv2)
- [ ] Login com Google/Microsoft
- [X] Cadastro público (allux, com domínios de e-mail aceitos)

**Resposta:**
1 e 4
## 8. Nome e onde fica
`demo-base` é o nome definitivo? Vai para o GitHub `diego-drese/<nome>` como repositório *template*?

**Resposta:**
Sim usamos esse nome mesmo demo-base
