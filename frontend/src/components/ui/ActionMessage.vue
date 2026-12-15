<script setup>
/**
 * Result of a form, announced by screen readers.
 */
defineProps({
  error: { type: Object, default: null },
  success: { type: String, default: "" },
});
</script>

<template>
  <p v-if="error" role="alert" class="font-medium text-danger">{{ error.message }}</p>
  <p role="status" class="font-medium text-forest empty:hidden">{{ success }}</p>
</template>
