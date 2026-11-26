import { computed, ref, watch, type Ref } from 'vue';

/**
 * Paginação local (base: seadv2): tudo vem de uma vez e a tela mostra de N em N. Mudou o tamanho da página, volta para
 * a primeira. Use com `UiPagination`. Lista grande (milhares) é paginada no servidor (padrão Resource).
 */
export function useLocalPage<T>(rows: Ref<T[]>, initialSize = 25) {
  const page = ref(1);
  const pageSize = ref(initialSize);
  const total = computed(() => rows.value.length);
  const pages = computed(() => Math.max(1, Math.ceil(total.value / pageSize.value)));
  const visible = computed(() => rows.value.slice((page.value - 1) * pageSize.value, page.value * pageSize.value));

  watch(pageSize, () => {
    page.value = 1;
  });
  watch(pages, (n) => {
    if (page.value > n) page.value = n;
  });

  return { page, pageSize, total, pages, visible, reset: () => (page.value = 1) };
}
