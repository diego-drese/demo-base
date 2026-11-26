/**
 * Máscaras e validação de documentos brasileiros. O campo mostra formatado; a API recebe e guarda SÓ OS DÍGITOS e valida
 * de novo (a validação daqui é só para avisar antes de enviar).
 */
export type MaskName = 'cpf' | 'cnpj' | 'cpf_cnpj' | 'phone' | 'cep';

export const digits = (value: string | null | undefined): string => (value ?? '').replace(/\D/g, '');

function pattern(value: string, layout: string): string {
  let out = '';
  let i = 0;
  for (const char of layout) {
    if (i >= value.length) break;
    if (char === '#') out += value[i++];
    else out += char;
  }

  return out;
}

/** Aplica a máscara sobre o que foi digitado (aceita colado com ou sem pontuação). */
export function applyMask(value: string | null | undefined, mask: MaskName): string {
  const d = digits(value);
  switch (mask) {
    case 'cpf':
      return pattern(d.slice(0, 11), '###.###.###-##');
    case 'cnpj':
      return pattern(d.slice(0, 14), '##.###.###/####-##');
    case 'cpf_cnpj':
      return d.length <= 11 ? pattern(d, '###.###.###-##') : pattern(d.slice(0, 14), '##.###.###/####-##');
    case 'phone':
      // Fixo (10 dígitos) ou celular (11).
      return d.length <= 10 ? pattern(d, '(##) ####-####') : pattern(d.slice(0, 11), '(##) #####-####');
    case 'cep':
      return pattern(d.slice(0, 8), '#####-###');
  }
}

function checkDigit(base: string, weights: number[]): number {
  const sum = base.split('').reduce((total, char, index) => total + Number(char) * (weights[index] ?? 0), 0);
  const rest = sum % 11;

  return rest < 2 ? 0 : 11 - rest;
}

export function isCpf(value: string | null | undefined): boolean {
  const d = digits(value);
  if (d.length !== 11 || /^(\d)\1{10}$/.test(d)) return false;
  const first = checkDigit(d.slice(0, 9), [10, 9, 8, 7, 6, 5, 4, 3, 2]);
  const second = checkDigit(d.slice(0, 10), [11, 10, 9, 8, 7, 6, 5, 4, 3, 2]);

  return d.endsWith(`${first}${second}`);
}

export function isCnpj(value: string | null | undefined): boolean {
  const d = digits(value);
  if (d.length !== 14 || /^(\d)\1{13}$/.test(d)) return false;
  const first = checkDigit(d.slice(0, 12), [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);
  const second = checkDigit(d.slice(0, 13), [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);

  return d.endsWith(`${first}${second}`);
}

/** Mensagem de aviso para o campo, ou null se está tudo certo (ou incompleto demais para avisar). */
export function documentProblem(value: string | null | undefined, mask: MaskName): string | null {
  const d = digits(value);
  if (d === '') return null;
  if (mask === 'cpf' || (mask === 'cpf_cnpj' && d.length <= 11)) return d.length === 11 && !isCpf(d) ? 'CPF inválido.' : null;
  if (mask === 'cnpj' || mask === 'cpf_cnpj') return d.length === 14 && !isCnpj(d) ? 'CNPJ inválido.' : null;

  return null;
}
