/** Tipos compartilhados pelos componentes. Importe de '@demo-base/ui'. */

export interface SelectOption {
  value: string | number;
  label: string;
  /** Segunda linha, menor (ex.: "Porto Alegre · RS"). */
  hint?: string;
  /** Etiqueta pequena à direita (ex.: "inativo"). */
  tag?: string;
  tone?: Tone;
  disabled?: boolean;
}

/** Resposta de uma fonte do `UiSelect2`: os itens da página e o total que existe ("mostrando 10 de 5.570"). */
export interface Select2Page {
  items: SelectOption[];
  total: number;
}

/** Um grupo do `UiCheckboxGroups` (ex.: "Administração" com as permissões dele). */
export interface CheckboxGroup {
  label: string;
  options: { value: string; label: string }[];
}

/** Período do `UiDateRange`: datas "YYYY-MM-DD" (vazio = sem limite daquele lado). */
export interface DateRange {
  from: string;
  to: string;
}

/** Uma série do `UiChart` (em centavos, se o gráfico for `money`). */
export interface ChartSeries {
  label: string;
  data: number[];
}

export type Tone = 'neutral' | 'success' | 'warning' | 'danger' | 'info';

/** Coluna do `UiDataTable`. `kind` decide como o valor aparece. */
export interface TableColumn {
  key: string;
  label: string;
  kind?: 'text' | 'strong' | 'muted' | 'money' | 'date' | 'datetime' | 'boolean' | 'badge' | 'multiline';
  align?: 'left' | 'right' | 'center';
  /** Clicar no título ordena (emite `sort`). */
  sortable?: boolean;
}

/** Valor de célula: simples, ou com segunda linha, cor (badge) e link. */
export type TableCell = string | number | boolean | null | { text: string | number | null; sub?: string | null; tone?: Tone; to?: string | null };

export type TableRow = Record<string, TableCell | undefined> & { id?: string | number };

/** Item do menu do `UiAppShell`. `permission` esconde o item de quem não tem (a API barra de novo). */
export interface NavItem {
  label: string;
  to: string;
  icon?: string;
  permission?: string;
}

export interface NavGroup {
  label: string;
  /** Ícone do grupo (src/icons.ts). */
  icon?: string;
  items: NavItem[];
}

/** Um evento do histórico de um registro (UiAuditHistory), com os textos já prontos pela API. */
export interface AuditEntry {
  id: number;
  /** ISO 8601. */
  when: string;
  actor: string;
  action: string;
  changes: { field: string; before: string; after: string }[];
  details: { label: string; value: string }[];
}
