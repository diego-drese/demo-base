import { reactive } from 'vue';

export type ToastTone = 'success' | 'danger' | 'info' | 'warning';
export interface Toast {
  id: number;
  tone: ToastTone;
  text: string;
}

/** Lista única de avisos da aplicação (desenhada pelo `UiToasts`, que fica uma vez no App.vue). */
const state = reactive<{ list: Toast[] }>({ list: [] });
let seq = 0;

/**
 * Avisos rápidos no canto da tela (base: Toasts do allux):
 *
 *   const toasts = useToasts();
 *   toasts.success('Salvo.');
 *   toasts.error('Não foi possível salvar.');
 *
 * Somem sozinhos (erro fica mais tempo) e podem ser fechados.
 */
export function useToasts() {
  function push(tone: ToastTone, text: string, ms = tone === 'danger' ? 8000 : 4000): number {
    const id = ++seq;
    state.list.push({ id, tone, text });
    if (ms > 0) setTimeout(() => dismiss(id), ms);

    return id;
  }

  function dismiss(id: number): void {
    const index = state.list.findIndex((toast) => toast.id === id);
    if (index >= 0) state.list.splice(index, 1);
  }

  return {
    list: state.list,
    push,
    dismiss,
    success: (text: string) => push('success', text),
    error: (text: string) => push('danger', text),
    info: (text: string) => push('info', text),
    warning: (text: string) => push('warning', text),
  };
}
