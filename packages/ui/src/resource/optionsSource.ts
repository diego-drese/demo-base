import { api } from '@demo-base/api-client';
import type { Select2Page, SelectOption } from '../types';

function query(params: Record<string, unknown>): URLSearchParams {
  const search = new URLSearchParams();
  for (const [key, value] of Object.entries(params)) {
    for (const one of Array.isArray(value) ? value : value === null || value === undefined || value === '' ? [] : [value]) {
      search.append(`${key}[]`, String(one));
    }
  }

  return search;
}

/**
 * Liga um `UiSelect2` a uma fonte da API (/api/v1/options/{source}, ADR-015):
 *
 *   const cities = optionsSource('cities');
 *   <UiSelect2 :search="cities.search" :resolve="cities.resolve" :params="{ states }" />
 */
export function optionsSource(source: string) {
  return {
    async search(text: string, params: Record<string, unknown>, limit: number): Promise<Select2Page> {
      const search = query(params);
      search.set('q', text);
      search.set('limit', String(limit));

      return api<Select2Page>('GET', `/options/${source}?${search}`);
    },
    async resolve(values: (string | number)[], params: Record<string, unknown>): Promise<SelectOption[]> {
      const search = query({ ...params, ids: values });

      return (await api<Select2Page>('GET', `/options/${source}?${search}`)).items;
    },
  };
}
