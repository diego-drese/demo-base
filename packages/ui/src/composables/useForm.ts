import { reactive } from 'vue';
import { ApiError } from '@demo-base/api-client';

/**
 * Estado de formulário com validação do servidor (base: seadv2). Os erros 422 caem por campo (`form.error('email')`);
 * qualquer outra falha vira `form.message`. Quem valida é o servidor.
 *
 *   const form = useForm({ name: '', email: '' });
 *   await form.submit((data) => api('POST', '/users', data));
 */
export function useForm<T extends Record<string, unknown>>(initial: T) {
  const form = reactive({
    data: { ...initial } as T,
    errors: {} as Record<string, string>,
    message: '' as string,
    code: null as string | null,
    processing: false,

    error(field: string): string | undefined {
      return form.errors[field];
    },

    reset(): void {
      Object.assign(form.data, initial);
      form.errors = {};
      form.message = '';
    },

    async submit<R>(action: (data: T) => Promise<R>): Promise<R | undefined> {
      form.processing = true;
      form.errors = {};
      form.message = '';
      form.code = null;

      try {
        return await action(form.data as T);
      } catch (error) {
        if (error instanceof ApiError) {
          form.code = error.code;
          form.errors = Object.fromEntries(Object.entries(error.errors).map(([key, messages]) => [key, messages[0] ?? '']));
          form.message = Object.keys(form.errors).length > 0 && error.status === 422 ? '' : error.message;
        } else {
          form.message = 'Algo deu errado. Tente de novo.';
        }

        return undefined;
      } finally {
        form.processing = false;
      }
    },
  });

  return form;
}
