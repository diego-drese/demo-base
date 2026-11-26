import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { describe, expect, it } from 'vitest';

/**
 * O padrão dos componentes não pode se perder (ADR-012): todo componente exportado por @demo-base/ui precisa aparecer
 * no Catálogo (/dev/componentes) e no docs/02-COMPONENTES.md. Componente novo sem exemplo ou sem documentação quebra aqui.
 */
const root = resolve(__dirname, '../../..');
const read = (path: string) => readFileSync(resolve(root, path), 'utf8');

const exported = [...read('packages/ui/src/index.ts').matchAll(/export \{ default as (Ui\w+) \}/g)].map((match) => match[1]!);
/** Usados por dentro de outros componentes do catálogo (o UiAppShell desenha o UiBrandLogo e o UiAvatar, etc.). */
const indirect = ['UiBrandLogo', 'UiAvatar', 'UiSortHeader', 'UiDrawer', 'UiToasts'];

describe('Catálogo de componentes', () => {
  it('encontra os componentes exportados', () => {
    expect(exported.length).toBeGreaterThan(25);
  });

  it.each(exported)('%s aparece no Catálogo', (name) => {
    const catalog = ['views/dev/CatalogView.vue', 'App.vue', 'layouts/AppLayout.vue'].map((file) => read(`apps/web/src/${file}`)).concat(read('packages/auth/src/AuthLayout.vue')).join('');

    expect(indirect.includes(name) || catalog.includes(`<${name}`), `${name} sem exemplo em CatalogView.vue`).toBe(true);
  });

  it.each(exported)('%s está documentado em docs/02-COMPONENTES.md', (name) => {
    expect(read('docs/02-COMPONENTES.md'), `${name} sem linha em docs/02-COMPONENTES.md`).toContain(`\`${name}\``);
  });
});
