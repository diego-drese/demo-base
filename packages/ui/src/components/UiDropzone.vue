<script setup lang="ts">
import { computed, ref } from 'vue';
import UiButton from './UiButton.vue';

export interface DropItem {
  id: number;
  file: File;
  progress: number;
  status: 'waiting' | 'sending' | 'done' | 'error';
  error?: string;
  hint?: string | null;
}

/**
 * Área de envio de arquivos (base: UiDropzone do seadv2): arrastar e soltar (ou clicar), vários arquivos, cada
 * um com nome, tamanho, barra de progresso e situação. Quem usa faz o envio de cada arquivo (`send`) e informa o progresso.
 */
const props = withDefaults(defineProps<{
  send: (file: File, onProgress: (percent: number) => void) => Promise<void>;
  maxMb?: number;
  accept?: string;
  hint?: string;
}>(), { maxMb: 20, accept: undefined, hint: undefined });
const emit = defineEmits<{ sent: [count: number] }>();

const items = ref<DropItem[]>([]);
const over = ref(false);
const sending = ref(false);
const input = ref<HTMLInputElement | null>(null);
let seq = 0;
const waiting = computed(() => items.value.filter((i) => i.status === 'waiting' || i.status === 'error').length);

function add(list: FileList | null | undefined): void {
  for (const file of Array.from(list ?? [])) {
    const tooBig = file.size > props.maxMb * 1024 * 1024;
    items.value.push({ id: ++seq, file, progress: 0, status: tooBig ? 'error' : 'waiting', error: tooBig ? `Maior que ${props.maxMb} MB.` : undefined });
  }
  if (input.value) input.value.value = '';
}
function onDrop(e: DragEvent): void {
  over.value = false;
  add(e.dataTransfer?.files);
}
const remove = (id: number) => (items.value = items.value.filter((i) => i.id !== id));

async function sendAll(): Promise<void> {
  sending.value = true;
  let ok = 0;
  for (const item of items.value.filter((i) => i.status === 'waiting' || (i.status === 'error' && i.file.size <= props.maxMb * 1024 * 1024))) {
    item.status = 'sending';
    item.error = undefined;
    try {
      await props.send(item.file, (p) => (item.progress = p));
      item.progress = 100;
      item.status = 'done';
      ok++;
    } catch (e) {
      item.status = 'error';
      item.error = e instanceof Error ? e.message : 'Não foi possível enviar.';
    }
  }
  sending.value = false;
  if (ok) emit('sent', ok);
  // Os enviados saem da lista depois de um instante; os com erro ficam para tentar de novo.
  setTimeout(() => (items.value = items.value.filter((i) => i.status !== 'done')), 1500);
}

const size = (b: number) => (b > 1e6 ? `${(b / 1e6).toFixed(1)} MB` : `${Math.max(1, Math.round(b / 1e3))} kB`);
</script>

<template>
  <div class="space-y-2" data-test="dropzone">
    <div
      class="flex cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed px-4 py-6 text-center transition"
      :class="over ? 'border-action bg-action/5' : 'border-default hover:bg-elevated'"
      role="button"
      tabindex="0"
      @click="input?.click()"
      @keydown.enter.prevent="input?.click()"
      @dragover.prevent="over = true"
      @dragleave.prevent="over = false"
      @drop.prevent="onDrop"
    >
      <svg viewBox="0 0 24 24" class="size-8 text-secondary" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 16V4m0 0-4 4m4-4 4 4M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3" /></svg>
      <p class="text-sm font-semibold">Arraste os arquivos aqui ou clique para escolher</p>
      <p class="text-xs text-muted">{{ hint ?? `Vários arquivos de uma vez, até ${maxMb} MB cada.` }}</p>
      <input ref="input" type="file" multiple class="hidden" :accept="accept" @change="(e) => add((e.target as HTMLInputElement).files)" />
    </div>

    <ul v-if="items.length" class="space-y-1">
      <li v-for="i in items" :key="i.id" class="rounded-md border border-default px-3 py-2 text-sm">
        <div class="flex items-center gap-2">
          <span class="flex-1 truncate" :title="i.file.name">{{ i.file.name }} <span class="text-xs text-muted">· {{ size(i.file.size) }}</span></span>
          <span v-if="i.status === 'done'" class="text-xs font-semibold text-success">enviado ✓</span>
          <span v-else-if="i.status === 'sending'" class="text-xs tabular-nums text-secondary">{{ i.progress }}%</span>
          <button v-else type="button" class="text-xs underline" :disabled="sending" @click="remove(i.id)">tirar</button>
        </div>
        <div v-if="i.status === 'sending' || i.status === 'done'" class="mt-1 h-1.5 rounded bg-elevated">
          <div class="h-1.5 rounded bg-action transition-all" :style="{ width: `${i.progress}%` }" />
        </div>
        <p v-if="i.error" class="mt-1 text-xs text-danger">{{ i.error }}</p>
        <p v-else-if="i.hint && i.status === 'waiting'" class="mt-1 text-xs text-warning">{{ i.hint }}</p>
      </li>
    </ul>
    <div v-if="waiting" class="flex flex-wrap items-center gap-3">
      <slot name="options" />
      <UiButton class="ml-auto" :loading="sending" data-test="dropzone-send" :action="sendAll">Enviar {{ waiting }} arquivo(s)</UiButton>
    </div>
  </div>
</template>
