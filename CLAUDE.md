# Instruções para o agente

Projeto nascido do **demo-base**: a casca padrão do Diego (API Laravel + fronts Vue, login, usuários, perfis e
permissões, auditoria, componentes). Antes de mexer em qualquer coisa:
1. `docs/ARQUITETURA.md`: como o projeto é.
2. `docs/PADROES.md`: como fazer cada coisa (receitas). **Siga a receita; se ela estiver errada, corrija a receita no mesmo PR.**
3. A última entrada de `docs/discovery/DIARIO.md` e `docs/17-OPEN-DECISIONS.md`.

## Ambiente
- **Sempre Docker.** Nunca instale PHP, Composer ou Node no host nem sugira isso. Use `make` (`make help`).
- `make up` sobe tudo atrás do NPM local (porta 80): app em http://demo-base.localhost, portal em
  http://portal.demo-base.localhost, e-mails em http://mail.demo-base.localhost. Não publique portas novas (ADR-014).
- Container que fica rodando tem o `tini` como PID 1, na imagem (ADR-036): sem init, os processos órfãos viram zumbis
  até o `Cannot fork`. Vale para a imagem de produção do projeto.
- Testes: `make test` (API contra MySQL real + Vitest). Estilo: `make lint`. Não use `optimize`/`config:cache` no dev.
- Primeiro acesso no dev: `make admin-create EMAIL=...` ou `make superadmin NAME=... EMAIL=...` (o link aparece no terminal e em
  http://mail.demo-base.localhost).
- Permissão nova: na rota (`->permission(...)`) ou no Resource; o catálogo se atualiza sozinho no `make migrate` (ADR-020).
- E-mail sempre pela fila (`->queue()`, Mailable com `ShouldQueue`); o `MailIsQueuedTest` barra o resto.
- Model novo de negócio: `use Audited;` (receita "Auditar um model"). Nada sensível na auditoria.

## Convenções
- **A casca é um guia, não um pacote:** um projeto pode mexer, trocar ou tirar os módulos da base à vontade.
  Tudo passa pela API (um app ou executável no futuro usa a mesma).
- Código e identificadores em inglês; telas, mensagens, documentação e commits em português.
- **A API é construída por domínios** (ADR-016): toda regra de negócio fica numa Action de `app/Domain/<Modulo>/Actions`.
  Controller, tela (Resource), comando e job só chamam. Um módulo só usa de outro os `Ports` e `Events`.
  O `ModuleBoundaryTest` barra o resto. Módulo novo: `make module n=Nome`.
- Tela de lista/cadastro é um Resource (`app/Http/Panel/Resources/<Modulo>`), não uma tela Vue (ADR-015).
- O menu vem da API (ADR-031): a tela declara ícone e grupo no código (Resource ou `menu()` do módulo); não há lista de
  menu no front. Permissão sem rota vai no `permissions()` do módulo.
- Datas (ADR-033): banco e Laravel sempre em UTC; o fuso de quem usa só entra pelo `App\Support\Time\LocalTime`
  (ler o que se digita, mostrar, filtrar por dia). Nunca grave um Carbon em fuso local.
- Cache sempre no Redis, pelo `AppCache` e um grupo em `config/app_cache.php` (ADR-035), limpo onde o dado muda.
  Nunca em arquivo ou banco; nunca a pessoa logada.
- Módulos ligam e desligam em Plataforma → Módulos (ADR-037): o cliente só vê o que foi entregue. Módulo novo nasce
  desligado no cliente; tela Vue de módulo leva `meta.module`, e porta usada por outros tem `whenDisabled()`.
- Toda tela tem a sua ajuda (`resources/manual/<app>/telas/<chave>.md`, ADR-032): tela nova = texto novo.
- `declare(strict_types=1)` em `app/`. Recusa do domínio é `DomainException` com a mensagem para a pessoa.
- Front fala com a API só pelo `@demo-base/api-client`. Componentes só de `@demo-base/ui`. Só cores semânticas.
- Toda regra nova tem teste. Reaproveite o que já existe antes de criar (componente, composable, receita).
- Não invente regra de negócio: na dúvida, registre em `docs/17-OPEN-DECISIONS.md` e pergunte.

## Como o Diego trabalha
- Perguntas vão em arquivo: `docs/discovery/perguntas/rodada-NN.md`, com o campo **Resposta:** em cada uma. Depois ele
  pede "avalie a rodada NN". Decisão vira ADR em `docs/adr/`; o que for vigente entra em `ARQUITETURA.md`/`PADROES.md`.
- Ao terminar uma sessão: registrar no `docs/discovery/DIARIO.md` o que foi feito e o próximo passo.
- Branch de trabalho → PR para a `homolog` → PR da `homolog` para a `main`. Commits terminam com
  `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.

<!-- demo-base:inicio (o script de projeto novo remove este bloco) -->
## Só no demo-base
- Este repositório **é** a casca. Ele não tem regra de negócio: tudo que for de negócio fica para o projeto (ADR-009/010).
- Escopo e ordem de construção: `docs/01-ESCOPO-V1.md`. Decisões: `docs/adr/` (ADR-001 a ADR-037).
- Fontes de código para reaproveitar (ler antes de escrever):
  - `~/projects/seadv2`: identidade, MFA, sessões, auditoria, componentes `Ui*`;
  - `~/projects/rodaro`: Resource (`app/Http/Panel`), `UiRichText`, backup;
  - `~/projects/prospek`: front, tema;
  - `~/projects/allux`: Docker, CI;
  - `~/projects/sulradio/packages/oka6/admin`: a referência de funcionalidade. O sulradio é **congelado**: só leitura.
- **Pedido para criar um projeto novo** ("leia o demo-base e crie o projeto X"): siga `docs/NOVO-PROJETO.md`.
- Mudou a casca? Atualize `ARQUITETURA.md`/`PADROES.md` no mesmo PR: é o que vai para os projetos novos (ADR-013).
<!-- demo-base:fim -->
