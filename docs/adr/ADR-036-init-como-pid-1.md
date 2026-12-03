# ADR-036 — Todo container que fica rodando tem um init (tini) como PID 1

**Status:** ACEITA · **Data:** 2026-12-02 · **Origem:** incidente em produção no Prospek (2026-11), revisto no
demo-base para os projetos novos já nascerem certos.

## O que aconteceu no Prospek
- O agendador rodava `php artisan schedule:work` como PID 1, sem init.
- Uma tarefa com `->runInBackground()` a cada minuto vira `(comando ; php artisan schedule:finish ...) &` num `sh -c`:
  o subshell fica órfão e é adotado pelo PID 1. O PHP nunca chama `wait()` para ele, e ele fica **zumbi**.
- Em duas semanas eram 9.251 zumbis. O container chegou no limite de processos e toda tarefa passou a falhar com
  `sh: 1: Cannot fork`.

## Como estava no demo-base
- PID 1 de cada container: `frankenphp` (api), `php artisan horizon` (worker), `php artisan schedule:work`
  (scheduler), `node` do pnpm (web, portal). Nenhum recolhe órfãos.
- Hoje não há `runInBackground` e os filhos (Horizon, `schedule:run`, mysqldump do backup, Vite) são esperados por quem
  os criou: o ambiente local, de pé há 4 dias, tinha 0 zumbis.
- Mas basta um órfão por ciclo para acumular: `runInBackground`, um `&` num comando, um processo morto por tempo
  (o `sh` do `mysqldump | gzip` do backup) ou um filho de healthcheck. Reproduzido com a imagem: um órfão por segundo
  com PHP (ou Node) como PID 1 deu 213 zumbis em 3,5 minutos; com o tini, 0.

## Decisão
- **Todo container que fica rodando tem um init como PID 1: o `tini`, instalado na imagem.** Vale para as imagens de
  dev (`infra/docker/php` e `infra/docker/node`) e para a imagem de produção que cada projeto montar (ADR-013).
- `ENTRYPOINT ["/sbin/tini", "--", "<entrypoint de antes>"]`. **Trocar o ENTRYPOINT zera o CMD herdado da imagem
  base:** declare o CMD de novo no mesmo estágio.
- Fica na imagem, e não no `init: true` do compose, para valer em qualquer forma de deploy (compose, Swarm, `docker
  run`). Onde a imagem já tem o tini, não use também o `init: true`.
- Já são seguros: tini, dumb-init, s6 ou supervisord como PID 1. Imagens de terceiros (MySQL, Redis, Mailpit, NPM) não
  criam órfãos e ficam como estão.
