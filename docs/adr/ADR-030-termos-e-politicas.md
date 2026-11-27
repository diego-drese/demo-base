# ADR-030 — Central de termos e políticas

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** Diego, rodada 08.

## O pedido
- Uma central de termos e políticas que qualquer front usa.
- Versão publicada é imutável. Mudou o texto, nasce outra versão, e quem tinha aceitado precisa aceitar de novo no
  próximo acesso.
- Cada front pode ter os seus documentos.
- Ao publicar, avisar quem aceitou a versão anterior: mostrar o total de impactados e deixar escolher os canais (padrão:
  e-mail e push).
- Tudo pela fila.

## Respostas da rodada 08 (todas "a")
1. **Quem publica:** o super administrador, em Plataforma → Termos e políticas.
2. **Documentos:**
   - uma lista livre: nome, endereço público, para qual front vale (equipe, portal ou os dois) e se o aceite é
     obrigatório ou só informativo;
   - já vêm, como rascunho, "Termos de uso" e "Política de privacidade" para os dois fronts.
3. **Ciclo:** rascunho → publicada. O rascunho se edita; publicar congela e vale na hora.
4. **Quem aceita:** todo mundo do front, inclusive quem nunca aceitou. Sem aceitar, não usa o sistema.
5. **Quem recusa:** "Não aceito" faz sair. No próximo login a tela aparece de novo.
6. **Prova:** quem (com o nome e o e-mail do momento), qual versão, quando, IP e aparelho. Tem lista com exportar, e
   nada se apaga.
7. **Página pública:** `/termos/{endereço}`, sem login, com as versões anteriores.
8. **Aviso:** o total antes de publicar e os canais (e-mail e push marcados; o sino sempre vai). O envio sai pela fila,
   em lotes.
9. **Bloco 16.**

## Como é
- **Os fronts são configuração** (pedido do Diego depois do bloco 16), em `config/terms.php`:
  - hoje: **Equipe** (`equipe`, conta `user`) e **Portal** (`portal`, conta `portal_user`), e cada documento vale para
    um deles ou para **Todos**;
  - num projeto com um app do Windows, por exemplo: Equipe, Portal, Cliente web e Cliente Windows, ou Todos;
  - cada app manda o cabeçalho `X-Front` (`setFront('equipe')` no `main.ts`), porque dois apps podem ter o mesmo tipo de
    conta; sem o cabeçalho, vale o primeiro front daquele tipo de conta;
  - o aceite guarda de qual front veio. Nas telas e na auditoria aparece o nome ("Todos"), nunca a chave.
- **Seed dos modelos do prospek** (`make terms-seed`, também no `make setup` e no `make fresh`):
  - um "Termos de uso" por front (a equipe tem um modelo próprio) e uma "Política de privacidade" para Todos, como
    rascunho;
  - os textos ficam em `apps/api/resources/terms/*.md`, com `{produto}` trocado pelo nome da instalação;
  - rodar de novo só cria o que falta (ex.: depois de acrescentar um front).
- **Texto em Markdown** (pedido do Diego depois do bloco 16):
  - o editor é uma caixa de texto (`Field::markdown`), com a sintaxe explicada embaixo;
  - a versão guarda o Markdown, e a API entrega o HTML (`TermsText::html()`: `Str::markdown` com o HTML digitado
    escapado, mais `SafeHtml`) e o `markdown` original, para um app que renderize o seu;
  - o que já estava gravado em HTML foi convertido por uma migration.
- **Módulo `Terms`:**
  - tabelas `term_documents`, `term_versions` (`number` nulo = rascunho) e `term_acceptances`;
  - quem aceitou é guardado como tipo + id, sem chave estrangeira para o Identity.
- **Imutável no model:**
  - a versão publicada recusa mudar e apagar; só o contador de avisados anda;
  - o aceite recusa mudar e apagar;
  - documento publicado não se exclui, e o endereço público não muda.
- **Bloqueio na API, não só no front:**
  - o middleware `EnsureTermsAccepted` responde 403 `terms_pending` em toda rota logada enquanto houver termo
    obrigatório pendente;
  - ficam liberadas: "quem sou eu", sair, MFA, preferências e as próprias rotas dos termos;
  - um app ou executável no futuro recebe o mesmo código;
  - a sessão guarda a assinatura das versões já conferidas: só consulta de novo quando algo é publicado (as versões em
    vigor ficam no cache).
- **Porta `Terms\Ports\PendingTerms`:** o `auth/me` traz `terms_pending`, e o front leva para `/termos/aceitar` (guard
  do router e evento `TERMS_REQUIRED_EVENT` do api-client).
- **Aviso:**
  - `PublishVersion` põe o `AnnounceVersionJob` na fila;
  - ele separa quem aceitou uma versão anterior em lotes de 200, cada um num `AnnounceVersionBatchJob`;
  - os lotes chamam o `Notifier` com o tipo `terms.updated`, que não é crítico: e-mail e push esperam o horário
    comercial.
- **Portas que mudaram:**
  - `Notifier::notify()` ganhou `$channels`, para escolher os canais na hora;
  - `Notifier::channels()` lista os canais da instalação (o push só com as chaves VAPID);
  - `People` ganhou `active()` e `countActive()`.
- **Telas:**
  - Resources `termos` (documentos, com as ações Editar rascunho, Publicar versão, Ver aceites e Descartar rascunho) e
    `termos-aceites` (a prova, com exportar);
  - no `@demo-base/auth`: `TermsAcceptView` e `TermsView` (a página pública), as mesmas nos dois apps;
  - no `@demo-base/ui`: `UiRichContent`, que mostra o HTML já limpo pelo `SafeHtml`.
