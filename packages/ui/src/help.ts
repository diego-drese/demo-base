import type { InjectionKey, Ref } from 'vue';

/**
 * A ajuda da tela (ADR-032; base: travacerca/rodaro). O app fornece (provide) a chave da tela atual e como abrir a
 * ajuda; o UiPageHeader mostra o "?" ao lado do título quando há ajuda. Assim toda tela com cabeçalho ganha o botão
 * sem mexer nela.
 */
export interface ScreenHelp {
  /** A chave da ajuda da tela atual (null: sem ajuda). */
  key: Ref<string | null>;
  open: () => void;
}

export const SCREEN_HELP: InjectionKey<ScreenHelp> = Symbol('screen-help');
