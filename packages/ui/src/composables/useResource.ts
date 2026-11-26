import { ref, type Ref } from 'vue';
import { api, ApiError } from '@demo-base/api-client';

/**
 * GET com carregando/erro, recarregável (base: seadv2). A API responde `{ data, meta? }`.
 *
 *   const { data, loading, error, load } = useResource<User[]>(() => `/users?busca=${busca.value}`);
 */
export function useResource<T>(path: () => string, options: { immediate?: boolean } = {}) {
  const data = ref<T | null>(null) as Ref<T | null>;
  const meta = ref<Record<string, unknown>>({});
  const loading = ref(options.immediate !== false);
  const error = ref<ApiError | null>(null);

  async function load(): Promise<void> {
    loading.value = true;
    error.value = null;

    try {
      const response = await api<{ data: T; meta?: Record<string, unknown> }>('GET', path());
      data.value = response.data;
      meta.value = response.meta ?? {};
    } catch (failure) {
      error.value = failure instanceof ApiError ? failure : new ApiError(0, 'Algo deu errado.');
    } finally {
      loading.value = false;
    }
  }

  if (options.immediate !== false) void load();

  return { data, meta, loading, error, load };
}
