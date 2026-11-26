<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue';
import UiAvatar from './UiAvatar.vue';
import UiButton from './UiButton.vue';

/**
 * Foto com recorte (ADR-005): a pessoa escolhe a imagem, arrasta para enquadrar e ajusta o zoom num quadrado; o navegador
 * recorta e entrega um arquivo quadrado (512 px, webp). O servidor confere e reduz de novo. `remove` pede para tirar a foto.
 *
 *   <UiAvatarUpload :name="user.name" :src="user.avatar" @change="(file) => (form.avatar = file)" @remove="form.remove = true" />
 */
const props = withDefaults(defineProps<{ name: string; src?: string | null; size?: number }>(), { src: null, size: 240 });
const emit = defineEmits<{ change: [file: File]; remove: [] }>();

const input = ref<HTMLInputElement | null>(null);
const image = ref<HTMLImageElement | null>(null);
const url = ref<string | null>(null);
const zoom = ref(1);
const offset = ref({ x: 0, y: 0 });
const error = ref<string | null>(null);
let drag: { x: number; y: number; ox: number; oy: number } | null = null;

/** Escala para a imagem cobrir o quadrado inteiro no zoom 1. */
const base = computed(() => (image.value ? props.size / Math.min(image.value.naturalWidth, image.value.naturalHeight) : 1));
const style = computed(() => {
  if (!image.value) return {};
  const scale = base.value * zoom.value;

  return {
    width: `${image.value.naturalWidth * scale}px`,
    height: `${image.value.naturalHeight * scale}px`,
    transform: `translate(calc(-50% + ${offset.value.x}px), calc(-50% + ${offset.value.y}px))`,
  };
});

function choose(event: Event): void {
  const file = (event.target as HTMLInputElement).files?.[0];
  if (!file) return;
  if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
    error.value = 'A foto precisa ser JPG, PNG ou WEBP.';

    return;
  }
  error.value = null;
  if (url.value) URL.revokeObjectURL(url.value);
  url.value = URL.createObjectURL(file);
  zoom.value = 1;
  offset.value = { x: 0, y: 0 };
  const img = new Image();
  img.onload = () => (image.value = img);
  img.src = url.value;
}

function start(event: PointerEvent): void {
  drag = { x: event.clientX, y: event.clientY, ox: offset.value.x, oy: offset.value.y };
  (event.target as HTMLElement).setPointerCapture?.(event.pointerId);
}

function move(event: PointerEvent): void {
  if (!drag) return;
  offset.value = { x: drag.ox + event.clientX - drag.x, y: drag.oy + event.clientY - drag.y };
}

/** Recorta o que está no quadrado e entrega como arquivo. */
function apply(): void {
  if (!image.value) return;
  const out = 512;
  const canvas = document.createElement('canvas');
  canvas.width = out;
  canvas.height = out;
  const context = canvas.getContext('2d');
  if (!context) return;
  const scale = base.value * zoom.value;
  const sourceSide = props.size / scale;
  const sx = image.value.naturalWidth / 2 - (props.size / 2 + offset.value.x) / scale;
  const sy = image.value.naturalHeight / 2 - (props.size / 2 + offset.value.y) / scale;
  context.drawImage(image.value, sx, sy, sourceSide, sourceSide, 0, 0, out, out);
  canvas.toBlob((blob) => {
    if (!blob) return;
    emit('change', new File([blob], 'foto.webp', { type: blob.type || 'image/webp' }));
    preview.value = canvas.toDataURL('image/webp');
    cancel();
  }, 'image/webp', 0.9);
}

const preview = ref<string | null>(null);

function cancel(): void {
  image.value = null;
  if (url.value) URL.revokeObjectURL(url.value);
  url.value = null;
  if (input.value) input.value.value = '';
}

onBeforeUnmount(() => {
  if (url.value) URL.revokeObjectURL(url.value);
});
</script>

<template>
  <div data-test="avatar-upload">
    <div v-if="image" class="space-y-3">
      <div
        class="relative cursor-move touch-none overflow-hidden rounded-full border border-default bg-elevated"
        :style="{ width: `${size}px`, height: `${size}px` }"
        data-test="avatar-crop"
        @pointerdown="start"
        @pointermove="move"
        @pointerup="drag = null"
        @pointercancel="drag = null"
      >
        <img :src="url ?? undefined" alt="" class="pointer-events-none absolute top-1/2 left-1/2 max-w-none select-none" :style="style" draggable="false" />
      </div>
      <label class="flex items-center gap-2 text-sm" :style="{ width: `${size}px` }">
        <span class="text-secondary">Zoom</span>
        <input v-model.number="zoom" type="range" min="1" max="4" step="0.05" class="flex-1" aria-label="Zoom da foto" />
      </label>
      <p class="text-xs text-muted">Arraste a foto para enquadrar.</p>
      <div class="flex gap-2">
        <UiButton size="sm" data-test="avatar-apply" @click="apply">Usar esta foto</UiButton>
        <UiButton size="sm" variant="ghost" @click="cancel">Cancelar</UiButton>
      </div>
    </div>

    <div v-else class="flex items-center gap-4">
      <img v-if="preview" :src="preview" alt="" class="size-16 rounded-full object-cover" data-test="avatar-preview" />
      <UiAvatar v-else :name="name" :src="src" size="lg" />
      <div class="flex flex-wrap gap-2">
        <UiButton size="sm" variant="secondary" data-test="avatar-choose" @click="input?.click()">{{ src || preview ? 'Trocar a foto' : 'Escolher uma foto' }}</UiButton>
        <UiButton v-if="src && !preview" size="sm" variant="ghost" data-test="avatar-remove" @click="emit('remove')">Tirar a foto</UiButton>
      </div>
      <input ref="input" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" data-test="avatar-input" @change="choose" />
    </div>
    <p v-if="error" class="mt-2 text-sm text-danger">{{ error }}</p>
  </div>
</template>
