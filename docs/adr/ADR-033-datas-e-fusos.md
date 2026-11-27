# ADR-033 — Datas e fusos: banco em UTC, a aplicação mostra no fuso de quem usa

**Status:** ACEITA · **Data:** 2026-11-27 · **Origem:** pergunta do Diego ("o banco é UTC, certo?") e rodada 10.
**Substitui** a correção de fuso do ADR-025 (a conexão do MySQL no horário de Brasília).

## O pedido
- **O banco é sempre UTC.** Não se configura o banco no horário de Brasília nem no da Cidade do México.
- **Um sistema vendido em vários países** não pode ter um registro gravado no horário de Brasília e outro no da
  Argentina: tudo é UTC.
- **Toda data que entra é convertida:** a aplicação sabe de que fuso a data veio e grava em UTC.
- **Para mostrar,** a aplicação decide o fuso: o do `.env`, o da pessoa ou o do cliente.
- **As tarefas agendadas** rodam no relógio UTC; na tela, aparecem no fuso configurado.

## Como era
- O Laravel rodava em `APP_TIMEZONE=America/Sao_Paulo`.
- A conexão do MySQL usava um deslocamento fixo (`-03:00`), calculado uma vez. Num fuso com horário de verão, errava
  metade do ano.
- O front já esperava UTC, mas nunca recebia o fuso: o `configureLocale()` não era chamado.

## Como é
- **Banco e Laravel sempre em UTC, fixos no código:**
  - `config/app.php` tem `timezone => 'UTC'`, sem variável de ambiente;
  - a conexão do MySQL fica em `+00:00`;
  - o `TimezoneTest` barra a troca.
- **O fuso de exibição** é `APP_DISPLAY_TIMEZONE` (padrão `America/Sao_Paulo`; no México, `America/Mexico_City`).
- **Um só ponto de conversão:** `App\Support\Time\LocalTime`.
  - `zone()`: o fuso de quem usa;
  - `fromLocal()`: a hora digitada vira UTC;
  - `toLocal()` e `format()`: para mostrar;
  - `now()`: para "hoje" e "este mês";
  - `dayStart()` e `dayEnd()`: o dia local, em UTC, para filtrar.
- **Fuso por pessoa ou por cliente fica para o projeto** (2b e 2c da rodada). O projeto troca só o `zone()`, com um
  bind no `AppServiceProvider` (ex.: o fuso do perfil da pessoa); o resto do código já passa pelo `LocalTime`.
- **API:**
  - manda os instantes em UTC (ISO com `+00:00`);
  - o `/auth/me` manda `locale.timezone` e `locale.language`, e o app chama o `configureLocale()`;
  - o `/system` manda o fuso de exibição.
- **O que a pessoa digita:**
  - `Field::dateTime` é hora local;
  - `Field::moment()` converte para UTC antes de gravar;
  - ao editar, o campo mostra a hora local (`toLocalInput()`).
- **Data sem hora** (aniversário, vencimento): coluna `date`, sem fuso. "2026-11-24" é 24/11 em qualquer lugar.
- **O que o servidor formata** (telas, CSV, e-mail de aparelho novo, auditoria) sai no fuso de exibição.
- **Filtro por período:** "de 24/11 a 24/11" é o dia local inteiro (0h às 23h59 locais), convertido para UTC.
- **O agendador:**
  - roda no relógio UTC;
  - o que tem hora marcada leva `->timezone(config('app.display_timezone'))`: "backup às 2h" é 2h da manhã no local
    da instalação;
  - o que roda "a cada N minutos" não depende de fuso.
- **Horário comercial das notificações** (8h às 18h): contado no fuso de exibição; o instante sai em UTC.
- **Regra:** nunca grave um Carbon em fuso local. O Eloquent não converte, só formata: um "08:00" de Brasília
  gravado sem `->utc()` vira "08:00 UTC". Foi o defeito que o teste achou no `SendWindow`.

## Dados que já existiam
- Não há conversão (rodada 10, 7b).
- O projeto Demonstração, o único com dados, recomeça do zero (`make fresh`).

## Testes
- `TimezoneTest`:
  - o Laravel e a conexão em UTC;
  - o `CURRENT_TIMESTAMP` do MySQL bate com o Laravel;
  - a hora digitada é gravada em UTC (Brasília e México);
  - a API manda UTC, e o que o servidor formata sai no fuso de exibição;
  - o filtro por dia usa o dia local;
  - o backup é às 2h locais.
- `utils.test.ts`: a tela mostra no fuso que veio do `/me`, e o campo de data e hora mostra a hora local.
