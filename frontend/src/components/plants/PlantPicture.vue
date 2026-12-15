<script setup>
/**
 * Plant photo, or a neutral block when the plant has none yet.
 */
import { Leaf } from "@lucide/vue";

defineProps({
  photo: { type: Object, default: null },
  // The first photos of a page load at once, the others when they come close to the screen.
  isPriority: { type: Boolean, default: false },
});
</script>

<template>
  <img
    v-if="photo"
    :src="photo.path"
    :alt="photo.altText"
    :loading="isPriority ? 'eager' : 'lazy'"
    :fetchpriority="isPriority ? 'high' : 'auto'"
    class="size-full bg-ink object-cover"
  />
  <span
    v-else
    role="img"
    aria-label="Photo à venir"
    class="flex size-full items-center justify-center bg-forest text-mint"
  >
    <Leaf class="size-12" aria-hidden="true" />
  </span>
</template>
