# Arquitetura

Como a casca é. Este documento vai para todo projeto que nasce do demo-base e é atualizado a cada bloco construído.
Junto com `PADROES.md` (como fazer), é tudo o que alguém precisa para manter o projeto, com ou sem agente de IA.

## Em uma frase
Uma API Laravel e dois fronts Vue que falam com ela pelo mesmo endereço. A instalação é de um cliente só.

## Stack
| Parte | Tecnologia |
|---|---|
| API | Laravel 13, PHP 8.4, MySQL 8.4, Redis 7 |
| Filas | Horizon (container `worker`) |
| Desempenho | Pulse |
| Agendador | `schedule:work` (container `scheduler`) |
| Fronts | Vue 3 + TypeScript estrito + Tailwind 4 + Pinia + vue-router, Vite |
| Testes | PHPUnit contra MySQL real (`demo_base_testing`), Vitest |
| Estilo | Pint (PHP), `vue-tsc` (TS) |
| Ambiente | Docker + Makefile; nada instalado no host |

## Estrutura
```
apps/
  api/        Laravel: só API em /api/v1 (JSON). Sem telas, exceto Horizon e Pulse.
  web/        App da equipe (usuários da tabela users).
  portal/     Portal do cliente (tabela e login próprios, a partir do bloco 11).
packages/
  api-client/ http.ts: a única forma de um front falar com a API.
  ui/         Componentes padrão (Ui*), usados pelos dois apps.
  brand/      Tema: tokens.css (as cores) e theme.css (Tailwind).
infra/docker/ Imagens de desenvolvimento (php, node) e o banco de teste.
docs/         Esta documentação.
```

## Como o front fala com a API
- O navegador abre o front (`http://demo-base.localhost`). O front encaminha `/api/*` para a API: no dev é o proxy do
  Vite; em produção, o proxy que o projeto escolher. **Front e API têm o mesmo endereço**, então não há CORS.
- Login por **sessão com cookie** (Sanctum) + cookie `XSRF-TOKEN` devolvido no cabeçalho `X-XSRF-TOKEN`. Nenhum token no
  `localStorage`. Tudo isso está no `packages/api-client/src/http.ts`; tela nenhuma chama `fetch` direto.
- Cada front tem o seu cookie (o seu domínio). Por isso a sessão da equipe e a do portal não se misturam.
- O cookie XSRF vem de `/api/sanctum/csrf-cookie` (prefixo trocado em `config/sanctum.php` para ficar dentro de `/api`).

## API
- Rotas por módulo: cada arquivo `apps/api/routes/modules/<modulo>.php` é montado em `/api/v1` (`bootstrap/app.php`).
- Código de negócio em `app/Domain/<Modulo>`; controllers finos em `app/Http/Controllers/Api/V1/<Modulo>`.
- `declare(strict_types=1)` em todo arquivo de `app/`.
- Erros sempre em JSON em `/api/*`. Validação devolve 422 com `errors` por campo, que o `http.ts` transforma em `ApiError`.
- `/up` só responde 200 com MySQL e Redis acessíveis.
- Horizon (`/horizon`) e Pulse (`/pulse`) ficam fechados fora do ambiente local. Abrem com as permissões
  `operations.horizon` e `operations.pulse` (a partir do bloco 6).

## Visual
- A paleta padrão do Tailwind está desligada. Só existem cores semânticas: `bg-page`, `bg-surface`, `text-primary`,
  `text-secondary`, `border-default`, `bg-action text-on-action`, `text-danger`...
- Para mudar a identidade de um projeto, troque `packages/brand/tokens.css`, e mais nada.

## Ambiente de desenvolvimento
Sem portas por projeto. O **NPM local** (Nginx Proxy Manager, o mesmo da produção) é o único na porta 80 e encaminha
pelo nome. `*.localhost` resolve sozinho, sem mexer no `/etc/hosts`.

| Endereço | O quê |
|---|---|
| http://demo-base.localhost | App da equipe. `/api`, `/up`, `/horizon` e `/pulse` seguem para a API |
| http://portal.demo-base.localhost | Portal do cliente |
| http://mail.demo-base.localhost | Mailpit (e-mails do dev) |
| http://localhost:81 | Painel do NPM local (login em `~/.config/npm-local/credentials.env`, gerado no primeiro `make up`) |
| 127.0.0.1:33360 | MySQL, para o PhpStorm (`demo_base` / `secret`). É a única porta publicada |

Como funciona:
- O NPM local fica em `infra/npm-local/compose.yaml`. É um só para todos os projetos (nome e volumes fixos).
- Os endereços do projeto estão em `infra/proxy-hosts.json`. O `make proxy` cadastra pela API do NPM, e o `make up` já faz isso.
- Na rede `public` (a do NPM) só entram os Vites e o Mailpit, com nomes únicos (`demo-base-web`...). API, MySQL e Redis
  ficam na rede interna do projeto.
- Os containers PHP (api, worker, scheduler) usam a mesma imagem. O healthcheck do worker e do agendador confere um
  arquivo de batimento que eles tocam a cada minuto.

## Branches e CI
- Branch de trabalho → PR para a `homolog` → PR da `homolog` para a `main`.
- O CI roda em todo PR e push nessas duas: Pint e testes da API com MySQL real; typecheck, testes e build dos fronts.
- Não gera imagens. Como publicar em produção, cada projeto decide.

## Fora da casca (cada projeto acrescenta se precisar)
Multi-empresa/revenda, cadastro público da equipe, token para app desktop/mobile, WhatsApp, imagens de produção.
