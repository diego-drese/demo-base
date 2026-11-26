# Rodada 06 — Gestão do tema (aparência)

Hoje a casca tem só as cores fixas em `packages/brand/tokens.css`: trocar exige editar o arquivo e fazer deploy.
Não há tela de tema nem modo escuro.

O que os outros projetos têm:
- **seadv2 → "Tema e identidade":**
  - nome do produto e 16 cores (marca, fundos, textos, botão, sucesso/erro…);
  - paletas prontas, prévia ao vivo e contraste checado pela API;
  - logo, logo compacta e ícone;
  - vale na hora para o sistema, as páginas públicas e os e-mails.
- **rodaro → "Aparência":** o mesmo do seadv2, mais as **cores do tema escuro**.
- **rodaro, por pessoa:** cada um escolhe Automático (segue o aparelho), Claro ou Escuro, e a escolha segue a pessoa em
  outro aparelho.

Responda no campo **Resposta:** e peça "avalie a rodada 06".

## 1. Trazer a tela de tema para a casca?
- (a) Sim, no modelo do rodaro: nome, cores do claro **e** do escuro, paletas prontas, prévia ao vivo, contraste
  checado, logo e ícone. **(recomendado)**
- (b) Sim, no modelo do seadv2: só o tema claro.
- (c) Não: as cores continuam no `tokens.css`, trocadas pelo desenvolvedor.

**Resposta:**
A
## 2. Onde fica a tela e quem mexe?
- (a) Na **área da plataforma**, só para o super administrador: a identidade é da instalação, definida na implantação.
- (b) No menu do sistema, em Administração, com uma permissão própria (ex.: `appearance.manage`): o **Administrador do
  cliente** ajusta a marca dele, como no seadv2 e no rodaro. **(recomendado)**

**Resposta:**
B, mas so Super admin, ja vem alguns temas, pode gerar uns 10 temas.
## 3. Modo escuro escolhido por cada pessoa?
- (a) Sim: Automático / Claro / Escuro em "Meu perfil", guardado na pessoa (segue para outro aparelho), como no rodaro.
  **(recomendado, se a resposta 1 for "a")**
- (b) Só o automático, que segue o aparelho, sem escolha.
- (c) Não, só tema claro.

**Resposta:**
A
## 4. O portal do cliente usa o mesmo tema?
- (a) Sim: mesmo nome, cores e logo no portal e nos e-mails dos dois. **(recomendado)**
- (b) O portal tem tema próprio, editado separado.

**Resposta:**
A
## 5. Onde entra na construção?
- (a) Bloco 14 agora, com ADR, receitas e testes, e o `make docs-bundle` gerado de novo. **(recomendado)**
- (b) Fica para quando um projeto precisar.

**Resposta:**
A
---
**Avaliada em 2026-11-26** → ADR-028. Na pergunta 2, a leitura foi: tela em Administração → Aparência, só para o
super administrador, com 10 temas prontos.
