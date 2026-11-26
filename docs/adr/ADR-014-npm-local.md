# ADR-014 — NPM local: endereços `*.localhost` no lugar de portas

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** Diego ("e se usássemos um NPM localmente para não precisar subir
essas portas? Já vemos como funciona em produção"). Revê o ADR-008 (domínios) e o ADR-013 (portas do projeto novo).

## Decisão
- No dev, o **Nginx Proxy Manager** é o único na porta 80, como em produção. Cada projeto tem endereços pelo nome:

  | Endereço | Vai para |
  |---|---|
  | `http://<slug>.localhost` | Vite do app da equipe, que encaminha `/api`, `/up`, `/horizon` e `/pulse` para a API |
  | `http://portal.<slug>.localhost` | Vite do portal (encaminha `/api`) |
  | `http://mail.<slug>.localhost` | Mailpit |

- `*.localhost` resolve sozinho para a máquina (macOS, Chrome, Safari, Firefox, curl), por IPv4 e IPv6. Não se mexe no
  `/etc/hosts`.
- **O NPM local é um só para todos os projetos**: `infra/npm-local/compose.yaml`, com nome (`npm-local`) e volumes fixos.
  Qualquer projeto que o suba reaproveita a mesma instância.
  - Painel em `http://localhost:81`.
  - Credenciais geradas por máquina no primeiro `make proxy-up`, com senha aleatória, em
    `~/.config/npm-local/credentials.env` (fora do git, permissão 600). Nenhuma senha no repositório: a primeira versão
    tinha uma senha padrão no compose, o GitGuardian acusou e ela foi trocada no mesmo dia (o NPM local foi recriado).
- **Os endereços não são cadastrados à mão:**
  - `make proxy` lê `infra/proxy-hosts.json` e cadastra ou atualiza pela API do NPM, com websocket ligado para o
    recarregamento automático do Vite;
  - `make up` já chama o `make proxy`.
- **Rede `public`** (a mesma da produção), com dois cuidados:
  - só entram nela o que o NPM precisa alcançar (os Vites e o Mailpit), com nomes únicos por projeto (`<slug>-web`,
    `<slug>-portal`, `<slug>-mail`);
  - a API, o MySQL e o Redis ficam só na rede interna do projeto. Assim, dois projetos nunca disputam o nome `api`.
- **Portas publicadas:** só o MySQL, em `127.0.0.1` (para o PhpStorm). O `make new-project` escolhe uma porta livre a
  partir de 33361. API, Redis e Mailpit não publicam porta.
- Os Vites viram serviços fixos do compose (`web`, `portal`), e `make up` sobe tudo. Os comandos `make web`/`make portal` saem.

## Consequências
- O dev reproduz a produção: navegador → NPM → front → `/api` → API. Problemas de proxy, cookie e cabeçalho aparecem antes
  do deploy.
- Projeto novo não escolhe portas, só o nome.
- Os projetos antigos (seadv2, prospek, allux...) continuam com as portas deles e podem migrar quando quiserem; os dois jeitos convivem.
- Conferido em 2026-11-26:
  - os nove endereços respondem pela porta 80 (app, API, `/up`, Horizon, Pulse, cookie XSRF, portal, API do portal, Mailpit);
  - o websocket do Vite responde `101`;
  - IPv6 respondendo;
  - só o MySQL e o NPM publicam porta.
