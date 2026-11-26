# Demo Base

Casca padrão para sistemas de gestão: API Laravel 13 + app da equipe e portal do cliente em Vue 3, com login,
usuários, perfis e permissões, auditoria e componentes prontos. Projetos novos nascem daqui (`docs/NOVO-PROJETO.md`).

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
