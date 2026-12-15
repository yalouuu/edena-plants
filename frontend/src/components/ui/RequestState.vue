<script setup>
/**
 * Shows the loading and error states of a request, then its content.
 */
defineProps({
  isLoading: { type: Boolean, required: true },
  error: { type: Object, default: null },
});
defineEmits(["retry"]);
</script>

<template>
  <div v-if="error" role="alert" class="flex flex-col items-center gap-4 py-12 text-center">
    <p class="font-medium text-danger">{{ error.message }}</p>
    <button type="button" class="btn-brand" @click="$emit('retry')">Réessayer</button>
  </div>
  <p v-else-if="isLoading" role="status" class="py-12 text-center">Chargement en cours...</p>
  <slot v-else />
</template>
