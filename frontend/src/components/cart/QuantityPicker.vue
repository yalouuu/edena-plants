<script setup>
import { Minus, Plus } from "@lucide/vue";

defineProps({
  // Name of the plant, read by screen readers on each button.
  label: { type: String, required: true },
  max: { type: Number, required: true },
});

const quantity = defineModel({ type: Number, required: true });
</script>

<template>
  <div
    role="group"
    :aria-label="`Quantité, ${label}`"
    class="inline-flex items-center rounded-lg border border-ink/60 bg-white"
  >
    <button
      type="button"
      class="cursor-pointer rounded-l-lg p-3 text-forest hover:bg-mint/30 disabled:cursor-not-allowed disabled:opacity-40"
      :aria-label="`Retirer un exemplaire, ${label}`"
      :disabled="quantity <= 1"
      @click="quantity -= 1"
    >
      <Minus class="size-4" aria-hidden="true" />
    </button>
    <output class="min-w-8 text-center">{{ quantity }}</output>
    <button
      type="button"
      class="cursor-pointer rounded-r-lg p-3 text-forest hover:bg-mint/30 disabled:cursor-not-allowed disabled:opacity-40"
      :aria-label="`Ajouter un exemplaire, ${label}`"
      :disabled="quantity >= max"
      @click="quantity += 1"
    >
      <Plus class="size-4" aria-hidden="true" />
    </button>
  </div>
</template>
