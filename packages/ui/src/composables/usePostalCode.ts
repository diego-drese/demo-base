import { watch } from 'vue';
import { digits } from '../utils/masks';

export interface Address {
  postalCode: string;
  street: string;
  district: string;
  city: string;
  /** Sigla da UF (RS, SC...). */
  state: string;
  /** Código IBGE do município. */
  ibge: string;
  /** Já no formato das fontes `cities` e `states` (o número é o código do IBGE): é só pôr no select2. */
  cityId: number | null;
  stateId: number | null;
}

interface ViaCep {
  erro?: boolean;
  cep?: string;
  logradouro?: string;
  bairro?: string;
  localidade?: string;
  uf?: string;
  ibge?: string;
}

/**
 * Endereço de um CEP pelo ViaCEP, direto do navegador da pessoa (base: usePostalCode do rodaro). Só o CEP sai daqui.
 * Fora do ar ou CEP inexistente → null (a pessoa digita o endereço).
 */
export async function lookupPostalCode(postalCode: string): Promise<Address | null> {
  const code = digits(postalCode);
  if (code.length !== 8) return null;
  try {
    const response = await fetch(`https://viacep.com.br/ws/${code}/json/`);
    const found = response.ok ? ((await response.json()) as ViaCep) : null;
    if (!found || found.erro) return null;

    return {
      postalCode: code,
      street: found.logradouro ?? '',
      district: found.bairro ?? '',
      city: found.localidade ?? '',
      state: found.uf ?? '',
      ibge: found.ibge ?? '',
      cityId: /^\d{7}$/.test(found.ibge ?? '') ? Number(found.ibge) : null,
      stateId: /^\d{7}$/.test(found.ibge ?? '') ? Number(found.ibge!.slice(0, 2)) : null,
    };
  } catch {
    return null;
  }
}

/**
 * Preenche o endereço quando o CEP fica completo (8 dígitos). Cada CEP é consultado uma vez.
 *
 *   usePostalCode(() => form.data.cep, (address) => Object.assign(form.data, { rua: address.street, state_id: address.stateId, city_id: address.cityId }));
 */
export function usePostalCode(postalCode: () => string | null | undefined, fill: (address: Address) => void): void {
  let last = '';
  watch(postalCode, async (value) => {
    const code = digits(value);
    if (code.length !== 8 || code === last) return;
    last = code;
    const address = await lookupPostalCode(code);
    if (address) fill(address);
  });
}
