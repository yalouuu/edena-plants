<script setup>
import { ref, useId } from "vue";
import { Search } from "@lucide/vue";

defineProps({ label: { type: String, required: true } });
const applied = defineModel({ type: String, required: true });

const id = useId();
const typed = ref(applied.value);
</script>

<template>
  <form role="search" class="flex flex-col gap-1" @submit.prevent="applied = typed.trim()">
    <label :for="id" class="text-sm">{{ label }}</label>
    <span class="relative">
      <input :id="id" v-model="typed" type="search" maxlength="80" class="field pr-12" />
      <button
        type="submit"
        aria-label="Lancer la recherche"
        class="absolute top-1/2 right-1 -translate-y-1/2 cursor-pointer rounded-lg p-2.5 text-forest hover:bg-mint/30"
      >
        <Search class="size-5" aria-hidden="true" />
      </button>
    </span>
  </form>
</template>
