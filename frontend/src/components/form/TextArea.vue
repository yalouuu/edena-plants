<script setup>
/**
 * Labelled multi-line field with its error message.
 */
defineProps({
  id: { type: String, required: true },
  label: { type: String, required: true },
  error: { type: String, default: "" },
});
defineOptions({ inheritAttrs: false });

const value = defineModel({ type: String, required: true });
</script>

<template>
  <div class="flex flex-col gap-2">
    <label :for="id" class="text-sm text-forest">{{ label }}</label>
    <textarea
      :id="id"
      v-model="value"
      rows="6"
      :aria-invalid="error !== ''"
      :aria-describedby="error ? `${id}-error` : undefined"
      class="field h-auto py-3"
      v-bind="$attrs"
    ></textarea>
    <p v-if="error" :id="`${id}-error`" class="text-sm font-medium text-danger">{{ error }}</p>
  </div>
</template>
