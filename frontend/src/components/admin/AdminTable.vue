<script setup>
/**
 * Table of the back office. On a narrow screen it scrolls inside its frame, not the whole page.
 */
defineProps({
  caption: { type: String, required: true },
  columns: { type: Array, required: true },
});
</script>

<template>
  <div
    class="overflow-x-auto rounded-lg bg-cream shadow-sm"
    role="region"
    :aria-label="caption"
    tabindex="0"
  >
    <table class="w-full text-left">
      <caption class="sr-only">
        {{ caption }}
      </caption>
      <thead class="border-b-2 border-forest text-forest">
        <tr>
          <th v-for="column in columns" :key="column" scope="col" class="px-4 py-3 font-semibold">
            {{ column }}
          </th>
        </tr>
      </thead>
      <tbody class="divide-y divide-ink/15 [&_td]:px-4 [&_td]:py-3">
        <slot />
      </tbody>
    </table>
  </div>
</template>
