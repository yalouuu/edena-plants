<script setup>
/**
 * Password input with a button to show or hide the value.
 */
import { ref } from "vue";

defineProps({
  id: { type: String, required: true },
  label: { type: String, default: "Mot de passe" },
  error: { type: String, default: "" },
  placeholder: { type: String, default: "" },
  // "current-password" or "new-password": helps password managers.
  autocomplete: { type: String, required: true },
  describedBy: { type: String, default: undefined },
});

const password = defineModel({ type: String, required: true });
const isVisible = ref(false);
</script>

<template>
  <div class="flex flex-col gap-2">
    <label :for="id" class="text-sm text-forest">{{ label }}</label>
    <div class="relative">
      <input
        :id="id"
        v-model="password"
        :type="isVisible ? 'text' : 'password'"
        :placeholder="placeholder"
        :autocomplete="autocomplete"
        :aria-invalid="error !== ''"
        :aria-describedby="[describedBy, error && `${id}-error`].filter(Boolean).join(' ') || undefined"
        required
        class="field pr-28"
      />
      <button
        type="button"
        class="absolute top-1/2 right-2 h-9 -translate-y-1/2 cursor-pointer rounded-lg bg-mint px-3 text-sm font-semibold text-forest hover:brightness-95"
        @click="isVisible = !isVisible"
      >
        {{ isVisible ? "Masquer" : "Afficher" }}
        <span class="sr-only">le mot de passe</span>
      </button>
    </div>
    <p v-if="error" :id="`${id}-error`" class="text-sm font-medium text-danger">{{ error }}</p>
  </div>
</template>
