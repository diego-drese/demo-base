/**
 * Datas para as pessoas (base: utils/dates.ts do rodaro). O banco guarda em UTC; a tela mostra no fuso e idioma da
 * instalação (padrão: horário de Brasília, pt-BR). Aceita "2026-10-17", "2026-10-17 13:22:36" e ISO com "T"/"Z".
 */
let timeZone = 'America/Sao_Paulo';
let locale = 'pt-BR';

/** Chamado ao carregar a sessão (GET /system ou /me): fuso e idioma da instalação. */
export function configureLocale(tz?: string | null, lang?: string | null): void {
  if (tz) timeZone = tz;
  if (lang) locale = lang.replace('_', '-');
  document.documentElement.lang = locale;
}

export function parseDate(value: string | null | undefined): Date | null {
  if (!value) return null;
  let v = value.trim();
  const dateOnly = /^\d{4}-\d{2}-\d{2}$/.test(v);
  // Só a data: meio-dia UTC, para não mudar de dia em nenhum fuso do Brasil.
  if (dateOnly) v += 'T12:00:00Z';
  v = v.replace(' ', 'T').replace(/([+-]\d{2})$/, '$1:00');
  // Sem fuso informado: o servidor manda em UTC.
  if (!dateOnly && /T\d{2}:\d{2}(:\d{2}(\.\d+)?)?$/.test(v)) v += 'Z';
  const d = new Date(v);

  return Number.isNaN(d.getTime()) ? null : d;
}

export const formatDate = (value: string | null | undefined, empty = '—'): string =>
  parseDate(value)?.toLocaleDateString(locale, { timeZone }) ?? empty;

export const formatDateTime = (value: string | null | undefined, empty = '—'): string =>
  parseDate(value)?.toLocaleString(locale, { timeZone, dateStyle: 'short', timeStyle: 'short' }) ?? empty;

/** Data local "YYYY-MM-DD" (para <input type="date"> e filtros na URL). */
export function isoDay(date: Date): string {
  const pad = (n: number) => String(n).padStart(2, '0');

  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}
