<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import {
  type AuditEntry,
  type Select2Page,
  type SelectOption,
  type TableColumn,
  type TableRow,
  UiAlert,
  UiAuditHistory,
  UiBadge,
  UiButton,
  UiCard,
  UiChart,
  UiAvatarUpload,
  UiCheckboxGroups,
  UiChips,
  UiConfirmButton,
  UiDataTable,
  UiDateRange,
  UiDropzone,
  UiEmpty,
  UiField,
  UiFormGroup,
  UiListLayout,
  UiMoneyInput,
  UiPageHeader,
  UiPagination,
  UiPasswordInput,
  UiRichText,
  UiSelect,
  UiSelect2,
  UiSpinner,
  UiStatCard,
  UiTextarea,
  UiTextButton,
  formatCents,
  useLocalPage,
  usePostalCode,
  useSort,
  useToasts,
} from '@demo-base/ui';

/**
 * Catálogo de componentes (só no ambiente de desenvolvimento, /dev/componentes): cada componente de @demo-base/ui
 * funcionando, com o trecho para copiar. É a referência visual do docs/02-COMPONENTES.md.
 * Os dados são de mentira; estados e cidades de verdade chegam no bloco 9 (IBGE).
 */
const toasts = useToasts();

// ---------- Formulário
const form = reactive({
  name: 'Ana Souza',
  document: '',
  phone: '',
  postalCode: '',
  street: '',
  city: '',
  state: '',
  birth: '',
  password: '',
  notes: '',
  limit: 150000 as number | null,
  html: '<p>Texto com <strong>negrito</strong> e uma lista:</p><ul><li>primeiro</li><li>segundo</li></ul>',
  kind: 'person' as string,
  tags: ['vip'] as string[],
});
usePostalCode(() => form.postalCode, (address) => Object.assign(form, { street: address.street, city: address.city, state: address.state }));

const permissionGroups = [
  { label: 'Cadastros', options: [{ value: 'contacts.view', label: 'Ver contatos' }, { value: 'contacts.manage', label: 'Cadastrar e alterar contatos' }] },
  { label: 'Administração', options: [{ value: 'users.view', label: 'Ver usuários' }, { value: 'users.manage', label: 'Cadastrar e alterar usuários' }, { value: 'roles.view', label: 'Ver perfis' }] },
];
const chosenPermissions = ref<string[]>(['contacts.view']);

const auditEntries: AuditEntry[] = [
  {
    id: 2,
    when: '2026-11-26T14:32:00-03:00',
    actor: 'Ana Souza',
    action: 'Usuário: alteração',
    changes: [
      { field: 'Nome', before: 'Bia', after: 'Bia Lima' },
      { field: 'Perfil', before: 'Vendas', after: 'Suporte' },
    ],
    details: [],
  },
  { id: 1, when: '2026-11-26T09:05:00-03:00', actor: 'Bia Lima', action: 'Entrou', changes: [], details: [{ label: 'Forma de entrar', value: 'senha' }, { label: 'Aparelho', value: 'Chrome no macOS' }] },
];

const kinds: SelectOption[] = [
  { value: 'person', label: 'Pessoa física', hint: 'CPF' },
  { value: 'company', label: 'Empresa', hint: 'CNPJ' },
];
const tags: SelectOption[] = [
  { value: 'vip', label: 'VIP', tag: 'destaque', tone: 'success' },
  { value: 'novo', label: 'Novo cliente' },
  { value: 'atraso', label: 'Em atraso', tag: 'atenção', tone: 'danger' },
  { value: 'parceiro', label: 'Parceiro' },
];

// ---------- Select2 dependente (fonte de mentira; com a API, vira /api/v1/options/{fonte})
const fakeStates: SelectOption[] = [
  { value: 'RS', label: 'Rio Grande do Sul' },
  { value: 'SC', label: 'Santa Catarina' },
  { value: 'PR', label: 'Paraná' },
  { value: 'SP', label: 'São Paulo' },
];
const fakeCities = [
  ...['Porto Alegre', 'Caxias do Sul', 'Pelotas', 'Canoas', 'Santa Maria', 'Gravataí', 'Viamão', 'Novo Hamburgo', 'São Leopoldo', 'Rio Grande', 'Alvorada', 'Passo Fundo'].map((name) => ({ name, uf: 'RS' })),
  ...['Florianópolis', 'Joinville', 'Blumenau', 'São José', 'Chapecó', 'Itajaí', 'Criciúma', 'Jaraguá do Sul', 'Palhoça', 'Lages', 'Balneário Camboriú'].map((name) => ({ name, uf: 'SC' })),
  ...['Curitiba', 'Londrina', 'Maringá', 'Ponta Grossa', 'Cascavel', 'São José dos Pinhais', 'Foz do Iguaçu'].map((name) => ({ name, uf: 'PR' })),
  ...['São Paulo', 'Guarulhos', 'Campinas', 'São Bernardo do Campo', 'Santo André', 'Osasco', 'Sorocaba', 'Ribeirão Preto'].map((name) => ({ name, uf: 'SP' })),
].map((city, index) => ({ ...city, id: index + 1 }));
const plain = (text: string) => text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

const select2 = reactive({ states: ['RS', 'SC'] as (string | number)[], cities: [] as (string | number)[] });
const cityParams = computed(() => ({ states: select2.states }));

async function searchStates(query: string, _params: Record<string, unknown>, limit: number): Promise<Select2Page> {
  const found = fakeStates.filter((state) => plain(`${state.label} ${state.value}`).includes(plain(query)));

  return { items: found.slice(0, limit), total: found.length };
}
async function resolveStates(values: (string | number)[]): Promise<SelectOption[]> {
  return fakeStates.filter((state) => values.includes(state.value));
}
async function searchCities(query: string, params: Record<string, unknown>, limit: number): Promise<Select2Page> {
  await new Promise((resolve) => setTimeout(resolve, 300)); // simula a rede
  const states = (params.states as string[]) ?? [];
  const found = fakeCities.filter((city) => states.includes(city.uf) && plain(city.name).includes(plain(query)));

  return { items: found.slice(0, limit).map((city) => ({ value: city.id, label: city.name, hint: city.uf })), total: found.length };
}
async function resolveCities(values: (string | number)[], params: Record<string, unknown>): Promise<SelectOption[]> {
  const states = (params.states as string[]) ?? [];

  return fakeCities.filter((city) => values.includes(city.id) && states.includes(city.uf)).map((city) => ({ value: city.id, label: city.name, hint: city.uf }));
}

// ---------- Listagem
const situation = ref<'todos' | 'ativos' | 'inativos'>('todos');
const all = Array.from({ length: 63 }, (_, i) => ({
  id: i + 1,
  name: ['Ana Souza', 'Bruno Lima', 'Carla Dias', 'Diego Reis', 'Elisa Prado', 'Fábio Nunes', 'Gabi Rocha'][i % 7]! + ` ${i + 1}`,
  city: fakeCities[i % fakeCities.length]!.name,
  limit: (i % 5) * 125000,
  since: `2026-${String((i % 11) + 1).padStart(2, '0')}-${String((i % 27) + 1).padStart(2, '0')}`,
  active: i % 4 !== 0,
}));
const filtered = computed(() => all.filter((row) => situation.value === 'todos' || (situation.value === 'ativos' ? row.active : !row.active)));
const { key: sortKey, dir: sortDir, sorted, sortBy } = useSort(filtered, 'name');
const pager = useLocalPage(sorted, 10);
const selected = ref<(string | number)[]>([]);
const opened = ref<number | null>(null);
const columns: TableColumn[] = [
  { key: 'name', label: 'Nome', kind: 'strong', sortable: true },
  { key: 'city', label: 'Cidade', sortable: true },
  { key: 'limit', label: 'Limite', kind: 'money', sortable: true },
  { key: 'since', label: 'Cliente desde', kind: 'date', sortable: true },
  { key: 'status', label: 'Situação', kind: 'badge' },
];
const rows = computed<TableRow[]>(() =>
  pager.visible.value.map((row) => ({ ...row, status: { text: row.active ? 'Ativo' : 'Inativo', tone: row.active ? 'success' : 'neutral' } })),
);
const openedRow = computed(() => all.find((row) => row.id === opened.value) ?? null);

// ---------- Datas e gráficos
const period = ref({ from: '', to: '' });
const months = ['Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov'];

async function fakeUpload(_file: File, progress: (percent: number) => void): Promise<void> {
  for (let p = 20; p <= 100; p += 20) {
    await new Promise((resolve) => setTimeout(resolve, 150));
    progress(p);
  }
}
const wait = (ms: number) => new Promise((resolve) => setTimeout(resolve, ms));

const sections = ['Formulário', 'Select e Select2', 'Editor de texto', 'Datas', 'Arquivos', 'Listagem', 'Números e gráficos', 'Botões e avisos'];
const anchor = (title: string) => plain(title).replace(/[^a-z0-9]+/g, '-');
</script>

<template>
  <div>
    <UiPageHeader title="Catálogo de componentes" description="Tudo o que o @demo-base/ui oferece, funcionando. Copie o trecho de cada um. A moldura em volta (menu, pessoa, Sair) é o UiAppShell.">
      <UiBadge tone="info">só em desenvolvimento</UiBadge>
    </UiPageHeader>

    <nav class="mb-6 flex flex-wrap gap-2 text-sm" aria-label="Seções do catálogo">
      <a v-for="title in sections" :key="title" :href="`#${anchor(title)}`" class="rounded-full border border-default px-3 py-1 hover:bg-elevated">{{ title }}</a>
    </nav>

    <div class="space-y-8">
      <!-- Formulário -->
      <UiCard :id="anchor('Formulário')" title="Formulário" description="UiField (com máscara), UiPasswordInput, UiMoneyInput, UiTextarea, UiFormGroup e o CEP que preenche o endereço (usePostalCode).">
        <div class="grid gap-4 md:grid-cols-2">
          <UiField v-model="form.name" label="Nome" required />
          <UiField v-model="form.document" label="CPF ou CNPJ" mask="cpf_cnpj" hint="Teste 123.456.789-00 (inválido) e 123.456.789-09." />
          <UiField v-model="form.phone" label="Telefone" mask="phone" />
          <UiField v-model="form.birth" label="Data de nascimento" type="date" />
          <UiField v-model="form.postalCode" label="CEP" mask="cep" hint="Digite um CEP real (ex.: 90010-000): o endereço vem do ViaCEP." />
          <UiField v-model="form.street" label="Rua" />
          <UiField v-model="form.city" label="Cidade" />
          <UiField v-model="form.state" label="UF" />
          <UiPasswordInput v-model="form.password" label="Senha" autocomplete="new-password" />
          <UiFormGroup v-slot="{ id }" label="Limite de crédito" hint="Guardado em centavos.">
            <UiMoneyInput :id="id" v-model="form.limit" />
          </UiFormGroup>
          <UiTextarea v-model="form.notes" label="Observações (sem formatação)" :rows="3" />
          <UiField label="Campo com erro do servidor" model-value="x" error="Este e-mail já está em uso." />
        </div>
        <p class="mt-3 text-sm text-secondary">
          Valores: documento <code>{{ form.document || '—' }}</code> (só dígitos), limite <code>{{ form.limit }}</code> centavos = {{ formatCents(form.limit) }}.
        </p>
        <pre class="mt-3 overflow-x-auto rounded-md bg-elevated p-3 text-xs">&lt;UiField v-model="form.data.document" label="CPF ou CNPJ" mask="cpf_cnpj" :error="form.error('document')" /&gt;
&lt;UiFormGroup label="Limite" :error="form.error('limit')" v-slot="{ id, invalid }"&gt;
  &lt;UiMoneyInput :id="id" v-model="form.data.limit_cents" :invalid="invalid" /&gt;
&lt;/UiFormGroup&gt;</pre>
      </UiCard>

      <!-- Select -->
      <UiCard :id="anchor('Select e Select2')" title="Select e Select2" description="UiSelect para lista curta (filtra na tela). UiSelect2 busca no servidor, traz 10 por vez e pode depender de outro campo.">
        <div class="grid gap-4 md:grid-cols-2">
          <UiFormGroup v-slot="{ id }" label="Tipo (UiSelect)">
            <UiSelect :id="id" v-model="form.kind" :options="kinds" />
          </UiFormGroup>
          <UiFormGroup v-slot="{ id }" label="Etiquetas (UiSelect múltiplo)">
            <UiSelect :id="id" v-model="form.tags" :options="tags" multiple />
          </UiFormGroup>
          <UiFormGroup v-slot="{ id }" label="Estados (UiSelect2 múltiplo)">
            <UiSelect2 :id="id" v-model="select2.states" :search="searchStates" :resolve="resolveStates" multiple />
          </UiFormGroup>
          <UiFormGroup v-slot="{ id }" label="Cidades dos estados escolhidos (UiSelect2 dependente)" hint="Limite de 5 aqui para ver o “continue digitando”. Tire um estado: as cidades dele saem.">
            <UiSelect2
              :id="id"
              v-model="select2.cities"
              :search="searchCities"
              :resolve="resolveCities"
              :params="cityParams"
              :limit="5"
              multiple
              :waiting-text="select2.states.length ? undefined : 'Escolha um estado primeiro.'"
            />
          </UiFormGroup>
        </div>
        <pre class="mt-3 overflow-x-auto rounded-md bg-elevated p-3 text-xs">&lt;UiSelect2 v-model="form.data.city_ids" :search="cities.search" :resolve="cities.resolve"
  :params="{ states: form.data.states }" multiple
  :waiting-text="form.data.states.length ? undefined : 'Escolha um estado primeiro.'" /&gt;</pre>
      </UiCard>

      <UiCard title="Foto com recorte" description="UiAvatarUpload: escolher, arrastar para enquadrar e zoom. Entrega um arquivo quadrado de 512 px.">
        <UiAvatarUpload name="Ana Souza" @change="(file: File) => toasts.success(`Foto pronta: ${Math.round(file.size / 1024)} kB, quadrada.`)" />
      </UiCard>

      <UiCard title="Vários em grupos" description="UiCheckboxGroups: marcar o grupo todo, contagem e busca. É o das permissões na tela de perfis.">
        <UiCheckboxGroups v-model="chosenPermissions" :groups="permissionGroups" />
        <p class="mt-3 text-sm text-secondary">Valor: <code>{{ JSON.stringify(chosenPermissions) }}</code></p>
      </UiCard>

      <UiCard title="Histórico" description="UiAuditHistory: quem fez o quê e quando, com o antes → depois. Na ficha de um Resource auditado ele aparece sozinho para o super administrador.">
        <UiAuditHistory :entries="auditEntries" />
      </UiCard>

      <!-- Editor -->
      <UiCard :id="anchor('Editor de texto')" title="Editor de texto" description="UiRichText (Tiptap): negrito, itálico, sublinhado, títulos, listas, citação, linha. O servidor limpa o HTML de novo ao salvar.">
        <UiRichText v-model="form.html" />
        <details class="mt-3 text-sm"><summary class="text-secondary">HTML gerado</summary><pre class="mt-2 overflow-x-auto rounded-md bg-elevated p-3 text-xs whitespace-pre-wrap">{{ form.html }}</pre></details>
      </UiCard>

      <!-- Datas -->
      <UiCard :id="anchor('Datas')" title="Datas" description="Data única: UiField com type=&quot;date&quot;. Período: UiDateRange com atalhos (vai para a URL como de=…&amp;ate=…).">
        <UiDateRange v-model="period" />
        <p class="mt-3 text-sm text-secondary">Valor: <code>{{ JSON.stringify(period) }}</code></p>
      </UiCard>

      <!-- Arquivos -->
      <UiCard :id="anchor('Arquivos')" title="Arquivos" description="UiDropzone: arrastar e soltar, vários de uma vez, progresso por arquivo. Quem usa faz o envio (upload do api-client).">
        <UiDropzone :send="fakeUpload" :max-mb="5" @sent="(n: number) => toasts.success(`${n} arquivo(s) enviados (de mentira).`)" />
      </UiCard>

      <!-- Listagem -->
      <UiCard :id="anchor('Listagem')" title="Listagem" description="UiChips + UiDataTable (ordenação, seleção, abrir) + UiPagination + UiListLayout (detalhe no painel da direita). Com a API, isto vira o padrão Resource (bloco 3).">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
          <UiChips
            v-model="situation"
            :options="[
              { key: 'todos', label: 'Todos', count: all.length },
              { key: 'ativos', label: 'Ativos', count: all.filter((r) => r.active).length },
              { key: 'inativos', label: 'Inativos', count: all.filter((r) => !r.active).length },
            ]"
          />
          <span v-if="selected.length" class="text-sm text-secondary">{{ selected.length }} marcado(s)</span>
        </div>
        <UiListLayout :open="opened !== null" @close="opened = null">
          <div class="rounded-md border border-default">
            <UiDataTable v-model:selected="selected" :columns="columns" :rows="rows" :sort-key="sortKey" :sort-dir="sortDir" selectable openable @sort="(k: string) => sortBy(k as 'name')" @open="(id: string | number) => (opened = Number(id))" />
            <UiPagination v-model:page="pager.page.value" v-model:page-size="pager.pageSize.value" :total="pager.total.value" :pages="pager.pages.value" :sizes="[10, 25, 50]" />
          </div>
          <template #panel>
            <UiCard v-if="openedRow" :title="openedRow.name" :description="openedRow.city">
              <p>Limite: {{ formatCents(openedRow.limit) }}</p>
              <p class="mt-2 text-sm text-secondary">Aqui entra a ficha do registro (e o histórico da auditoria, bloco 8).</p>
            </UiCard>
          </template>
        </UiListLayout>
        <div class="mt-4 rounded-md border border-default">
          <UiEmpty title="Nenhum contato ainda" description="Quando houver, eles aparecem aqui."><UiButton size="sm">Cadastrar o primeiro</UiButton></UiEmpty>
        </div>
      </UiCard>

      <!-- Números e gráficos -->
      <UiCard :id="anchor('Números e gráficos')" title="Números e gráficos" description="UiStatCard (o número leva para a lista filtrada) e UiChart (Chart.js com as cores do tema).">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <UiStatCard :count="63" label="Contatos" />
          <UiStatCard :count="12" label="Em atraso" tone="danger" to="/dev/componentes?situacao=inativos" />
          <UiStatCard :count="5" label="Aguardando" tone="warning" />
          <UiStatCard :count="1" label="Limite total" tone="success" :display="formatCents(7875000)" />
        </div>
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
          <div><p class="mb-2 text-sm font-semibold">Barras (dinheiro)</p><UiChart type="bar" :labels="months" :series="[{ label: 'Vendas', data: [120000, 98000, 143000, 151000, 132000, 176000] }]" money /></div>
          <div><p class="mb-2 text-sm font-semibold">Linhas (duas séries)</p><UiChart type="line" :labels="months" :series="[{ label: 'Novos', data: [4, 7, 5, 9, 12, 10] }, { label: 'Saíram', data: [1, 2, 1, 3, 2, 4] }]" /></div>
          <div><p class="mb-2 text-sm font-semibold">Rosca</p><UiChart type="doughnut" :labels="['RS', 'SC', 'PR', 'SP']" :series="[{ label: 'Contatos', data: [24, 18, 12, 9] }]" /></div>
          <div><p class="mb-2 text-sm font-semibold">Barras deitadas</p><UiChart type="bar" horizontal :labels="['Porto Alegre', 'Florianópolis', 'Curitiba', 'São Paulo']" :series="[{ label: 'Contatos', data: [14, 9, 7, 5] }]" /></div>
        </div>
      </UiCard>

      <!-- Botões e avisos -->
      <UiCard :id="anchor('Botões e avisos')" title="Botões e avisos" description="Toda ação assíncrona mostra carregando e bloqueia o segundo clique. Avisos rápidos com useToasts().">
        <div class="flex flex-wrap items-center gap-3">
          <UiButton :action="() => wait(1200).then(() => toasts.success('Salvo.'))">Salvar (1,2 s)</UiButton>
          <UiButton variant="secondary">Secundário</UiButton>
          <UiButton variant="ghost">Discreto</UiButton>
          <UiButton variant="danger">Perigo</UiButton>
          <UiConfirmButton variant="danger" :action="() => wait(800).then(() => toasts.success('Removido.'))">Remover (pede confirmação)</UiConfirmButton>
          <UiTextButton :action="() => wait(800).then(() => toasts.info('Baixado.'))">baixar</UiTextButton>
          <UiButton variant="secondary" @click="toasts.error('Não foi possível salvar.')">Aviso de erro</UiButton>
        </div>
        <div class="mt-4 grid gap-3 md:grid-cols-2">
          <UiAlert tone="info">Informação.</UiAlert>
          <UiAlert tone="success">Tudo certo.</UiAlert>
          <UiAlert tone="warning">Atenção: confira antes.</UiAlert>
          <UiAlert tone="danger">Não foi possível concluir.</UiAlert>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-2">
          <UiBadge>neutro</UiBadge><UiBadge tone="success">ativo</UiBadge><UiBadge tone="warning">pendente</UiBadge><UiBadge tone="danger">vencido</UiBadge><UiBadge tone="info">novo</UiBadge>
        </div>
        <div class="mt-4 w-24"><UiSpinner /></div>
      </UiCard>
    </div>
  </div>
</template>
