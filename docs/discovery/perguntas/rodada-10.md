# Rodada 10 — Datas: banco em UTC, a aplicação mostra no fuso de quem usa

**O que já está decidido (pedido do Diego, 2026-11-27):**
- **O banco guarda sempre em UTC.** Não se configura o banco no horário de Brasília nem no da Cidade do México.
- **A aplicação converte** para o fuso de quem vê.

**Como está hoje** (não é assim):
- **O Laravel grava no horário de Brasília:**
  - `config/app.php` tem `timezone = APP_TIMEZONE`, com padrão `America/Sao_Paulo`.
  - `config/database.php` põe a conexão do MySQL no mesmo fuso (`-03:00`). Fizemos isso no bloco 7 (ADR-025), para
    corrigir as "horas 3 h adiantadas" das datas que o MySQL preenche sozinho (`useCurrent()`).
- **O deslocamento é calculado uma vez**, quando a configuração carrega:
  - num fuso com horário de verão, fica errado metade do ano;
  - um worker que roda há dias não percebe a mudança.
- **O front já espera UTC:** `packages/ui/src/utils/dates.ts` lê "data sem fuso" como UTC e mostra no fuso da
  instalação. Mas o `configureLocale()` nunca é chamado: o front usa sempre o padrão `America/Sao_Paulo`.
- **O mesmo `config('app.timezone')` serve para duas coisas**, que vão ter de se separar:
  - **gravar:** `Field::moment()` lê a data e hora digitada na tela;
  - **mostrar:**
    - as telas de Auditoria, Termos, Aceites e Permissões;
    - a exportação em CSV;
    - o e-mail de "novo acesso" (`LogIn`);
    - o horário comercial das notificações (`SendWindow`);
    - o painel do sistema.
- **O agendador** (`routes/console.php`): backup às 02:00, limpeza às 03:30, monitor às 06:00. Hoje é horário de
  Brasília; com o Laravel em UTC, viraria 23h, 0h30 e 3h no horário de Brasília.

Responda no campo **Resposta:** e peça "avalie a rodada 10".

## 1. Banco e Laravel
- (a) **Sempre UTC, fixo no código:**
  - `app.timezone = 'UTC'`, sem variável de ambiente para trocar;
  - a conexão do MySQL em `+00:00`;
  - um teste barra se alguém mudar.
  - **(recomendado: é o que você pediu, e ninguém "conserta" mudando o `.env`)**
- (b) UTC por padrão, mas com `APP_TIMEZONE` para trocar.

**Resposta:**
Quando pegamos a data de algum lugar a aplicação deve tratar e saber qual fuso é. e sempre inserir em UTC. O banco é UTC. a aplicaçao deve trabalhar no fuso escolhido 
Se eu precisar mudar o timezone. Imgine que vendo meu sistema em multi pais. Nao posso salvar a data de Brasilia no banco e outro resgitros No horaio da argentina. Tudo é UTC.
As crons elas rodam no UTC. mas wquando vejo na aplicacao rodou no horario ou configurado no .env ou um variavel do user ou do cliente ai a aplicao vai decidir
## 2. O fuso de exibição: de onde vem?
- (a) **Um fuso da instalação no `.env`**, `APP_DISPLAY_TIMEZONE=America/Sao_Paulo`:
  - um projeto no México põe `America/Mexico_City`;
  - a API manda o fuso no `/system` e no `/me`, e o front chama o `configureLocale()` (hoje nunca chamado);
  - o servidor usa o mesmo fuso no que ele mesmo formata (CSV, e-mail, telas).
  - **(recomendado para agora)**
- (b) (a) e também **um fuso por pessoa**, escolhido no perfil, com o da instalação como padrão. Serve para uma equipe
  espalhada em vários países. É mais trabalho: o e-mail e o CSV passam a sair no fuso de quem recebe.
- (c) O fuso do navegador de quem usa (`Intl`), sem configurar nada. Isso confunde quando o servidor formata (CSV,
  e-mail) e quando o computador está com o fuso errado.

**Resposta:**
A, ocoes b e c ficam para a aplicao que usará essa casca 
## 3. A data e hora digitada na tela
Quando alguém digita "24/11/2026 14:30" num campo `Field::dateTime`, essa hora é do fuso de exibição.
- (a) **A API converte para UTC antes de gravar** (`Field::moment()` lê no fuso de exibição e devolve em UTC), e a
  tela recebe de volta em ISO com o fuso. **(recomendado)**
- (b) O front converte e manda em UTC.

**Resposta:**
A
## 4. Data sem hora (aniversário, vencimento)
- (a) **Continua sem fuso:** a coluna é `date`, guarda "2026-11-24" e mostra "24/11/2026" em qualquer lugar (o front
  já faz assim). **(recomendado)**
- (b) Guardar como data e hora em UTC.

**Resposta:**
A
## 5. O agendador (backup às 2h etc.)
- (a) **No fuso de exibição:** `->timezone(config('app.display_timezone'))` nas tarefas com horário marcado. "2h" é
  2h da manhã no local da instalação. **(recomendado)**
- (b) Em UTC: os horários do `routes/console.php` passam a ser escritos em UTC.

**Resposta:**
A
## 6. O horário comercial das notificações (8h às 18h)
- (a) **No fuso de exibição**, como hoje. **(recomendado)**
- (b) No fuso de cada pessoa (só faz sentido com o 2b).

**Resposta:**
A
## 7. Os dados que já existem
Hoje só o projeto Demonstração tem dados (gravados no horário de Brasília, -3 h).
- (a) **Uma migration converte** todas as colunas de data e hora (+3 h), para quem já tem banco. Ela roda uma vez e
  confere o fuso antigo pelo `.env`. Assim o Demonstração continua valendo. **(recomendado)**
- (b) Não converter: o Demonstração recomeça do zero (`make fresh`).

**Resposta:**
B
## 8. Testes
- (a) **Testes que barram:**
  - o Laravel e a conexão fora de UTC;
  - uma data gravada pelo MySQL (`useCurrent()`) e outra pelo Laravel que não batem;
  - a tela que não mostra no fuso de exibição;
  - a data digitada que não é gravada em UTC.
  - **(recomendado)**
- (b) Só o primeiro.

**Resposta:**
A
## 9. Quando?
- (a) **Bloco 19 agora**, antes de qualquer projeto de verdade ter dados, com:
  - ADR (que substitui a correção de fuso do ADR-025);
  - a receita "Datas e fusos" no `PADROES.md`;
  - o passo no `NOVO-PROJETO.md` ("escolha o `APP_DISPLAY_TIMEZONE`");
  - levar a correção para o Demonstração.
  - **(recomendado)**
- (b) Depois.

**Resposta:**
A
---
**Avaliada em 2026-11-27** → ADR-033 (bloco 19).
