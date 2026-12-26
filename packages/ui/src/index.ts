// Componentes padrão da casca. Tudo que sai daqui começa com "Ui" (componentes) ou "use" (composables).
// A lista, para que serve cada um e de onde veio: docs/02-COMPONENTES.md. Exemplos vivos: /dev/componentes no app web.

// Formulário
export { default as UiField } from './components/UiField.vue';
export { default as UiFormGroup } from './components/UiFormGroup.vue';
export { default as UiTextarea } from './components/UiTextarea.vue';
export { default as UiPasswordInput } from './components/UiPasswordInput.vue';
export { default as UiMoneyInput } from './components/UiMoneyInput.vue';
export { default as UiSelect } from './components/UiSelect.vue';
export { default as UiSelect2 } from './components/UiSelect2.vue';
export { default as UiRichText } from './components/UiRichText.vue';
export { default as UiRichContent } from './components/UiRichContent.vue';
export { default as UiDateRange } from './components/UiDateRange.vue';
export { default as UiDropzone } from './components/UiDropzone.vue';
export { default as UiCheckboxGroups } from './components/UiCheckboxGroups.vue';
export { default as UiAvatarUpload } from './components/UiAvatarUpload.vue';

// Listagem
export { default as UiDataTable } from './components/UiDataTable.vue';
export { default as UiSortHeader } from './components/UiSortHeader.vue';
export { default as UiChips } from './components/UiChips.vue';
export { default as UiPagination } from './components/UiPagination.vue';
export { default as UiListLayout } from './components/UiListLayout.vue';
export { default as UiEmpty } from './components/UiEmpty.vue';

// Estrutura e retorno
export { default as UiAppShell } from './components/UiAppShell.vue';
export { default as UiPageHeader } from './components/UiPageHeader.vue';
export { default as UiCard } from './components/UiCard.vue';
export { default as UiDrawer } from './components/UiDrawer.vue';
export { default as UiButton } from './components/UiButton.vue';
export { default as UiTextButton } from './components/UiTextButton.vue';
export { default as UiConfirmButton } from './components/UiConfirmButton.vue';
export { default as UiBadge } from './components/UiBadge.vue';
export { default as UiAlert } from './components/UiAlert.vue';
export { default as UiSpinner } from './components/UiSpinner.vue';
export { default as UiToasts } from './components/UiToasts.vue';
export { default as UiAvatar } from './components/UiAvatar.vue';
export { default as UiBrandLogo } from './components/UiBrandLogo.vue';
export { default as UiIcon } from './components/UiIcon.vue';
export { default as UiIconPicker } from './components/UiIconPicker.vue';
export { default as UiStatCard } from './components/UiStatCard.vue';
export { default as UiChart } from './components/UiChart.vue';
export { default as UiHeatmap } from './components/UiHeatmap.vue';
export { default as UiAuditHistory } from './components/UiAuditHistory.vue';

// Telas de lista/cadastro (padrão Resource, ADR-011/015): a tela genérica e as peças dela
export { default as ResourceScreen } from './resource/ResourceScreen.vue';
export { default as RecordDetail } from './resource/RecordDetail.vue';
export { default as ActionForm } from './resource/ActionForm.vue';
export { default as FieldInput } from './resource/FieldInput.vue';
export { optionsSource } from './resource/optionsSource';
export type { ActionInfo, Detail, FieldInfo, FilterInfo, ListMeta, Outcome, ResourceColumn, ResourceRow } from './resource/types';

// Composables
export { useForm } from './composables/useForm';
export { useResource } from './composables/useResource';
export { useSort } from './composables/useSort';
export { useLocalPage } from './composables/useLocalPage';
export { useUrlQuery } from './composables/useUrlQuery';
export { useToasts } from './composables/useToasts';
export { lookupPostalCode, usePostalCode, type Address } from './composables/usePostalCode';

// Utilitários
export { centsToInput, formatCents, toCents, typeMoney } from './utils/money';
export { configureLocale, currentTimeZone, formatDate, formatDateTime, isoDay, parseDate, toLocalInput } from './utils/dates';
export { applyMask, digits, documentProblem, isCnpj, isCpf, type MaskName } from './utils/masks';

export type { AuditEntry, ChartSeries, CheckboxGroup, DateRange, NavGroup, NavItem, Select2Page, SelectOption, TableCell, TableColumn, TableRow, Tone } from './types';
export { ICONS, ICON_NAMES, iconPath } from './icons';
export { RESOURCE_CHANGED_EVENT } from './resource/events';
export { SCREEN_HELP, type ScreenHelp } from './help';
