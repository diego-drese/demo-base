<script setup lang="ts">
import { onBeforeUnmount, watch } from 'vue';
import Underline from '@tiptap/extension-underline';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';

/**
 * Visual text editor (base: rodaro):
 * bold, italic, underline, titles, lists, quote, line. Only these tags leave
 * it, and the server cleans again on save (App\Support\SafeHtml).
 */
const props = defineProps<{ invalid?: boolean; disabled?: boolean; id?: string }>();
const model = defineModel<string>({ default: '' });

const editor = useEditor({
  content: model.value,
  editable: !props.disabled,
  extensions: [StarterKit.configure({ code: false, codeBlock: false }), Underline],
  editorProps: { attributes: { class: 'rich-text min-h-48 px-3 py-2.5 focus:outline-none', ...(props.id ? { id: props.id } : {}) } },
  onUpdate: ({ editor: current }) => {
    model.value = current.isEmpty ? '' : current.getHTML();
  },
});

watch(model, (value) => {
  if (editor.value && value !== editor.value.getHTML()) editor.value.commands.setContent(value || '', false);
});
onBeforeUnmount(() => editor.value?.destroy());

type Command = { label: string; title: string; run: () => void; active: () => boolean };
const commands: Command[] = [
  { label: 'N', title: 'Negrito', run: () => editor.value?.chain().focus().toggleBold().run(), active: () => !!editor.value?.isActive('bold') },
  { label: 'I', title: 'Itálico', run: () => editor.value?.chain().focus().toggleItalic().run(), active: () => !!editor.value?.isActive('italic') },
  { label: 'S', title: 'Sublinhado', run: () => editor.value?.chain().focus().toggleUnderline().run(), active: () => !!editor.value?.isActive('underline') },
  { label: 'T1', title: 'Título', run: () => editor.value?.chain().focus().toggleHeading({ level: 2 }).run(), active: () => !!editor.value?.isActive('heading', { level: 2 }) },
  { label: 'T2', title: 'Subtítulo', run: () => editor.value?.chain().focus().toggleHeading({ level: 3 }).run(), active: () => !!editor.value?.isActive('heading', { level: 3 }) },
  { label: '•', title: 'Lista', run: () => editor.value?.chain().focus().toggleBulletList().run(), active: () => !!editor.value?.isActive('bulletList') },
  { label: '1.', title: 'Lista numerada', run: () => editor.value?.chain().focus().toggleOrderedList().run(), active: () => !!editor.value?.isActive('orderedList') },
  { label: '❝', title: 'Citação', run: () => editor.value?.chain().focus().toggleBlockquote().run(), active: () => !!editor.value?.isActive('blockquote') },
  { label: '—', title: 'Linha', run: () => editor.value?.chain().focus().setHorizontalRule().run(), active: () => false },
  { label: '↶', title: 'Desfazer', run: () => editor.value?.chain().focus().undo().run(), active: () => false },
  { label: '↷', title: 'Refazer', run: () => editor.value?.chain().focus().redo().run(), active: () => false },
];
</script>

<template>
  <div class="rounded-md border bg-surface" :class="invalid ? 'border-danger' : 'border-default focus-within:border-action'" data-test="rich-text">
    <div v-if="!disabled" class="flex flex-wrap gap-1 border-b border-default px-2 py-1.5" role="toolbar" aria-label="Formatação">
      <button
        v-for="command in commands"
        :key="command.title"
        type="button"
        class="min-w-8 rounded px-2 py-1 text-sm font-semibold hover:bg-elevated"
        :class="command.active() ? 'bg-elevated text-action' : 'text-secondary'"
        :title="command.title"
        :aria-label="command.title"
        :aria-pressed="command.active()"
        @click="command.run"
      >
        {{ command.label }}
      </button>
    </div>
    <EditorContent :editor="editor" class="max-h-[60vh] overflow-y-auto" />
  </div>
</template>

<style scoped>
:deep(.rich-text h2) { font-size: 1.25rem; font-weight: 700; margin: 0.75rem 0 0.25rem; }
:deep(.rich-text h3) { font-size: 1.05rem; font-weight: 700; margin: 0.5rem 0 0.25rem; }
:deep(.rich-text p) { margin: 0.35rem 0; }
:deep(.rich-text ul) { list-style: disc; padding-left: 1.5rem; }
:deep(.rich-text ol) { list-style: decimal; padding-left: 1.5rem; }
:deep(.rich-text blockquote) { border-left: 3px solid var(--border-default); padding-left: 0.75rem; color: var(--text-secondary); }
:deep(.rich-text hr) { margin: 0.75rem 0; border-color: var(--border-default); }
</style>
