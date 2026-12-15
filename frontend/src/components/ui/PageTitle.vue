<script setup>
/**
 * Title between two lines, used at the top of each section of the mock-ups.
 */
defineProps({ tag: { type: String, default: "h1" } });
</script>

<template>
  <div class="flex items-center justify-center gap-4">
    <span class="h-px max-w-28 grow bg-current" aria-hidden="true"></span>
    <component :is="tag" class="text-center text-xl text-current sm:text-2xl"><slot /></component>
    <span class="h-px max-w-28 grow bg-current" aria-hidden="true"></span>
  </div>
</template>
