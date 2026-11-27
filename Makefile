# Atalhos do ambiente de desenvolvimento do demo-base. Tudo roda em container:
# não é preciso PHP, Composer nem Node no host.
export UID := $(shell id -u)
export GID := $(shell id -g)

DC := docker compose
API := $(DC) run --rm api
NODE := $(DC) run --rm node

.PHONY: help network proxy-up proxy proxy-remove setup up down logs migrate fresh test test-api test-js lint fix build artisan composer pnpm admin-create superadmin backup restore-db terms-seed seed-example remove-example module new-project docs-bundle cache-clear

help: ## Lista os comandos
	@grep -E '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk -F':.*## ' '{printf "  %-14s %s\n", $$1, $$2}'

network: # Rede `public`, compartilhada com o NPM (como em produção)
	@docker network inspect public >/dev/null 2>&1 || docker network create public

# Credenciais do NPM local: geradas uma vez por máquina, fora do git, compartilhadas por todos os projetos (ADR-014).
NPM_ENV := $(HOME)/.config/npm-local/credentials.env

$(NPM_ENV):
	@mkdir -p $(dir $(NPM_ENV))
	@printf 'NPM_LOCAL_EMAIL=admin@example.com\nNPM_LOCAL_PASSWORD=%s\n' "$$(LC_ALL=C tr -dc 'A-Za-z0-9' </dev/urandom | head -c 24)" > $(NPM_ENV)
	@chmod 600 $(NPM_ENV)
	@echo "Credenciais do NPM local criadas em $(NPM_ENV)"

proxy-up: network $(NPM_ENV) ## Sobe o NPM local (porta 80, painel em http://localhost:81), compartilhado por todos os projetos
	docker compose --env-file $(NPM_ENV) -f infra/npm-local/compose.yaml up -d

proxy: proxy-up ## Cadastra no NPM local os endereços deste projeto (infra/proxy-hosts.json)
	@set -a && . $(NPM_ENV) && set +a && $(DC) run --rm -e NPM_LOCAL_EMAIL -e NPM_LOCAL_PASSWORD node node infra/scripts/npm-proxy.mjs

proxy-remove: proxy-up ## Tira do NPM local os endereços deste projeto (antes de apagar o projeto)
	@set -a && . $(NPM_ENV) && set +a && $(DC) run --rm -e NPM_LOCAL_EMAIL -e NPM_LOCAL_PASSWORD node node infra/scripts/npm-proxy.mjs --remover

setup: network ## Primeira execução: imagens, dependências, .env, chave e migrations
	$(DC) build
	test -f apps/api/.env || cp apps/api/.env.example apps/api/.env
	$(API) composer install --no-interaction
	grep -q '^APP_KEY=base64' apps/api/.env || $(API) php artisan key:generate
	$(API) php artisan migrate --force
	$(API) php artisan db:seed --class=TermsSeeder --force
	$(NODE) pnpm install

up: proxy-up ## Sobe tudo: http://demo-base.localhost (equipe), http://portal.demo-base.localhost, http://mail.demo-base.localhost
	$(DC) up -d api worker scheduler web portal mysql redis mailpit
	$(MAKE) --no-print-directory proxy

down: ## Para tudo
	$(DC) down

logs: ## Acompanha os logs da API, do Horizon, do agendador e dos fronts
	$(DC) logs -f api worker scheduler web portal

migrate: ## Roda as migrations
	$(API) php artisan migrate

fresh: ## Apaga o banco de dev e recria do zero, com seeds
	$(API) php artisan migrate:fresh --seed

test: test-api test-js ## Todos os testes

test-api: ## Testes da API contra MySQL real (banco demo_base_testing)
	$(API) php artisan optimize:clear --quiet
	$(API) php artisan test

test-js: ## Testes dos fronts e pacotes (Vitest)
	$(NODE) pnpm test

lint: ## Pint (PHP) e typecheck (TS)
	$(API) vendor/bin/pint --test
	$(NODE) pnpm typecheck

fix: ## Corrige o estilo do PHP (Pint)
	$(API) vendor/bin/pint

build: ## Build dos fronts (apps/*/dist)
	$(NODE) pnpm build

cache-clear: ## Limpa o cache da aplicação (Redis), um grupo ou todos: make cache-clear [g=menu]
	$(API) php artisan app-cache:clear $(g)

artisan: ## Ex.: make artisan c="route:list"
	$(API) php artisan $(c)

composer: ## Ex.: make composer c="require pacote"
	$(API) composer $(c)

pnpm: ## Ex.: make pnpm c="--filter @demo-base/web add pacote"
	$(NODE) pnpm $(c)

module: ## Cria um módulo de domínio: make module n=Contacts (app/Domain/Contacts, migrations, rotas, testes)
	$(API) php artisan make:module $(n)

admin-create: ## Cria um Administrador: make admin-create EMAIL=fulano@empresa.com.br
	$(API) php artisan users:create-admin $(EMAIL)

superadmin: ## Cria um super administrador (MFA obrigatório): make superadmin NAME="Fulano" EMAIL=fulano@empresa.com.br
	$(API) php artisan users:create-superadmin $(EMAIL) --name="$(NAME)"

backup: ## Faz um backup agora (banco + arquivos enviados), no disco BACKUP_DISK
	$(API) php artisan backup:run

restore-db: ## SÓ NO DEV: troca o banco de dev pelo de um backup: make restore-db F=~/Downloads/2026-11-26-02-10-00.zip
	@test -f "$(F)" || (echo "Informe o zip: make restore-db F=caminho/do/backup.zip" && exit 1)
	@read -p "Isto APAGA o banco de dev e põe o do backup no lugar. Digite sim para seguir: " ok && [ "$$ok" = "sim" ]
	unzip -p "$(F)" 'db-dumps/*.sql.gz' | gunzip | docker compose exec -T mysql mysql -uroot -proot demo_base
	@echo "Banco restaurado. Os arquivos enviados (fotos) estão no zip, em private/ e public/."

# [exemplo:inicio]
terms-seed: ## Cria os rascunhos de termos e políticas que faltam, um por front de config/terms.php (ADR-030)
	$(API) php artisan db:seed --class=TermsSeeder

seed-example: ## Cria 60 contatos de mentira para ver o exemplo (dev)
	$(API) php artisan db:seed --class=ExampleSeeder
# [exemplo:fim]

remove-example: ## Apaga o exemplo Contatos (código, telas, testes, migration), pede confirmação
	infra/scripts/remove-example.sh

new-project: ## Cria um projeto novo: make new-project SLUG=loja-joao NAME="Loja do João" DEST=~/projects/loja-joao
	infra/scripts/new-project.sh "$(SLUG)" "$(NAME)" "$(DEST)"

docs-bundle: ## Junta a documentação num arquivo para o ChatGPT (docs/dist/demo-base-conhecimento.md)
	infra/scripts/docs-bundle.sh
