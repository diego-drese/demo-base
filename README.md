# Demo Base

Casca padrão para sistemas de gestão: API Laravel 13 + app da equipe e portal do cliente em Vue 3, com login,
usuários, perfis e permissões, auditoria e componentes prontos. Projetos novos nascem daqui (`docs/NOVO-PROJETO.md`).

## Começar
Só precisa de Docker.
```sh
make setup   # primeira vez
make up      # API em http://localhost:8060, Mailpit em http://localhost:8068
make web     # app da equipe em http://localhost:8061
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
