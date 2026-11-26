import { reactive, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';

/**
 * Filtros na URL (base: prospek): sobrevivem ao F5 e o link pode ser compartilhado.
 *
 *   const query = useUrlQuery({ busca: '', situacao: 'ativos' });
 *   query.set({ busca: 'ana' });          // troca a URL
 *   query.onChange(() => load());          // recarrega quando a URL muda
 *
 * Valor igual ao padrão sai da URL, para o endereço ficar limpo.
 */
export function useUrlQuery<T extends Record<string, string>>(defaults: T) {
  const route = useRoute();
  const router = useRouter();
  const listeners: (() => void)[] = [];

  const read = (): T =>
    Object.fromEntries(
      Object.entries(defaults).map(([key, value]) => [key, typeof route.query[key] === 'string' ? (route.query[key] as string) : value]),
    ) as T;

  const state = reactive({
    ...read(),
    set(values: Partial<T>): void {
      const next: Record<string, unknown> = { ...route.query };
      for (const [key, value] of Object.entries(values)) {
        if (value === undefined || value === '' || value === defaults[key]) delete next[key];
        else next[key] = value;
      }
      void router.replace({ query: next as Record<string, string> });
    },
    onChange(listener: () => void): void {
      listeners.push(listener);
    },
  });

  watch(
    () => route.query,
    () => {
      Object.assign(state, read());
      listeners.forEach((listener) => listener());
    },
  );

  return state;
}
