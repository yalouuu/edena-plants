<script setup>
defineProps({
  photo: { type: String, required: true },
  alt: { type: String, required: true },
  role: { type: String, required: true },
  name: { type: String, required: true },
});
</script>

<template>
  <article class="flex flex-col overflow-hidden rounded-lg bg-cream shadow-md">
    <img :src="photo" :alt="alt" loading="lazy" class="aspect-[8/7] w-full object-cover" />
    <div class="flex flex-col gap-3 p-5">
      <p class="font-display text-forest uppercase">{{ role }}</p>
      <h3 class="border-b border-ink/20 pb-3 font-sans text-lg font-medium text-ink">{{ name }}</h3>
      <slot />
    </div>
  </article>
</template>
