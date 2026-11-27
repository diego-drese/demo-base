# ADR-034 — Instalar o sistema como app (PWA): convite e cartão no perfil

**Status:** ACEITA · **Data:** 2026-11-27 · **Origem:** pedido do Diego e rodada 11. Base: o InstallInvite e o
InstallCard do travacerca.

## O pedido
- **Ensinar a pessoa a instalar o site como app.**
- **Um convite** que aparece de tempo em tempo.
- **Uma explicação** em "Meu perfil".

## Como era
- Só havia o service worker do push (ADR-029). Sem manifesto, o navegador não oferecia "Instalar".
- No iPhone, o push só funciona com o app instalado, então ninguém de iPhone recebia push.

## Como é
- **O manifesto vem da API**, com a aparência da instalação (ADR-028):
  - endereço: `GET /api/v1/brand/manifest.webmanifest?app=web|portal`, sem login;
  - nome, cores e ícones vêm de Administração → Aparência;
  - a equipe e o portal são dois apps no aparelho ("Demo Base" e "Demo Base — Portal");
  - nome, descrição e atalhos do ícone ficam em `config/pwa.php` (os atalhos vêm vazios na casca);
  - o app abre no Início (`/`), em janela própria (`standalone`).
- **Os ícones são PNG gerados pela API** (`GET /api/v1/brand/app-icon/{192|512|apple-180|maskable-512}.png`):
  - saem do ícone enviado em Aparência, que agora aceita até 512 px;
  - sem ícone enviado, sai o ícone padrão (o "D" do favicon) na cor da marca;
  - **leves:** cada um é gerado uma vez por versão da aparência, guardado em disco e comprimido ao máximo (de 4 a
    10 KB);
  - com `?v=` da versão, ficam um ano no cache do navegador; trocou a aparência, a versão muda e os velhos são
    apagados;
  - o do iPhone e o "maskable" (que o Android recorta em círculo) têm fundo opaco e margem.
- **O service worker é registrado ao abrir o app** (`startInstall()` no `main.ts`). Sem internet, abrir uma página
  mostra "Sem conexão" com "Tentar de novo". Nada fica guardado no aparelho (rodada 11, 8a).
- **O convite** (`InstallInvite`, na moldura dos dois apps):
  - é um cartão no rodapé, 2,5 s depois de a tela abrir, nunca o pedido do navegador direto;
  - mostra o que o aparelho pode fazer:
    - **Instalar**, no Chrome e no Edge;
    - **Como instalar**, no iPhone e no iPad (Safari → Compartilhar → Adicionar à Tela de Início);
    - **Ativar avisos**, se o app já está instalado e o push está desligado neste aparelho.
  - "Agora não" esconde o convite por **7 dias** (`INVITE_DAYS`), guardado **no navegador**: cada aparelho decide;
  - não aparece em Perfil, Notificações e Ajuda.
- **Meu perfil → "App no celular e no computador"** (`InstallCard`, nos dois apps):
  - diz se o app está instalado neste aparelho;
  - mostra o botão Instalar ou os passos de cada aparelho (iPhone, Android, computador);
  - tem "Mostrar o convite de novo".
- **Ajuda:** a página "Instalar como app" no manual dos dois apps, ligada a partir do perfil e das notificações.

## Testes
- `InstallAppTest`:
  - o manifesto de cada app, sem login;
  - os quatro ícones no tamanho certo e com menos de 40 KB, mesmo sem ícone enviado;
  - cada ícone é gerado uma vez por versão e acompanha o ícone enviado.
- `install.test.ts`:
  - o convite em cada aparelho (Chrome, iPhone, já instalado);
  - o "Agora não" por 7 dias e "Mostrar o convite de novo";
  - as telas em que o convite não aparece;
  - o cartão do perfil.
