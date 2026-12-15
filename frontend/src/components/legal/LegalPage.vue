<script setup>
/**
 * Layout shared by the legal pages. The content is written with plain h2, p and ul tags.
 */
import PageTitle from "@/components/ui/PageTitle.vue";

defineProps({ title: { type: String, required: true } });
</script>

<template>
  <article class="mx-auto max-w-3xl px-5 py-10">
    <PageTitle class="mb-8">{{ title }}</PageTitle>
    <div
      class="flex flex-col gap-4 rounded-lg bg-cream p-6 shadow-sm sm:p-10 [&_a]:text-forest [&_a]:underline [&_h2]:mt-5 [&_h2]:text-lg [&_h2]:first:mt-0 [&_li]:ml-5 [&_li]:list-disc [&_ul]:flex [&_ul]:flex-col [&_ul]:gap-2"
    >
      <slot />
      <p class="mt-5 text-sm">Dernière mise à jour : 15 décembre 2026</p>
    </div>
  </article>
</template>
