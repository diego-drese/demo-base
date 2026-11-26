/**
 * Dinheiro no padrão da casca (ADR-012): a API e o banco guardam CENTAVOS (inteiro). A tela mostra "R$ 1.234,56".
 * Base: utils/money.ts do prospek (centavos) e typeMoney do rodaro (digitação de banco).
 */
const money = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

/** Centavos → "R$ 1.234,56". Vazio → "—". */
export const formatCents = (cents: number | null | undefined): string =>
  cents === null || cents === undefined ? '—' : money.format(cents / 100);

/** Centavos → "1.234,56" (sem o R$), para preencher um campo. Vazio → "". */
export function centsToInput(cents: number | null | undefined): string {
  if (cents === null || cents === undefined) return '';
  const negative = cents < 0;
  const digits = String(Math.abs(Math.trunc(cents))).padStart(3, '0');
  const whole = digits.slice(0, -2).replace(/\B(?=(\d{3})+(?!\d))/g, '.');

  return `${negative ? '-' : ''}${whole},${digits.slice(-2)}`;
}

/**
 * Como nos apps de banco: os dígitos enchem a partir dos centavos ("123456" → "1.234,56").
 * Com `signed`, um "-" no começo deixa o valor negativo.
 */
export function typeMoney(value: string, signed = false): string {
  const negative = signed && value.trim().startsWith('-');
  const digits = value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
  if (digits === '') return negative ? '-' : '';
  const cents = digits.padStart(3, '0');
  const whole = cents.slice(0, -2).replace(/\B(?=(\d{3})+(?!\d))/g, '.');

  return `${negative ? '-' : ''}${whole},${cents.slice(-2)}`;
}

/** "1.234,56", "1234.56" ou "R$ 10" → centavos. Vazio ou inválido → null. */
export function toCents(value: string | number | null | undefined): number | null {
  if (value === null || value === undefined || String(value).trim() === '' || String(value).trim() === '-') return null;
  const text = String(value).trim().replace(/[R$\s]/g, '');
  const normalized = text.includes(',') ? text.replace(/\./g, '').replace(',', '.') : text;
  const number = Number(normalized);

  return Number.isFinite(number) ? Math.round(number * 100) : null;
}
