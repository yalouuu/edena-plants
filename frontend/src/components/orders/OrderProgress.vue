<script setup>
/**
 * Steps of an order, from its creation to the delivery.
 */
import { computed } from "vue";

const props = defineProps({ status: { type: Object, required: true } });

const STEPS = [
  { code: "pending", label: "En attente" },
  { code: "confirmed", label: "Validée" },
  { code: "preparing", label: "En préparation" },
  { code: "shipped", label: "En transit" },
  { code: "delivered", label: "Livrée" },
];

const currentIndex = computed(() => STEPS.findIndex(({ code }) => code === props.status.code));
</script>

<template>
  <p v-if="currentIndex === -1" class="font-medium text-danger">Commande annulée</p>
  <ol v-else class="grid gap-2 sm:grid-cols-5">
    <li
      v-for="(step, index) in STEPS"
      :key="step.code"
      :aria-current="index === currentIndex ? 'step' : undefined"
      class="border-t-4 pt-2 text-sm"
      :class="[
        index <= currentIndex ? 'border-forest' : 'border-ink/20',
        { 'font-semibold text-forest': index === currentIndex },
      ]"
    >
      {{ step.label }}
      <span v-if="index < currentIndex" class="sr-only">(terminé)</span>
    </li>
  </ol>
</template>
