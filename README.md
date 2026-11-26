# Demo Base

Casca padrão para sistemas de gestão: API Laravel 13 + app da equipe e portal do cliente em Vue 3, com login,
usuários, perfis e permissões, auditoria e componentes prontos.

<!-- demo-base:inicio (esta seção some do README dos projetos criados com make new-project) -->
## Usar a casca a partir de outro projeto (instrução para o agente)
Projetos novos nascem daqui (`docs/NOVO-PROJETO.md`).
Copie e cole no agente (Claude Code, no terminal), trocando o que está entre `< >`.

**Criar um projeto novo:**
```text
Leia ~/projects/demo-base e crie o projeto "<Nome do Produto>" (slug <meu-slug>) em ~/projects/<meu-slug>,
seguindo ~/projects/demo-base/docs/NOVO-PROJETO.md do começo ao fim.
- Antes de qualquer coisa, leia ~/projects/demo-base/CLAUDE.md, docs/ARQUITETURA.md e docs/PADROES.md.
- Crie com: cd ~/projects/demo-base && make new-project SLUG=<meu-slug> NAME="<Nome do Produto>" DEST=~/projects/<meu-slug>
- No projeto novo: make setup, make up e make test. Só siga se os testes passarem; se falhar, me mostre o erro.
- Faça o primeiro commit. Não crie o repositório no GitHub nem dê push sem eu pedir.
- <Apague o portal do cliente / Mantenha o portal>. <Tire o exemplo Contatos com make remove-example / Mantenha o exemplo>.
- Depois, abra a rodada 01 de perguntas de negócio em docs/discovery/perguntas/rodada-01.md, sem perguntar de novo o que
  a casca já resolve (está em docs/ARQUITETURA.md). Eu respondo no arquivo e peço "avalie a rodada 01".
```

**Trazer o padrão para um projeto que já existe** (sem recriar):
```text
Este projeto deve seguir o padrão da casca ~/projects/demo-base (só leitura: não altere nada lá).
Leia ~/projects/demo-base/CLAUDE.md, docs/ARQUITETURA.md, docs/PADROES.md e docs/02-COMPONENTES.md.
Compare com este projeto e me entregue, num arquivo docs/discovery/perguntas/rodada-01.md (com o campo **Resposta:** em
cada item), o que muda para ficar no padrão: domínios da API, telas Resource, componentes Ui*, login/MFA/sessões,
permissões, auditoria, Docker/Makefile/NPM local e CI. Para cada item: o que existe hoje, o que a casca faz, o esforço e
a sua recomendação. Não mude código antes de eu responder.
```

Para planejar antes no ChatGPT: `docs/CHATGPT.md`.
<!-- demo-base:fim -->

## Começar
Só precisa de Docker. A porta 80 fica com o NPM local, compartilhado entre os projetos (`docs/ARQUITETURA.md`).
```sh
make setup   # primeira vez
make up      # http://demo-base.localhost (equipe), http://portal.demo-base.localhost, http://mail.demo-base.localhost
make test    # testes da API (MySQL real) e dos fronts
make help    # todos os comandos
```

## Documentação
| Arquivo | Para quê |
|---|---|
| `docs/ARQUITETURA.md` | Como o sistema é |
| `docs/PADROES.md` | Como fazer cada coisa (receitas) |
| `docs/01-ESCOPO-V1.md` | O que a casca traz |
| `docs/02-COMPONENTES.md` | Componentes de tela |
| `CLAUDE.md` | Instruções para agentes de IA |
