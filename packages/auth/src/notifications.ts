import { defineStore } from 'pinia';
import { api } from '@demo-base/api-client';

/**
 * O número do sino (ADR-029): pergunta à API a cada 30 s e quando a aba volta a ficar ativa. Quem permitiu o push já
 * é avisado na hora pelo aparelho; o sino é para quem está com o sistema aberto.
 */
export const useNotificationsStore = defineStore('notifications', {
  state: () => ({ unread: 0, timer: null as ReturnType<typeof setInterval> | null }),

  actions: {
    async refresh(): Promise<void> {
      try {
        this.unread = (await api<{ data: { unread: number } }>('GET', '/me/notifications/unread')).data.unread;
      } catch {
        /* sem rede ou sessão encerrada: tenta de novo na próxima vez */
      }
    },

    start(): void {
      if (this.timer) return;
      void this.refresh();
      this.timer = setInterval(() => document.visibilityState === 'visible' && void this.refresh(), 30_000);
      document.addEventListener('visibilitychange', onVisible);
    },

    stop(): void {
      if (this.timer) clearInterval(this.timer);
      this.timer = null;
      document.removeEventListener('visibilitychange', onVisible);
    },
  },
});

function onVisible(): void {
  if (document.visibilityState === 'visible') void useNotificationsStore().refresh();
}
