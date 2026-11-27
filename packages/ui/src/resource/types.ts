/**
 * O contrato da API genérica de telas (apps/api/app/Http/Controllers/Api/V1/Panel/ResourceController.php, ADR-015).
 * Base: api/resources.ts do rodaro.
 */
import type { CheckboxGroup, SelectOption, TableCell, TableColumn, Tone } from '../types';

export type ResourceColumn = Required<Pick<TableColumn, 'key' | 'label'>> & { kind: NonNullable<TableColumn['kind']>; align: 'left' | 'right' | 'center'; sortable: boolean };

export interface ResourceRow {
  id: number | string;
  [key: string]: TableCell;
}

export interface FieldInfo {
  key: string;
  label: string;
  type: 'text' | 'email' | 'mask' | 'textarea' | 'richtext' | 'date' | 'datetime' | 'money' | 'number' | 'select' | 'select2' | 'checkbox_groups' | 'boolean' | 'file' | 'note' | 'icon';
  required?: boolean;
  default?: unknown;
  help?: string;
  options?: SelectOption[];
  /** checkbox_groups: os grupos e as opções de cada um. */
  groups?: CheckboxGroup[];
  multiple?: boolean;
  mask?: 'cpf' | 'cnpj' | 'cpf_cnpj' | 'phone' | 'cep';
  /** select2: a fonte em /api/v1/options/{source}. */
  source?: string;
  /** select2 dependente: manda o valor de `field` como o parâmetro `param`. */
  depends_on?: { field: string; param: string };
  postal_code?: boolean;
  address?: 'street' | 'district' | 'city' | 'state' | 'ibge' | 'stateId' | 'cityId';
  min?: number;
  max?: number;
  step?: number;
  signed?: boolean;
  accept?: string;
  width?: 'small' | 'half' | 'full';
  /** Caixa de texto: linhas e letra de código (Field::markdown). */
  rows?: number;
  monospace?: boolean;
  readonly?: boolean;
  /** Só aparece enquanto outro campo tem um destes valores. */
  when?: { field: string; values: (string | number | boolean)[] };
}

export interface ActionInfo {
  key: string;
  label: string;
  button: string;
  explanation: string | null;
  destructive: boolean;
  /** Só abre outra tela: o botão vai direto. */
  link?: string | null;
  /** Valores iniciais (Editar). */
  values?: Record<string, unknown>;
  fields: FieldInfo[];
  scope: 'record' | 'bulk' | 'standalone';
}

export interface Outcome {
  message: string;
  tone: 'success' | 'warning';
  open?: string;
  download?: string;
  new_tab?: string;
}

export interface FilterInfo {
  key: string;
  label: string;
  type: 'select' | 'select2' | 'date_range';
  options?: SelectOption[];
  source?: string;
}

export interface ListMeta {
  total: number;
  pages: number;
  page: number;
  columns: ResourceColumn[];
  situations: { key: string; label: string; count: number }[];
  situation: string | null;
  filters: FilterInfo[];
  actions: ActionInfo[];
  exportable: boolean;
}

export interface DetailItem {
  label: string;
  value: unknown;
  kind?: ResourceColumn['kind'] | 'link' | 'json' | 'download' | 'image' | 'external';
  to?: string;
  copy?: boolean;
}

export interface DetailSection {
  title: string;
  description?: string;
  items?: DetailItem[];
  table?: { columns: ResourceColumn[] | Record<string, string | [string, string?, string?]>; rows: (Record<string, TableCell> & { id?: string | number })[]; empty?: string };
}

export interface Detail {
  id: number | string;
  title: string;
  subtitle: string | null;
  sections: DetailSection[];
  actions: ActionInfo[];
  /** Registro auditado e quem vê a auditoria (super administrador): a ficha mostra o Histórico. */
  history?: { type: string; id: string } | null;
}

/** Colunas de tabela da ficha podem vir no atalho do PHP (chave => rótulo | [rótulo, tipo, alinhamento]). */
export function normalizeColumns(columns: ResourceColumn[] | Record<string, string | [string, string?, string?]>): ResourceColumn[] {
  if (Array.isArray(columns)) return columns;

  return Object.entries(columns).map(([key, value]) => {
    const [label, kind = 'text', align] = Array.isArray(value) ? value : [value];

    return { key, label: label ?? key, kind: kind as ResourceColumn['kind'], align: (align ?? (kind === 'money' ? 'right' : 'left')) as ResourceColumn['align'], sortable: false };
  });
}

/** Classes de largura do campo numa grade de 6 colunas (no celular, tudo inteiro). */
export function fieldWidth(field: FieldInfo): string {
  return { small: 'col-span-6 sm:col-span-2', half: 'col-span-6 sm:col-span-3', full: 'col-span-6' }[field.width ?? 'full'];
}

export type { Tone };
