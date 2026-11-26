import { computed, ref, type Ref } from 'vue';

/**
 * Ordenação por coluna numa lista que já está na tela (base: seadv2): clicar no título ordena; clicar de novo inverte.
 * Comparação em pt-BR (acentos e números no lugar certo); vazios sempre no fim. Para listas paginadas no servidor, a
 * ordenação vai na URL e quem ordena é a API (padrão Resource).
 */
export function useSort<T, K extends string>(rows: Ref<T[]>, initial: K, initialDir: 'asc' | 'desc' = 'asc', get?: (row: T, key: K) => unknown) {
  const key = ref(initial) as Ref<K>;
  const dir = ref<'asc' | 'desc'>(initialDir);
  const collator = new Intl.Collator('pt-BR', { numeric: true, sensitivity: 'base' });
  const value = (row: T, k: K) => (get ? get(row, k) : (row as Record<string, unknown>)[k]);

  const sorted = computed(() =>
    [...rows.value].sort((a, b) => {
      const va = value(a, key.value);
      const vb = value(b, key.value);
      if (va === vb) return 0;
      if (va === null || va === undefined || va === '') return 1;
      if (vb === null || vb === undefined || vb === '') return -1;
      const c = typeof va === 'number' && typeof vb === 'number' ? va - vb : collator.compare(String(va), String(vb));

      return dir.value === 'asc' ? c : -c;
    }),
  );

  function sortBy(k: K): void {
    if (key.value === k) {
      dir.value = dir.value === 'asc' ? 'desc' : 'asc';
    } else {
      key.value = k;
      dir.value = 'asc';
    }
  }

  return { key, dir, sorted, sortBy };
}
