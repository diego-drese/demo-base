# Padrões: como fazer

Receitas curtas, com os arquivos a mexer na ordem. Vale para manutenção com ou sem agente de IA. Se uma receita não
funcionar como está escrita, corrija a receita no mesmo PR.

## Regras gerais
- Tudo roda em Docker. Use `make <comando>`, nunca PHP/Composer/Node no host. `make help` lista os comandos.
- Código e nomes em inglês. Textos de tela, mensagens de erro, documentação e commits em português.
- Toda regra nova tem teste. A API testa contra MySQL real (`make test-api`).
- Antes de abrir um PR: `make lint` e `make test`.
- Branch de trabalho → PR para a `homolog` → PR da `homolog` para a `main`.

## Subir o ambiente
1. `make setup`: só na primeira vez (imagens, dependências, `.env`, chave, migrations).
2. `make up`: sobe o NPM local, a API, o Horizon, o agendador, os fronts, MySQL, Redis e Mailpit, e cadastra os endereços.
3. Abrir http://demo-base.localhost (equipe), http://portal.demo-base.localhost e http://mail.demo-base.localhost.

## Criar um endereço novo no dev (ex.: um terceiro front)
1. Serviço no `compose.yaml`, na rede `public` com um nome único (`aliases: [demo-base-<nome>]`).
2. Uma linha em `infra/proxy-hosts.json` (endereço → nome:porta).
3. `make proxy`.

## Criar um módulo na API
Exemplo: módulo `Billing`.
1. `apps/api/routes/modules/billing.php`: as rotas. Já ficam em `/api/v1/...`, sem registrar em lugar nenhum.
2. `apps/api/app/Domain/Billing/`: modelos, ações e regras do módulo.
3. `apps/api/app/Http/Controllers/Api/V1/Billing/`: controllers finos (validam, chamam o domínio, devolvem JSON).
4. `apps/api/tests/Feature/Billing/`: os testes.

## Chamar a API num front
```ts
import { api, ApiError } from '@demo-base/api-client';

const data = await api<{ name: string }>('GET', '/system');       // GET /api/v1/system
await api('POST', '/billing/invoices', { amount_cents: 1000 });   // o XSRF é cuidado sozinho
```
Erro de validação (422) vira `ApiError`: `error.errors.campo` traz as mensagens do campo e `error.message` traz a primeira.

## Usar um componente
```vue
<script setup lang="ts">
import { UiButton, UiCard } from '@demo-base/ui';
</script>
```
A lista dos componentes e de onde cada um veio está em `docs/02-COMPONENTES.md`.

## Criar um componente
1. `packages/ui/src/components/UiNome.vue`, com um comentário de uma linha dizendo para que serve.
2. Exportar em `packages/ui/src/index.ts`.
3. Teste `packages/ui/src/components/UiNome.test.ts`.
4. Uma linha na tabela de `docs/02-COMPONENTES.md`.
5. Só cores semânticas (`bg-surface`, `text-primary`...). Cor concreta não existe no tema.

## Trocar as cores do projeto
Editar `packages/brand/tokens.css`. Mais nada.

## Rodar um comando no Laravel
`make artisan c="route:list"` · `make composer c="require pacote"` · `make pnpm c="--filter @demo-base/web add pacote"`

---
As receitas dos próximos blocos entram aqui à medida que forem construídos: tela Resource, tela Vue, permissão, campo,
fonte de select2, auditoria, exportar, backup e restauração.
