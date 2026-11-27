# Rodada 11 — Instalar o sistema como app (PWA): convite e cartão no perfil

**O que já está decidido (pedido do Diego, 2026-11-27):**
- **Ensinar a pessoa a instalar o site como app.**
- **Um convite que aparece de tempo em tempo.**
- **Uma explicação em "Meu perfil".**

**O que existe hoje** (não dá para instalar):
- **Só o service worker do push** (`public/service-worker.js`, ADR-029). Sem o manifesto (`manifest.webmanifest`), o
  navegador não oferece "Instalar".
- **O ícone da instalação** (Administração → Aparência) é guardado com até 256 px. O app instalado precisa de PNG de
  192 px e 512 px.
- **No iPhone, o push só funciona com o app instalado** (Safari 16.4 em diante). Hoje, quem usa iPhone não recebe
  push nenhum.

**O que vimos nos outros projetos:**
- **travacerca:**
  - **o convite** (`InstallInvite.vue`) é um cartão no rodapé, 2,5 s depois de a tela abrir, com o que o aparelho pode
    fazer:
    - Chrome/Edge: "Instalar" (o pedido do próprio navegador);
    - iPhone/iPad: "Como instalar" (Compartilhar → Adicionar à Tela de Início);
    - já instalado: "Ativar avisos".
  - **"Agora não"** guarda no navegador e o convite volta em 7 dias. O convite não aparece no Perfil, na Ajuda nem nas
    Notificações.
  - **Meu perfil → "App no celular e no computador"** (`InstallCard.vue`):
    - "Instalado neste aparelho", o botão Instalar ou os passos de cada aparelho;
    - "Mostrar o convite de novo".
  - O manifesto e os ícones são arquivos fixos em `public/`.
- **rodaro (driver-app):** guarda o pedido do navegador (`beforeinstallprompt`) do mesmo jeito.

Responda no campo **Resposta:** e peça "avalie a rodada 11".
A
## 1. O manifesto (o que faz o navegador oferecer "Instalar")
- (a) **Gerado pela API**, com o nome, as cores e o ícone de Administração → Aparência (ADR-028):
  - `GET /api/v1/brand/manifest.webmanifest?app=web|portal`;
  - a equipe e o portal são dois apps separados no aparelho (nomes "Demo Base" e "Demo Base — Portal");
  - trocou a marca, o app instalado acompanha.
  - **(recomendado: a casca não tem nome nem cor fixos)**
- (b) Um arquivo fixo em `public/` de cada app, editado à mão em cada projeto, como no travacerca.

**Resposta:**
A
## 2. Os ícones do app instalado
- (a) **A API gera os PNG de 192 e 512 px** (e o do iPhone, 180 px) a partir do ícone enviado em Aparência, que passa a
  aceitar até 512 px. Sem ícone enviado, usa um ícone padrão da casca. **(recomendado)**
- (b) Arquivos fixos em `public/icons`, trocados à mão.

**Resposta:**
A, mas tyem que ficar leve essas imagens é possivel?
## 3. O convite: como e quando aparece
- (a) **Como no travacerca:**
  - cartão no rodapé, alguns segundos depois de a tela abrir, nunca o pedido do navegador direto;
  - mostra o que o aparelho pode fazer: Instalar, os passos do iPhone ou, já instalado, "Ativar avisos";
  - "Agora não" faz voltar em **7 dias** (guardado no navegador);
  - não aparece em Perfil, Ajuda, Notificações nem nas telas de entrar;
  - nos dois apps.
  - **(recomendado)**
- (b) O mesmo, com outro intervalo (diga quantos dias).
- (c) Só uma vez; depois, só pelo perfil.

**Resposta:**
A
## 4. O "Agora não" fica guardado onde?
- (a) **No navegador** (por aparelho): no celular, a pessoa pode querer o app e no computador não. **(recomendado)**
- (b) Na conta da pessoa (vale em todos os aparelhos).

**Resposta:**
A
## 5. Meu perfil
- (a) **Um cartão "App no celular e no computador"**, nos dois apps:
  - diz se o app está instalado neste aparelho;
  - mostra o botão Instalar ou os passos (iPhone, Android, computador);
  - tem "Mostrar o convite de novo".
  - Fica junto do cartão de Notificações.
  - **(recomendado)**
- (b) Só um texto na ajuda (central de ajuda), sem cartão.

**Resposta:**
A
## 6. Convite e push juntos?
- (a) **Juntos, como no travacerca:** quem já instalou e não ligou o push vê "Ativar avisos" no mesmo cartão. No
  iPhone, o convite explica que o aviso no celular depende de instalar. **(recomendado: são uma coisa só para a
  pessoa)**
- (b) Separados: o convite só fala de instalar.

**Resposta:**
A
## 7. O app instalado abre onde?
- (a) **No Início** (`/`), com a janela sem barra de endereço (`standalone`). O ícone também oferece atalhos (o menu do
  ícone no Android e no computador) para as telas que o projeto escolher, vazios na casca. **(recomendado)**
- (b) Na última tela aberta.

**Resposta:**
A
## 8. Funcionar sem internet?
- (a) **Não, por enquanto:** o app instalado precisa de internet, como o site. Sem rede, mostra uma tela "Sem conexão"
  em vez da página de erro do navegador. **(recomendado: guardar dados no aparelho é outro projeto)**
- (b) Guardar as telas já abertas para ver sem rede.

**Resposta:**
A
## 9. Quando?
- (a) **Bloco 20 agora**, com:
  - ADR;
  - a receita "Mudar o convite de instalação";
  - a ajuda das telas (perfil e manual);
  - testes;
  - levar para o Demonstração.
  - **(recomendado)**
- (b) Depois.

**Resposta:**
---
**Avaliada em 2026-11-27** → ADR-034 (bloco 20). Sobre o peso dos ícones (pergunta 2): cada PNG é gerado uma vez
por versão da aparência e comprimido; ficam entre 4 e 10 KB.
