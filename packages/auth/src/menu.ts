import { defineStore } from 'pinia';
import { api } from '@demo-base/api-client';
import type { NavGroup } from '@demo-base/ui';

export interface Menu {
  /** O menu do sistema (o dia a dia). */
  main: NavGroup[];
  /** A área da plataforma (super administrador, ADR-027); vazia para quem não é. */
  platform: NavGroup[];
}

/**
 * O menu do app (ADR-031): vem pronto da API (GET /me/menu), com ícones, já filtrado pelo que a pessoa pode ver. O código
 * declara cada item (Resource, módulo, config/menu.php) e o super administrador ajusta em Plataforma → Menus.
 */
export const useMenuStore = defineStore('menu', {
  state: () => ({ main: [] as NavGroup[], platform: [] as NavGroup[], loadedFor: null as number | null }),

  actions: {
    /** Carrega o menu da pessoa (de novo só se trocou de pessoa ou se `force`). */
    async load(userId: number, force = false): Promise<void> {
      if (!force && this.loadedFor === userId) return;
      const menu = (await api<{ data?: Partial<Menu> }>('GET', '/me/menu')).data;
      this.main = menu?.main ?? [];
      this.platform = menu?.platform ?? [];
      this.loadedFor = userId;
    },

    clear(): void {
      this.main = [];
      this.platform = [];
      this.loadedFor = null;
    },
  },
});
