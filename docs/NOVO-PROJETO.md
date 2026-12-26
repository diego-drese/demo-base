# Criar um projeto novo a partir do demo-base

Roteiro para o agente do terminal (ou para fazer à mão). Pedido típico: "leia `~/projects/demo-base` e crie o projeto
**Loja do João** em `~/projects/loja-joao`". Decisão: ADR-013.

## 1. Confirmar os dados
Pergunte só o que faltar no pedido:
- **slug**: minúsculas e hífen (`loja-joao`). Vira o nome da pasta, dos pacotes (`@loja-joao/web`) e do banco (`loja_joao`).
- **nome do produto**: como aparece nas telas e e-mails ("Loja do João").
- **pasta**: o padrão é `~/projects/<slug>`.
- Não há portas para escolher: o projeto fica em `http://<slug>.localhost` pelo NPM local (ADR-014). A porta do MySQL
  (a única publicada) o comando escolhe sozinho.

## 2. Criar
```sh
cd ~/projects/demo-base
make new-project SLUG=loja-joao NAME="Loja do João" DEST=~/projects/loja-joao
```
O comando:
- copia o código e a documentação viva;
- troca os nomes (inclusive os endereços `*.localhost`) e escolhe a porta livre do MySQL;
- cria o `docs/discovery`, o `docs/adr` e o `17-OPEN-DECISIONS.md` vazios;
- inicia um git novo.

Ele **não** leva `.git`, dependências instaladas nem o histórico de decisões do demo-base.

## 3. Subir e conferir
```sh
cd ~/projects/loja-joao
make setup && make up && make test      # http://<slug>.localhost
make admin-create EMAIL=fulano@empresa.com.br
```

## 4. Repositório
- Primeiro commit: "Projeto criado a partir do demo-base (<data>)".
- GitHub, **só com o ok de quem pediu o projeto**: `gh repo create <sua-conta>/<slug> --private --source . --push`, depois
  `git push origin main:homolog`.
- Depois que o primeiro PR rodar o CI: proteger a `homolog` e a `main` (só por PR, CI verde, sem push forçado).

## 5. Começar o negócio
- Trocar as cores em `packages/brand/tokens.css`.
- **Fuso:** escolher o `APP_DISPLAY_TIMEZONE` do `apps/api/.env` (ex.: `America/Mexico_City`). O banco continua em
  UTC; não há o que configurar no MySQL (ADR-033).
- Se o projeto não usar o portal do cliente:
  - apagar `apps/portal`;
  - tirar o serviço `portal` do `compose.yaml` e o `portal.<slug>.localhost` do `infra/proxy-hosts.json`;
  - rodar `make proxy-remove` antes e `make proxy` depois, para o NPM ficar igual.
  - A parte da API (`PortalUser`, `/api/v1/portal`, a tela "Clientes do portal" e o item no menu) pode ficar sem
    uso, ou sair num PR próprio.
  - Tirar também o front `portal` de `apps/api/config/terms.php`.
- **Fronts dos termos** (`apps/api/config/terms.php`): deixe só os apps que o projeto tem (ex.: Equipe, Portal, Cliente
  Windows) e rode `make terms-seed`. Os rascunhos são modelos: o jurídico revisa antes de publicar.
- Apagar um projeto de teste: `make proxy-remove`, `docker compose down -v --rmi local` e apagar a pasta.
- Se o exemplo "Contatos" não servir de base: `make remove-example`.
- Rodada 01 de perguntas de negócio em `docs/discovery/perguntas/rodada-01.md`. O que a casca já resolve **não** se
  pergunta de novo: está em `docs/ARQUITETURA.md`.
