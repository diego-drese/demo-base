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
1. Abrir o Catálogo: http://demo-base.localhost/dev/componentes (só no dev). Achar o componente e copiar o trecho.
2. Importar de `@demo-base/ui`, nunca de um arquivo solto:
   ```vue
   <script setup lang="ts">
   import { UiButton, UiCard, UiField, useForm } from '@demo-base/ui';
   </script>
   ```
A lista completa, para que serve cada um e de onde veio: `docs/02-COMPONENTES.md`.

## Montar um formulário
```vue
<script setup lang="ts">
import { api } from '@demo-base/api-client';
import { UiButton, UiField, UiFormGroup, UiMoneyInput, useForm, useToasts } from '@demo-base/ui';

const form = useForm({ name: '', document: '', limit_cents: null as number | null });
const toasts = useToasts();

async function save(): Promise<void> {
  const saved = await form.submit((data) => api('POST', '/contacts', data));
  if (saved) toasts.success('Salvo.');
}
</script>

<template>
  <form class="grid gap-4" @submit.prevent="save">
    <UiField v-model="form.data.name" label="Nome" :error="form.error('name')" required />
    <UiField v-model="form.data.document" label="CPF ou CNPJ" mask="cpf_cnpj" :error="form.error('document')" />
    <UiFormGroup v-slot="{ id, invalid }" label="Limite" :error="form.error('limit_cents')">
      <UiMoneyInput :id="id" v-model="form.data.limit_cents" :invalid="invalid" />
    </UiFormGroup>
    <p v-if="form.message" class="text-danger">{{ form.message }}</p>
    <UiButton type="submit" :loading="form.processing">Salvar</UiButton>
  </form>
</template>
```
- Quem valida é a API (422): os erros caem em cada campo sozinhos.
- **Dinheiro em centavos** (`limit_cents`) e **documento só com dígitos**: o componente já entrega assim.
- Campo que não é texto (select, moeda, editor) vai dentro de um `UiFormGroup`, para ter rótulo e erro iguais aos outros.

## Escolher de uma lista
- **Lista curta e fixa** (tipo, situação, perfil): `UiSelect` com `:options`; `multiple` para vários.
- **Lista grande ou do banco** (cidades, clientes): `UiSelect2`, que busca no servidor 10 por vez. Ele recebe `search` e
  `resolve`. No bloco 3 as duas viram uma chamada ao endpoint padrão `/api/v1/options/{fonte}`.
- **Um depende do outro** (estado → cidade): passe `:params="{ states: form.data.states }"` no segundo e
  `waiting-text` enquanto o primeiro está vazio. Ao tirar um estado, as cidades dele saem sozinhas.

## Criar um componente
Antes, confira no Catálogo se já não existe um que resolva. Dois jeitos de fazer a mesma coisa é o que deixa os projetos diferentes.
1. `packages/ui/src/components/UiNome.vue`, com um comentário de uma linha dizendo para que serve (e de onde veio, se veio de outro projeto).
2. Exportar em `packages/ui/src/index.ts`, no grupo certo. Tipos novos vão em `packages/ui/src/types.ts`.
3. Teste em `packages/ui/src/components/*.test.ts`.
4. Exemplo no Catálogo (`apps/web/src/views/dev/CatalogView.vue`) e uma linha em `docs/02-COMPONENTES.md`.
   O teste `apps/web/src/catalog.test.ts` falha se faltar um dos dois.
5. Só cores semânticas (`bg-surface`, `text-primary`, `bg-action`...). Cor concreta não existe no tema.

## Trocar as cores do projeto
Editar `packages/brand/tokens.css`. Mais nada.

## Rodar um comando no Laravel
`make artisan c="route:list"` · `make composer c="require pacote"` · `make pnpm c="--filter @demo-base/web add pacote"`

---
As receitas dos próximos blocos entram aqui à medida que forem construídos: tela Resource, tela Vue, permissão, campo,
fonte de opções do select2 na API, auditoria, exportar, backup e restauração.
