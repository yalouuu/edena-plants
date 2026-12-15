<script setup>
/**
 * Labelled text input with its error message.
 */
defineProps({
  id: { type: String, required: true },
  label: { type: String, required: true },
  type: { type: String, default: "text" },
  error: { type: String, default: "" },
});
defineOptions({ inheritAttrs: false });

const value = defineModel({ type: String, required: true });
</script>

<template>
  <div class="flex flex-col gap-2">
    <label :for="id" class="text-sm text-forest">{{ label }}</label>
    <input
      :id="id"
      v-model.trim="value"
      :type="type"
      :aria-invalid="error !== ''"
      :aria-describedby="error ? `${id}-error` : undefined"
      class="field"
      v-bind="$attrs"
    />
    <p v-if="error" :id="`${id}-error`" class="text-sm font-medium text-danger">{{ error }}</p>
  </div>
</template>
