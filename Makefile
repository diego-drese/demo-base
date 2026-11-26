# Atalhos do ambiente de desenvolvimento do demo-base. Tudo roda em container:
# não é preciso PHP, Composer nem Node no host.
export UID := $(shell id -u)
export GID := $(shell id -g)

DC := docker compose
API := $(DC) run --rm api
NODE := $(DC) run --rm node

.PHONY: help setup up down logs migrate fresh test test-api test-js lint fix build web portal artisan composer pnpm admin-create new-project docs-bundle

help: ## Lista os comandos
	@grep -E '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk -F':.*## ' '{printf "  %-14s %s\n", $$1, $$2}'

setup: ## Primeira execução: imagens, dependências, .env, chave e migrations
	$(DC) build
	test -f apps/api/.env || cp apps/api/.env.example apps/api/.env
	$(API) composer install --no-interaction
	grep -q '^APP_KEY=base64' apps/api/.env || $(API) php artisan key:generate
	$(API) php artisan migrate --force
	$(NODE) pnpm install

up: ## Sobe API (http://localhost:8060), Horizon, agendador, MySQL, Redis e Mailpit (http://localhost:8068)
	$(DC) up -d api worker scheduler mysql redis mailpit

down: ## Para tudo
	$(DC) down

logs: ## Acompanha os logs da API, do Horizon e do agendador
	$(DC) logs -f api worker scheduler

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

web: ## App da equipe em http://localhost:8061 (Vite)
	$(DC) run --rm -p 8061:5173 node pnpm --filter @demo-base/web dev

portal: ## Portal do cliente em http://localhost:8062 (Vite)
	$(DC) run --rm -p 8062:5173 node pnpm --filter @demo-base/portal dev

artisan: ## Ex.: make artisan c="route:list"
	$(API) php artisan $(c)

composer: ## Ex.: make composer c="require pacote"
	$(API) composer $(c)

pnpm: ## Ex.: make pnpm c="--filter @demo-base/web add pacote"
	$(NODE) pnpm $(c)

admin-create: ## Cria um Administrador: make admin-create EMAIL=fulano@empresa.com.br
	$(API) php artisan users:create-admin $(EMAIL)

new-project: ## Cria um projeto novo: make new-project SLUG=loja-joao NAME="Loja do João" DEST=~/projects/loja-joao PORTS=7
	infra/scripts/new-project.sh "$(SLUG)" "$(NAME)" "$(DEST)" "$(PORTS)"

docs-bundle: ## Junta a documentação num arquivo para o ChatGPT (docs/dist/demo-base-conhecimento.md)
	infra/scripts/docs-bundle.sh
