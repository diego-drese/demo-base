# Criar um projeto novo a partir do demo-base

Roteiro para o agente do terminal (ou para fazer à mão). Pedido típico: "leia `~/projects/demo-base` e crie o projeto
**Loja do João** em `~/projects/loja-joao`". Decisão: ADR-013.

## 1. Confirmar os dados
Pergunte só o que faltar no pedido:
- **slug**: minúsculas e hífen (`loja-joao`). Vira o nome da pasta, dos pacotes (`@loja-joao/web`) e do banco (`loja_joao`).
- **nome do produto**: como aparece nas telas e e-mails ("Loja do João").
- **pasta**: o padrão é `~/projects/<slug>`.
- **faixa de portas**: um dígito livre. Para conferir:
  ```sh
  grep -rhoE '80[0-9]0' ~/projects/*/compose.yaml | sort -u    # faixas já usadas
  lsof -nP -iTCP -sTCP:LISTEN | grep -E ':80[0-9]0 '            # portas em uso agora
  ```
  Em 2026-11-26 estavam usadas as faixas 2, 3, 4, 5, 6 (demo-base) e 9.

## 2. Criar
```sh
cd ~/projects/demo-base
make new-project SLUG=loja-joao NAME="Loja do João" DEST=~/projects/loja-joao PORTS=7
```
O comando:
- copia o código e a documentação viva;
- troca os nomes e as portas;
- cria o `docs/discovery`, o `docs/adr` e o `17-OPEN-DECISIONS.md` vazios;
- inicia um git novo.

Ele **não** leva `.git`, dependências instaladas nem o histórico de decisões do demo-base.

## 3. Subir e conferir
```sh
cd ~/projects/loja-joao
make setup && make up && make test
make admin-create EMAIL=fulano@empresa.com.br
make web       # http://localhost:80X1
```

## 4. Repositório
- Primeiro commit: "Projeto criado a partir do demo-base (<data>)".
- GitHub, **só com o ok do Diego**: `gh repo create diego-drese/<slug> --private --source . --push`, depois
  `git push origin main:homolog`.
- Depois que o primeiro PR rodar o CI: proteger a `homolog` e a `main` (só por PR, CI verde, sem push forçado).

## 5. Começar o negócio
- Trocar as cores em `packages/brand/tokens.css`.
- Se o projeto não usar o portal do cliente, apagar `apps/portal` e tirá-lo do `pnpm-workspace.yaml`.
- Se o exemplo "Contatos" não servir de base: `make remove-example`.
- Rodada 01 de perguntas de negócio em `docs/discovery/perguntas/rodada-01.md`. O que a casca já resolve **não** se
  pergunta de novo: está em `docs/ARQUITETURA.md`.
