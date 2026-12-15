<script setup>
/**
 * Small window above the page, mostly to confirm an action that cannot be undone.
 *
 * The native dialog element keeps the keyboard focus inside, closes with Escape and gives the
 * focus back to the button that opened it.
 */
import { useId, useTemplateRef } from "vue";

defineProps({
  title: { type: String, required: true },
  confirmLabel: { type: String, default: "Supprimer" },
  dismissLabel: { type: String, default: "Annuler" },
  isPending: { type: Boolean, default: false },
  // True for a form that destroys nothing: the button is not red.
  isSafe: { type: Boolean, default: false },
});
const emit = defineEmits(["confirm"]);

const titleId = useId();
const dialog = useTemplateRef("dialog");

defineExpose({
  open: () => dialog.value.showModal(),
  close: () => dialog.value.close(),
});
</script>

<template>
  <dialog
    ref="dialog"
    :aria-labelledby="titleId"
    class="m-auto w-[min(28rem,calc(100vw-2rem))] rounded-lg bg-cream p-6 text-ink shadow-xl backdrop:bg-ink/60"
  >
    <form class="flex flex-col gap-5" novalidate @submit.prevent="emit('confirm')">
      <h2 :id="titleId" class="text-xl">{{ title }}</h2>
      <slot />
      <div class="flex flex-wrap justify-end gap-3">
        <button type="button" class="btn-plain" @click="dialog.close()">{{ dismissLabel }}</button>
        <button
          type="submit"
          :class="isSafe ? 'btn-brand' : 'btn-danger'"
          :disabled="isPending"
        >
          {{ confirmLabel }}
        </button>
      </div>
    </form>
  </dialog>
</template>
