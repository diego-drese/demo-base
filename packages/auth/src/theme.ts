/**
 * Claro, escuro ou automático (segue o aparelho), escolhido por cada pessoa (ADR-028; base: theme.ts do rodaro).
 * As cores dos dois temas vêm da instalação (Administração → Aparência); aqui só se escolhe qual vale, pelo atributo
 * data-theme do <html>. Fica no navegador (o index.html aplica antes de desenhar) e na pessoa (segue para outro
 * aparelho: a sessão sincroniza).
 */
export type ThemeChoice = 'auto' | 'light' | 'dark';

export const THEME_OPTIONS: { value: ThemeChoice; label: string }[] = [
  { value: 'auto', label: 'Automático' },
  { value: 'light', label: 'Claro' },
  { value: 'dark', label: 'Escuro' },
];

/** A mesma chave do script no index.html dos apps. */
export const THEME_STORAGE_KEY = 'demo-base.theme';

export function isThemeChoice(value: unknown): value is ThemeChoice {
  return value === 'auto' || value === 'light' || value === 'dark';
}

export function currentTheme(): ThemeChoice {
  const value = document.documentElement.dataset.theme;

  return isThemeChoice(value) ? value : 'auto';
}

/** Aplica no documento e guarda no navegador. */
export function applyTheme(choice: ThemeChoice): void {
  if (choice === 'auto') delete document.documentElement.dataset.theme;
  else document.documentElement.dataset.theme = choice;
  try {
    window.localStorage.setItem(THEME_STORAGE_KEY, choice);
  } catch {
    /* navegador sem armazenamento: vale só nesta aba */
  }
}
